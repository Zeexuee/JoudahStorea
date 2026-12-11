<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipping;
use App\Services\RajaongkirService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CheckoutAndFooterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag());
    }

    public function test_rajaongkir_service_returns_fallback_provinces_and_cities_fast_and_self_heals_empty_cache(): void
    {
        config(['rajaongkir.api_key' => null]);

        Cache::put('rajaongkir.provinces', [], 3600);
        Cache::put('rajaongkir.cities.31', [], 3600);

        $service = new RajaongkirService();

        $provinces = $service->getProvinces();
        $this->assertNotEmpty($provinces);
        $this->assertSame('DKI Jakarta', $provinces['31']);

        $cities = $service->getCitiesByProvince(31);
        $this->assertNotEmpty($cities);
        $this->assertContains('Jakarta Selatan', $cities);
    }

    public function test_zone_shipping_rates_vary_by_destination_and_weight(): void
    {
        config(['rajaongkir.api_key' => null]);

        $service = new RajaongkirService();

        $findJneRegCost = function (array $costs): int {
            $match = collect($costs)->first(fn ($c) => $c['courier_code'] === 'JNE' && ($c['service'] ?? '') === 'REG');
            return (int) ($match['cost'] ?? 0);
        };

        $jakartaCost = $findJneRegCost($service->getShippingCosts(1571, 1000)); // DKI Jakarta
        $bogorCost = $findJneRegCost($service->getShippingCosts(2102, 1000));   // Bodetabek
        $bandungCost = $findJneRegCost($service->getShippingCosts(2101, 1000)); // Jawa Barat
        $surabayaCost = $findJneRegCost($service->getShippingCosts(1856, 1000));// Jawa Timur
        $medanCost = $findJneRegCost($service->getShippingCosts(1201, 1000));   // Sumatera Utara
        $papuaCost = $findJneRegCost($service->getShippingCosts(9101, 1000));   // Papua

        $this->assertSame(10000, $jakartaCost);
        $this->assertSame(11000, $bogorCost);
        $this->assertSame(14000, $bandungCost);
        $this->assertSame(20000, $surabayaCost);
        $this->assertSame(32000, $medanCost);
        $this->assertSame(68000, $papuaCost);

        $bandung2KgCost = $findJneRegCost($service->getShippingCosts(2101, 2000));
        $this->assertGreaterThan($bandungCost, $bandung2KgCost);
    }

    public function test_product_shipping_weight_handles_pcs_and_per_gram_products(): void
    {
        $regularDefault = new Product(['price_unit' => 'pcs']);
        $this->assertSame(1000, $regularDefault->calculateShippingWeight(2));

        $regularCustom = new Product(['price_unit' => 'pcs', 'weight' => 350]);
        $this->assertSame(700, $regularCustom->calculateShippingWeight(2));

        $oudPerGram = new Product(['price_unit' => 'gram']);
        $this->assertSame(205, $oudPerGram->calculateShippingWeight(5));
        $this->assertSame(1700, $oudPerGram->calculateShippingWeight(1500));
    }

    public function test_checkout_payment_and_product_detail_views_include_footer_and_checkout_city_autoload(): void
    {
        $category = new Category([
            'name' => 'J Scent',
            'slug' => 'j-scent',
        ]);
        $category->id = 1;

        $product = new Product([
            'name' => 'Majestic Oud',
            'slug' => 'majestic-oud',
            'description' => 'Wangi oud elegan.',
            'price' => 250000,
            'images' => [],
            'stock' => 5,
        ]);
        $product->id = 10;
        $product->setRelation('category', $category);
        $product->setRelation('reviews', new EloquentCollection());

        $cartItem = new CartItem(['quantity' => 1]);
        $cartItem->setRelation('product', $product);
        $cartItems = new EloquentCollection([$cartItem]);

        $provinces = (new RajaongkirService())->getProvinces();

        $checkoutHtml = view('checkout.show', [
            'cartItems' => $cartItems,
            'subtotal' => 250000,
            'provinces' => $provinces,
            'userProfile' => [
                'name' => 'Tester',
                'email' => 'tester@example.com',
                'phone' => '08123456789',
                'address' => 'Jl. Test',
                'city' => 'jakarta selatan',
                'province' => 'dki jakarta',
                'postal_code' => '12345',
            ],
        ])->render();

        $this->assertStringContainsString('Follow Us', $checkoutHtml);
        $this->assertStringContainsString('loadCitiesForSelectedProvince', $checkoutHtml);
        $this->assertMatchesRegularExpression('/<option[^>]*value="DKI Jakarta"[^>]*selected/s', $checkoutHtml);

        $orderItem = new OrderItem(['price' => 250000, 'quantity' => 1]);
        $orderItem->setRelation('product', $product);

        $shipping = new Shipping([
            'courier' => 'jne',
            'courier_name' => 'JNE',
            'service' => 'REG',
            'cost' => 15000,
        ]);

        $payment = new Payment([
            'payment_method' => 'qris',
            'status' => 'pending',
            'amount' => 273000,
            'reference_number' => 'PAY-TEST-01',
            'metadata' => [],
        ]);
        $payment->id = 55;

        $order = new Order([
            'order_number' => 'ORD-TEST-01',
            'status' => 'pending',
            'total_price' => 273000,
            'shipping_name' => 'Tester',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jl. Test',
            'shipping_city' => 'Jakarta Selatan',
            'shipping_province' => 'DKI Jakarta',
            'shipping_postal_code' => '12345',
        ]);
        $order->id = 88;
        $order->setRelation('items', new EloquentCollection([$orderItem]));
        $order->setRelation('shipping', $shipping);
        $order->setRelation('payment', $payment);
        $payment->setRelation('order', $order);

        $paymentShowHtml = view('payment.show', ['order' => $order, 'payment' => $payment])->render();
        $this->assertStringContainsString('Follow Us', $paymentShowHtml);

        $paymentEmbeddedHtml = view('payment.embedded', [
            'order' => $order,
            'payment' => $payment,
            'snapToken' => 'snap-token',
            'amount' => 273000,
            'returnToUrl' => route('checkout.show'),
            'returnToLabel' => 'Kembali ke Checkout',
        ])->render();
        $this->assertStringContainsString('Follow Us', $paymentEmbeddedHtml);

        $paymentCustomHtml = view('payment.custom', ['payment' => $payment, 'order' => $order])->render();
        $this->assertStringContainsString('Follow Us', $paymentCustomHtml);

        $productDetailHtml = view('product.detail', [
            'product' => $product,
            'relatedProducts' => new EloquentCollection(),
        ])->render();
        $this->assertStringContainsString('Follow Us', $productDetailHtml);

        $order->created_at = now();
        $order->setRelation('comments', new EloquentCollection());
        $orderDetailHtml = view('profile.order-detail', ['order' => $order])->render();
        $this->assertStringContainsString('Follow Us', $orderDetailHtml);
        $this->assertStringContainsString('lg:grid-cols-12', $orderDetailHtml);
        $this->assertStringContainsString('lg:col-span-7', $orderDetailHtml);
        $this->assertStringContainsString('lg:col-span-5', $orderDetailHtml);
        $this->assertStringContainsString('sm:grid-cols-5', $orderDetailHtml);
        $this->assertStringContainsString('Subtotal Produk', $orderDetailHtml);
    }
}
