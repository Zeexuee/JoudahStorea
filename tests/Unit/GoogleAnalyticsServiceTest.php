<?php

namespace Tests\Unit;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipping;
use App\Services\GoogleAnalyticsService;
use Illuminate\Http\Request;
use Tests\TestCase;

class GoogleAnalyticsServiceTest extends TestCase
{
    public function test_should_not_track_when_measurement_id_is_missing(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => '',
            'services.google_analytics.track_local' => true,
        ]);

        $service = new GoogleAnalyticsService();

        $this->assertNull($service->getMeasurementId());
        $this->assertFalse($service->shouldTrack(Request::create('/')));
    }

    public function test_rejects_invalid_measurement_id_to_prevent_injection(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => 'G-123"><script>alert(1)</script>',
            'services.google_analytics.track_local' => true,
        ]);

        $service = new GoogleAnalyticsService();

        $this->assertNull($service->getMeasurementId());
        $this->assertFalse($service->shouldTrack(Request::create('/')));
    }

    public function test_respects_track_local_in_testing_environment(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => 'G-TEST123456',
            'services.google_analytics.track_local' => false,
        ]);

        $disabledInLocal = new GoogleAnalyticsService();
        $this->assertFalse($disabledInLocal->shouldTrack(Request::create('/')));

        config(['services.google_analytics.track_local' => true]);

        $enabledInLocal = new GoogleAnalyticsService();
        $this->assertTrue($enabledInLocal->shouldTrack(Request::create('/')));
    }

    public function test_excludes_admin_and_livewire_routes(): void
    {
        config([
            'services.google_analytics.enabled' => true,
            'services.google_analytics.measurement_id' => 'G-TEST123456',
            'services.google_analytics.track_local' => true,
        ]);

        $service = new GoogleAnalyticsService();

        $this->assertTrue($service->shouldTrack(Request::create('/')));
        $this->assertTrue($service->shouldTrack(Request::create('/product/majestic-oud')));
        $this->assertFalse($service->shouldTrack(Request::create('/admin')));
        $this->assertFalse($service->shouldTrack(Request::create('/admin/orders')));
        $this->assertFalse($service->shouldTrack(Request::create('/livewire/update')));
    }

    public function test_builds_view_item_and_cart_payloads_with_discounts_and_units(): void
    {
        $oudCategory = new Category(['name' => 'Oud', 'slug' => 'oud']);
        $oudProduct = new Product([
            'name' => 'Gaharu Kalimantan',
            'slug' => 'gaharu-kalimantan',
            'price' => 200000,
            'discount_percent' => 25,
            'price_unit' => 'gram',
        ]);
        $oudProduct->id = 12;
        $oudProduct->setRelation('category', $oudCategory);

        $service = new GoogleAnalyticsService();
        $viewPayload = $service->buildViewItemPayload($oudProduct);

        $this->assertSame('IDR', $viewPayload['currency']);
        $this->assertSame(150000, $viewPayload['value']);
        $this->assertCount(1, $viewPayload['items']);
        $this->assertSame('12', $viewPayload['items'][0]['item_id']);
        $this->assertSame('Oud', $viewPayload['items'][0]['item_category']);
        $this->assertSame('per_gram', $viewPayload['items'][0]['item_variant']);
        $this->assertSame(150000, $viewPayload['items'][0]['price']);
        $this->assertSame(50000, $viewPayload['items'][0]['discount']);

        $cartItem = new CartItem(['quantity' => 3]);
        $cartItem->setRelation('product', $oudProduct);

        $cartPayload = $service->buildCartPayload([$cartItem], 450000);
        $this->assertSame(450000, $cartPayload['value']);
        $this->assertSame(3, $cartPayload['items'][0]['quantity']);
    }

    public function test_builds_purchase_payload_from_order(): void
    {
        $category = new Category(['name' => 'J-Scent', 'slug' => 'j-scent']);
        $product = new Product([
            'name' => 'Royal Amber',
            'slug' => 'royal-amber',
            'price' => 500000,
            'price_unit' => 'pcs',
        ]);
        $product->id = 7;
        $product->setRelation('category', $category);

        $orderItem = new OrderItem(['price' => 500000, 'quantity' => 2]);
        $orderItem->setRelation('product', $product);

        $shipping = new Shipping(['cost' => 22000]);
        $payment = new Payment(['payment_method' => 'qris', 'status' => 'completed', 'paid_at' => now()]);

        $order = new Order([
            'order_number' => 'ORD-20261210-TEST',
            'total_price' => 1030000,
        ]);
        $order->id = 99;
        $order->setRelation('items', collect([$orderItem]));
        $order->setRelation('shipping', $shipping);
        $order->setRelation('payment', $payment);

        $service = new GoogleAnalyticsService();
        $payload = $service->buildPurchasePayload($order);

        $this->assertSame('ORD-20261210-TEST', $payload['transaction_id']);
        $this->assertSame('IDR', $payload['currency']);
        $this->assertSame(1030000, $payload['value']);
        $this->assertSame(22000, $payload['shipping']);
        $this->assertSame('qris', $payload['payment_type']);
        $this->assertCount(1, $payload['items']);
        $this->assertSame('7', $payload['items'][0]['item_id']);
        $this->assertSame(500000, $payload['items'][0]['price']);
        $this->assertSame(2, $payload['items'][0]['quantity']);
    }
}
