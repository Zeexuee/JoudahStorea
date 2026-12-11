<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'images' => 'array',
        'is_featured' => 'boolean',
        'discount_percent' => 'integer',
        'discount_starts_at' => 'datetime',
        'discount_ends_at' => 'datetime',
        'weight' => 'integer',
    ];

    protected $appends = ['main_image'];

    protected $fillable = [];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Get the main/first image from the images array
     */
    public function getMainImageAttribute()
    {
        if (is_array($this->images) && count($this->images) > 0) {
            return $this->images[0];
        }
        return null;
    }

    public function getMainImageUrlAttribute(): ?string
    {
        $imagePath = $this->main_image;

        if (!$imagePath) {
            return null;
        }

        if (Str::startsWith($imagePath, ['http://', 'https://'])) {
            return $imagePath;
        }

        if (Str::startsWith($imagePath, 'images/')) {
            return asset($imagePath);
        }

        return asset('storage/' . ltrim($imagePath, '/'));
    }

    public function getPriceAfterDiscountAttribute()
    {
        if (!$this->isDiscountActive()) {
            return $this->price;
        }

        $discount = intval($this->discount_percent);
        $reduced = $this->price - intval(round($this->price * ($discount / 100)));
        return max(0, $reduced);
    }

    public function getHasDiscountAttribute()
    {
        return $this->isDiscountActive();
    }

    public function getDiscountIsActiveAttribute()
    {
        return $this->isDiscountActive();
    }

    public function getIsPerGramAttribute(): bool
    {
        if ($this->price_unit === 'gram') {
            return true;
        }

        return $this->category && $this->category->slug === 'oud';
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->is_per_gram ? 'gram' : 'pcs';
    }

    /**
     * Calculate total shipping weight in grams for a given cart/order quantity.
     */
    public function calculateShippingWeight(int $quantity): int
    {
        $qty = max(1, $quantity);

        if ($this->is_per_gram) {
            $packagingGrams = (int) ($this->weight ?: 200);

            return $packagingGrams + $qty;
        }

        $unitGrams = (int) ($this->weight ?: 500);

        return $unitGrams * $qty;
    }

    protected function isDiscountActive(): bool
    {
        if (!is_null($this->discount_percent) && $this->discount_percent > 0) {
            $now = now();

            if ($this->discount_starts_at && $now->lt($this->discount_starts_at)) {
                return false;
            }

            if ($this->discount_ends_at && $now->gt($this->discount_ends_at)) {
                return false;
            }

            return true;
        }

        return false;
    }
}
