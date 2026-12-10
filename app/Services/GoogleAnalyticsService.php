<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;

class GoogleAnalyticsService
{
    private bool $enabled;
    private ?string $measurementId;
    private bool $debugMode;
    private bool $trackLocal;

    public function __construct()
    {
        $config = config('services.google_analytics', []);

        $this->enabled = filter_var($config['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $rawId = trim((string) ($config['measurement_id'] ?? ''));
        $this->measurementId = $this->isValidMeasurementId($rawId) ? $rawId : null;
        $this->debugMode = filter_var($config['debug_mode'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->trackLocal = filter_var($config['track_local'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    public function getMeasurementId(): ?string
    {
        return $this->measurementId;
    }

    public function isDebugMode(): bool
    {
        return $this->debugMode;
    }

    /**
     * Determine whether GA4 tracking scripts should be rendered for the current request.
     */
    public function shouldTrack(?Request $request = null): bool
    {
        if (!$this->enabled || empty($this->measurementId)) {
            return false;
        }

        if (app()->environment(['local', 'testing']) && !$this->trackLocal) {
            return false;
        }

        $request ??= request();

        if ($request && $this->isExcludedPath($request)) {
            return false;
        }

        return true;
    }

    public function isExcludedPath(Request $request): bool
    {
        return $request->is('admin', 'admin/*', 'livewire/*');
    }

    private function isValidMeasurementId(string $id): bool
    {
        if ($id === '') {
            return false;
        }

        return (bool) preg_match('/^(G|GT|AW|UA)-[A-Z0-9-]+$/i', $id);
    }

    /**
     * Format a Product model into a standard GA4 item object.
     */
    public function formatProductItem(
        Product $product,
        int $quantity = 1,
        ?int $priceOverride = null,
        ?int $index = null
    ): array {
        $unitPrice = $priceOverride ?? (int) ($product->has_discount ? $product->price_after_discount : $product->price);
        $discount = 0;

        if ($priceOverride === null && $product->has_discount) {
            $discount = max(0, (int) $product->price - $unitPrice);
        }

        $item = [
            'item_id' => (string) $product->id,
            'item_name' => $product->name,
            'item_brand' => config('app.name', 'Joudah Store'),
            'item_category' => $product->category?->name ?? 'Uncategorized',
            'item_variant' => $product->is_per_gram ? 'per_gram' : 'pcs',
            'price' => $unitPrice,
            'quantity' => max(1, $quantity),
        ];

        if ($discount > 0) {
            $item['discount'] = $discount;
        }

        if ($index !== null) {
            $item['index'] = $index;
        }

        return $item;
    }

    /**
     * Build payload for GA4 `view_item` event.
     */
    public function buildViewItemPayload(Product $product): array
    {
        $product->loadMissing('category');
        $item = $this->formatProductItem($product, 1);

        return [
            'currency' => 'IDR',
            'value' => $item['price'],
            'items' => [$item],
        ];
    }

    /**
     * Build payload for GA4 `view_item_list` event.
     */
    public function buildViewItemListPayload(iterable $products, string $listName, string $listId): array
    {
        if ($products instanceof EloquentCollection) {
            $products->loadMissing('category');
        }

        $items = [];
        $index = 0;

        foreach ($products as $product) {
            if ($product instanceof Product) {
                $items[] = $this->formatProductItem($product, 1, null, $index);
                $index++;
            }
        }

        return [
            'item_list_id' => $listId,
            'item_list_name' => $listName,
            'items' => $items,
        ];
    }

    /**
     * Build payload for GA4 `view_cart` and `begin_checkout` events.
     */
    public function buildCartPayload(iterable $cartItems, int|float $subtotal): array
    {
        if ($cartItems instanceof EloquentCollection) {
            $cartItems->loadMissing('product.category');
        }

        $items = [];

        foreach ($cartItems as $cartItem) {
            if (!$cartItem->product) {
                continue;
            }

            $items[] = $this->formatProductItem($cartItem->product, (int) $cartItem->quantity);
        }

        return [
            'currency' => 'IDR',
            'value' => (int) round($subtotal),
            'items' => $items,
        ];
    }

    /**
     * Build payload for GA4 `purchase` event from a paid Order.
     */
    public function buildPurchasePayload(Order $order): array
    {
        $order->loadMissing(['items.product.category', 'shipping', 'payment']);

        $items = [];

        foreach ($order->items as $orderItem) {
            if (!$orderItem->product) {
                continue;
            }

            $items[] = $this->formatProductItem(
                $orderItem->product,
                (int) $orderItem->quantity,
                (int) $orderItem->price
            );
        }

        return [
            'transaction_id' => (string) $order->order_number,
            'affiliation' => config('app.name', 'Joudah Store'),
            'currency' => 'IDR',
            'value' => (int) $order->total_price,
            'shipping' => (int) ($order->shipping?->cost ?? 0),
            'payment_type' => $order->payment?->payment_method ?? 'unknown',
            'items' => $items,
        ];
    }
}
