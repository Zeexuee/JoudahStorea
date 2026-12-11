<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HomeBanner extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'subtitle',
        'desktop_image',
        'mobile_image',
        'link_url',
        'cta_text',
        'show_overlay_text',
        'sort_order',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'show_overlay_text' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (HomeBanner $banner): void {
            foreach (['desktop_image', 'mobile_image'] as $column) {
                if ($banner->isDirty($column)) {
                    static::deleteManagedImageIfUnused($banner->getOriginal($column), $banner->id);
                }
            }
        });

        static::deleted(function (HomeBanner $banner): void {
            static::deleteManagedImageIfUnused($banner->desktop_image, $banner->id);
            static::deleteManagedImageIfUnused($banner->mobile_image, $banner->id);
        });
    }

    /**
     * Filter banners that are active and within their scheduled date range.
     */
    public function scopeActiveSchedule(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /**
     * Order banners by configured sort_order then creation id.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getDesktopImageUrlAttribute(): string
    {
        return static::resolveImageUrl($this->desktop_image, 'images/pc.png');
    }

    public function getMobileImageUrlAttribute(): string
    {
        $preferred = $this->mobile_image ?: $this->desktop_image;

        return static::resolveImageUrl($preferred, 'images/phone.png');
    }

    /**
     * Default fallback banner slides when no active banners exist in the database.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultSlides(): array
    {
        return [
            [
                'title' => 'Joudah Store',
                'subtitle' => 'Fragrance & Lifestyle',
                'desktop_image' => 'images/pc.png',
                'mobile_image' => 'images/phone.png',
                'show_overlay_text' => true,
                'link_url' => null,
                'cta_text' => null,
                'sort_order' => 1,
            ],
            [
                'title' => 'Joudah Store',
                'subtitle' => 'Fragrance & Lifestyle',
                'desktop_image' => 'images/mid1.png',
                'mobile_image' => 'images/mid1.png',
                'show_overlay_text' => true,
                'link_url' => null,
                'cta_text' => null,
                'sort_order' => 2,
            ],
            [
                'title' => 'Joudah Store',
                'subtitle' => 'Fragrance & Lifestyle',
                'desktop_image' => 'images/hero-2.jpg',
                'mobile_image' => 'images/hero-2.jpg',
                'show_overlay_text' => true,
                'link_url' => null,
                'cta_text' => null,
                'sort_order' => 3,
            ],
            [
                'title' => 'Joudah Store',
                'subtitle' => 'Fragrance & Lifestyle',
                'desktop_image' => 'images/hero-3.jpg',
                'mobile_image' => 'images/hero-3.jpg',
                'show_overlay_text' => true,
                'link_url' => null,
                'cta_text' => null,
                'sort_order' => 4,
            ],
            [
                'title' => 'Joudah Store',
                'subtitle' => 'Fragrance & Lifestyle',
                'desktop_image' => 'images/hero-4.jpg',
                'mobile_image' => 'images/hero-4.jpg',
                'show_overlay_text' => true,
                'link_url' => null,
                'cta_text' => null,
                'sort_order' => 5,
            ],
        ];
    }

    public static function resolveImageUrl(?string $path, string $fallback = 'images/pc.png'): string
    {
        $candidate = trim((string) $path);

        if ($candidate === '') {
            return asset($fallback);
        }

        if (Str::startsWith($candidate, ['http://', 'https://'])) {
            return $candidate;
        }

        if (Str::startsWith($candidate, 'images/')) {
            return asset($candidate);
        }

        return asset('storage/' . ltrim($candidate, '/'));
    }

    private static function deleteManagedImageIfUnused(?string $path, int $ignoreBannerId): void
    {
        if (!$path || Str::startsWith($path, ['images/', 'http://', 'https://'])) {
            return;
        }

        $stillReferenced = static::where('id', '!=', $ignoreBannerId)
            ->where(function (Builder $query) use ($path): void {
                $query->where('desktop_image', $path)
                    ->orWhere('mobile_image', $path);
            })
            ->exists();

        if (!$stillReferenced && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
