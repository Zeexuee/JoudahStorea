<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shipping;
use App\Services\RajaongkirService;
use App\Services\DokuPaymentService;
use App\Services\MockPaymentService;
use App\Services\MindtransPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private $rajaongkir;
    private $paymentService;
    private $activeGateway;

    public function __construct()
    {
        $this->rajaongkir = new RajaongkirService();
        $this->activeGateway = config('payment.gateway', 'mock');
        $this->paymentService = $this->getPaymentService();
    }

    /**
     * Get the appropriate payment service instance
     */
    private function getPaymentService()
    {
        $gateway = strtolower((string) $this->activeGateway);

        return match($gateway) {
            'mock' => new MockPaymentService(),
            'midtrans',
            'mindtrans' => new MindtransPaymentService(),
            'doku' => new DokuPaymentService(),
            default => new MockPaymentService(), // Fallback to mock
        };
    }

    /**
     * Show checkout page
     */
    public function show(Request $request)
    {
        $user = $request->user();

        // Get cart items
        $cartItems = CartItem::where('user_id', $user->id)
            ->with('product')
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja Anda kosong');
        }

        // Calculate subtotal
        $subtotal = $cartItems->sum(function ($item) {
            $unitPrice = $item->product->has_discount ? $item->product->price_after_discount : $item->product->price;
            return $unitPrice * $item->quantity;
        });

        // Get provinces for dropdown
        $provinces = $this->rajaongkir->getProvinces();

        // Pre-fill with user data if available
        $userProfile = [
            'name' => $user->name ?? '',
            'email' => $user->email ?? '',
            'phone' => $user->phone ?? '',
            'address' => $user->address ?? '',
            'city' => $user->city ?? '',
            'province' => $user->province ?? '',
            'postal_code' => $user->postal_code ?? '',
        ];

        return view('checkout.show', compact(
            'cartItems',
            'subtotal',
            'provinces',
            'userProfile'
        ));
    }

    /**
     * Get cities by province (AJAX)
     */
    public function getCities(Request $request)
    {
        $provinceId = $request->input('province_id');

        if (!$provinceId) {
            return response()->json(['error' => 'Province ID required'], 400);
        }

        $cities = $this->rajaongkir->getCitiesByProvince($provinceId);

        return response()->json([
            'success' => true,
            'cities' => $cities
        ]);
    }

    /**
     * Get shipping costs (AJAX)
     */
    public function getShippingCosts(Request $request)
    {
        $validated = $request->validate([
            'province_id' => 'required|integer',
            'city_id' => 'required|integer',
        ]);

        try {
            // Validate destination
            if (!$this->rajaongkir->validateDestination($validated['province_id'], $validated['city_id'])) {
                return response()->json([
                    'success' => false,
                    'error' => 'Tujuan pengiriman tidak valid'
                ], 422);
            }

            // Get user's cart items
            $user = $request->user();
            $cartItems = CartItem::where('user_id', $user->id)
                ->with('product')
                ->get();

            // Calculate total weight
            $weight = $this->calculateCartWeight($cartItems);

            $costs = $this->rajaongkir->getShippingCosts(
                $validated['city_id'],
                $weight,
                ['jne', 'pos', 'tiki']
            );

            return response()->json([
                'success' => true,
                'costs' => $costs,
                'weight' => $weight
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Gagal mengambil biaya pengiriman: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process checkout and create order
     */
    public function process(Request $request)
    {
        logger('Checkout process started', [
            'user_id' => auth()->id(),
            'request_data' => $request->except(['_token'])
        ]);

        $validated = $request->validate([
            'shipping_name' => 'required|string|max:255',
            'shipping_phone' => 'required|string|max:20',
            'shipping_address' => 'required|string|max:500',
            'shipping_province' => 'required|string|max:100',
            'shipping_city' => 'required|string|max:100',
            'shipping_postal_code' => 'required|string|max:10',
            'province_id' => 'required|integer',
            'city_id' => 'required|integer',
            'courier' => 'required|string',
            'service' => 'required|string',
            'shipping_cost' => 'required|integer|min:0',
            'estimated_days' => 'nullable|integer|min:1|max:30',
            'admin_fee' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        logger('Validation passed', ['validated' => $validated]);

        try {
            $user = $request->user();

            // Get cart items
            $cartItems = CartItem::where('user_id', $user->id)
                ->with('product')
                ->get();

            logger('Cart items retrieved', [
                'count' => $cartItems->count(),
                'user_id' => $user->id
            ]);

            if ($cartItems->isEmpty()) {
                logger('Cart is empty, redirecting to cart page');
                return redirect()->route('cart.index')
                    ->with('error', 'Keranjang belanja Anda kosong');
            }

            // Calculate subtotal
            $subtotal = $cartItems->sum(function ($item) {
                $unitPrice = $item->product->has_discount ? $item->product->price_after_discount : $item->product->price;
                return $unitPrice * $item->quantity;
            });

            // Calculate fees
            $shippingCost = (int) $validated['shipping_cost'];
            $adminFee = 3000;
            $paymentGatewayFee = $subtotal < 1000000
                ? 5000
                : (int) round($subtotal * 0.025);
            
            // Calculate total
            $total = $subtotal + $shippingCost + $adminFee + $paymentGatewayFee;

            // Create order
            $orderNumber = 'ORD-' . date('YmdHis') . '-' . Str::random(4);
            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => $orderNumber,
                'status' => 'pending',
                'total_price' => $total,
                'shipping_name' => $validated['shipping_name'],
                'shipping_phone' => $validated['shipping_phone'],
                'shipping_address' => $validated['shipping_address'],
                'shipping_city' => $validated['shipping_city'],
                'shipping_province' => $validated['shipping_province'],
                'shipping_postal_code' => $validated['shipping_postal_code'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create order items
            foreach ($cartItems as $cartItem) {
                $itemPrice = $cartItem->product->has_discount ? $cartItem->product->price_after_discount : $cartItem->product->price;
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'price' => $itemPrice,
                    'quantity' => $cartItem->quantity,
                ]);
            }

            // Create shipping record
            $weight = $this->calculateCartWeight($cartItems);

            Shipping::create([
                'order_id' => $order->id,
                'courier' => $validated['courier'],
                'courier_name' => $this->getCourierName($validated['courier']),
                'service' => $validated['service'],
                'service_description' => $this->getServiceDescription($validated['courier'], $validated['service']),
                'cost' => $shippingCost,
                'weight' => $weight,
                'origin_city_id' => config('rajaongkir.origin_city_id'),
                'destination_city_id' => $validated['city_id'],
                'status' => 'pending',
                'estimated_delivery' => !empty($validated['estimated_days'])
                    ? now()->addDays((int) $validated['estimated_days'])
                    : null,
            ]);

            // Create payment record
            $payment = Payment::create([
                'order_id' => $order->id,
                'reference_number' => 'PAY-' . date('YmdHis') . '-' . Str::random(4),
                'amount' => $total,
                'currency' => 'IDR',
                'payment_gateway' => $this->activeGateway, // 'mindtrans' or 'mock'
                'payment_method' => 'pending', // Will be determined in Snap payment form
                'status' => 'pending',
                'metadata' => [],
            ]);

            logger('Payment created successfully', [
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'amount' => $total,
                'payment_gateway' => $this->activeGateway
            ]);

            // Keep cart until payment is confirmed successful.
            // This allows users to navigate back to checkout without being forced to cart page.
            logger('Cart retained until payment success', ['user_id' => $user->id]);

            // Redirect to payment processing view (which will auto-submit POST to payment.process)
            logger('Redirecting to payment processing', [
                'payment_id' => $payment->id,
                'order_id' => $order->id,
            ]);
            
            return view('payment.processing', [
                'order' => $order,
                'returnTo' => route('checkout.show'),
            ])
                ->with('success', 'Pesanan berhasil dibuat. Silakan tunggu saat payment form dimuat...');
        } catch (\Exception $e) {
            logger('Exception during checkout', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()
                ->withInput()
                ->with('error', 'Gagal membuat pesanan: ' . $e->getMessage());
        }
    }

    /**
     * Prepare item details for payment gateway
     */
    private function prepareItemDetails(Order $order)
    {
        $items = [];

        // Calculate subtotal for product items only
        $subtotal = 0;
        foreach ($order->items as $orderItem) {
            $itemTotal = (int)$orderItem->price * (int)$orderItem->quantity;
            $subtotal += $itemTotal;
            
            $items[] = [
                'id' => (string)$orderItem->product_id,
                'name' => $orderItem->product->name,
                'price' => (int)$orderItem->price,
                'quantity' => (int)$orderItem->quantity,
            ];
        }

        $shippingCost = (int) optional($order->shipping)->cost;
        $adminFee = 3000;
        $paymentGatewayFee = max(0, (int) $order->total_price - $subtotal - $shippingCost - $adminFee);

        if ($shippingCost > 0) {
            $items[] = [
                'id' => 'shipping',
                'name' => 'Biaya Pengiriman',
                'price' => $shippingCost,
                'quantity' => 1,
            ];
        }

        if ($adminFee > 0) {
            $items[] = [
                'id' => 'admin_fee',
                'name' => 'Biaya Administratif',
                'price' => $adminFee,
                'quantity' => 1,
            ];
        }

        if ($paymentGatewayFee > 0) {
            $items[] = [
                'id' => 'payment_gateway_fee',
                'name' => 'Biaya Payment Gateway',
                'price' => $paymentGatewayFee,
                'quantity' => 1,
            ];
        }

        return $items;
    }

    /**
     * Calculate total cart weight in grams using per-product weight rules.
     */
    private function calculateCartWeight($cartItems): int
    {
        return (int) $cartItems->sum(function ($item) {
            if (!$item->product) {
                return 500 * max(1, (int) $item->quantity);
            }

            return $item->product->calculateShippingWeight((int) $item->quantity);
        });
    }

    /**
     * Get courier name
     */
    private function getCourierName($courierCode)
    {
        $couriers = config('rajaongkir.couriers');
        return $couriers[$courierCode]['name'] ?? $courierCode;
    }

    /**
     * Get service description
     */
    private function getServiceDescription($courier, $service)
    {
        $services = [
            'jne' => [
                'REG' => 'JNE Regular',
                'OKE' => 'JNE OKE',
            ],
            'pos' => [
                'REG' => 'Pos Regular',
            ],
            'tiki' => [
                'REG' => 'TIKI Regular',
                'ECO' => 'TIKI Ekonomis',
            ]
        ];

        return $services[$courier][$service] ?? "{$courier} {$service}";
    }
}
