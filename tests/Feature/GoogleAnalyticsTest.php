<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipping;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class GoogleAnalyticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag());
    }
    public function test_partial_renders_gtag_script_when_enabled_and_configured(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => 'G-JOUDAH1234',
            'services.google_analytics.track_local' => true,
            'services.google_analytics.debug_mode' => true,
        ]);

        $html = view('partials.google-analytics')->render();

        $this->assertStringContainsString('https://www.googletagmanager.com/gtag/js?id=G-JOUDAH1234', $html);
        $this->assertStringContainsString('G-JOUDAH1234', $html);
        $this->assertStringContainsString('enabled: true', $html);
        $this->assertStringContainsString('debug_mode: true', $html);
        $this->assertStringContainsString('contact_whatsapp', $html);
    }

    public function test_partial_renders_noop_stub_when_disabled_or_missing_id(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => '',
            'services.google_analytics.track_local' => true,
        ]);

        $html = view('partials.google-analytics')->render();

        $this->assertStringNotContainsString('googletagmanager.com/gtag/js', $html);
        $this->assertStringContainsString('enabled: false', $html);
        $this->assertStringContainsString('window.JoudahAnalytics', $html);
    }

    public function test_partial_does_not_render_gtag_on_admin_route(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => 'G-JOUDAH1234',
            'services.google_analytics.track_local' => true,
        ]);

        $this->app->instance('request', Request::create('/admin/orders'));

        $html = view('partials.google-analytics')->render();

        $this->assertStringNotContainsString('googletagmanager.com/gtag/js', $html);
        $this->assertStringContainsString('enabled: false', $html);
    }

    public function test_storefront_layouts_include_ga_while_admin_layout_excludes_it(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => 'G-JOUDAH1234',
            'services.google_analytics.track_local' => true,
        ]);

        $admin = new User([
            'name' => 'Admin Store',
            'email' => 'admin@joudah.test',
            'is_admin' => 1,
        ]);
        $admin->id = 1;
        $this->actingAs($admin);

        $componentLayoutHtml = view('components.layouts.app', ['slot' => '<div>Store</div>'])->render();
        $extendsLayoutHtml = view('layouts.app')->render();
        $adminLayoutHtml = view('layouts.admin')->render();

        $this->assertStringContainsString('https://www.googletagmanager.com/gtag/js?id=G-JOUDAH1234', $componentLayoutHtml);
        $this->assertStringContainsString('user_id: "1"', $componentLayoutHtml);
        $this->assertStringContainsString('https://www.googletagmanager.com/gtag/js?id=G-JOUDAH1234', $extendsLayoutHtml);
        $this->assertStringNotContainsString('googletagmanager.com/gtag/js', $adminLayoutHtml);
    }

    public function test_ecommerce_views_render_ga4_tracking_hooks_cleanly(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => 'G-JOUDAH1234',
            'services.google_analytics.track_local' => true,
        ]);

        $category = new Category([
            'name' => 'Oud',
            'slug' => 'oud',
            'description' => 'Pure agarwood collection',
        ]);
        $category->id = 1;

        $product = new Product([
            'name' => 'Majestic Oud',
            'slug' => 'majestic-oud',
            'description' => 'Signature oud fragrance',
            'price' => 350000,
            'images' => [],
            'price_unit' => 'gram',
            'stock' => 10,
        ]);
        $product->id = 5;
        $product->setRelation('category', $category);
        $product->setRelation('reviews', new EloquentCollection());

        $productsCollection = new EloquentCollection([$product]);
        $category->setRelation('products', $productsCollection);

        $categoryShowHtml = view('category.show', ['category' => $category])->render();
        $this->assertStringContainsString("track('view_item_list'", $categoryShowHtml);

        $categoryHtml = view('category.oud', ['category' => $category])->render();
        $this->assertStringContainsString("track('view_item_list'", $categoryHtml);

        $productDetailHtml = view('product.detail', [
            'product' => $product,
            'relatedProducts' => new EloquentCollection(),
        ])->render();
        $this->assertStringContainsString("track('view_item'", $productDetailHtml);
        $this->assertStringContainsString("track('add_to_cart'", $productDetailHtml);

        $cartItem = new CartItem(['quantity' => 2]);
        $cartItem->setRelation('product', $product);
        $cartItems = new EloquentCollection([$cartItem]);

        $cartHtml = view('cart.index', [
            'cartItems' => $cartItems,
            'subtotal' => 700000,
            'requireLogin' => false,
        ])->render();
        $this->assertStringContainsString("track('view_cart'", $cartHtml);
        $this->assertStringContainsString("track('remove_from_cart'", $cartHtml);

        $checkoutHtml = view('checkout.show', [
            'cartItems' => $cartItems,
            'subtotal' => 700000,
            'provinces' => [],
            'userProfile' => [
                'name' => 'Tester',
                'email' => 'tester@example.com',
                'phone' => '08123456789',
                'address' => 'Jl. Contoh',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'postal_code' => '12345',
            ],
        ])->render();
        $this->assertStringContainsString("track('begin_checkout'", $checkoutHtml);
        $this->assertStringContainsString("track('add_shipping_info'", $checkoutHtml);
        $this->assertStringContainsString("track('add_payment_info'", $checkoutHtml);

        $orderItem = new OrderItem(['price' => 350000, 'quantity' => 2]);
        $orderItem->setRelation('product', $product);

        $shipping = new Shipping([
            'courier' => 'jne',
            'courier_name' => 'JNE',
            'service' => 'REG',
            'cost' => 18000,
        ]);

        $payment = new Payment([
            'payment_method' => 'qris',
            'status' => 'completed',
            'paid_at' => now(),
            'amount' => 726000,
            'metadata' => [],
        ]);
        $payment->id = 44;

        $order = new Order([
            'order_number' => 'ORD-20261210-ABCD',
            'status' => 'processing',
            'total_price' => 726000,
            'shipping_name' => 'Tester',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jl. Contoh',
            'shipping_city' => 'Jakarta',
            'shipping_province' => 'DKI Jakarta',
            'shipping_postal_code' => '12345',
        ]);
        $order->id = 77;
        $order->created_at = now();
        $order->setRelation('items', new EloquentCollection([$orderItem]));
        $order->setRelation('shipping', $shipping);
        $order->setRelation('payment', $payment);
        $order->setRelation('comments', new EloquentCollection());
        $payment->setRelation('order', $order);

        $embeddedHtml = view('payment.embedded', [
            'order' => $order,
            'payment' => $payment,
            'snapToken' => 'snap-test-token',
            'amount' => 726000,
            'returnToUrl' => route('checkout.show'),
            'returnToLabel' => 'Kembali ke Checkout',
        ])->render();
        $this->assertStringContainsString('trackPurchaseOnce', $embeddedHtml);
        $this->assertStringContainsString('ORD-20261210-ABCD', $embeddedHtml);

        $customHtml = view('payment.custom', [
            'payment' => $payment,
            'order' => $order,
        ])->render();
        $this->assertStringContainsString('trackPurchaseOnce', $customHtml);

        $orderDetailHtml = view('profile.order-detail', [
            'order' => $order,
        ])->render();
        $this->assertStringContainsString('trackPurchaseOnce', $orderDetailHtml);
        $this->assertStringContainsString('ORD-20261210-ABCD', $orderDetailHtml);

        $authModalHtml = view('components.auth-modal')->render();
        $this->assertStringContainsString("track('login'", $authModalHtml);
        $this->assertStringContainsString("track('sign_up'", $authModalHtml);
    }
}
