<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PromoPopup extends Model
{
    use HasFactory;

    public const FREQUENCY_ONCE_EVER = 'once_ever';
    public const FREQUENCY_ONCE_PER_SESSION = 'once_per_session';
    public const FREQUENCY_ONCE_PER_DAY = 'once_per_day';

    protected $fillable = [
        'title',
        'description',
        'image',
        'link_url',
        'cta_text',
        'show_text_content',
        'display_frequency',
        'delay_seconds',
        'only_on_homepage',
        'sort_order',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'show_text_content' => 'boolean',
        'delay_seconds' => 'integer',
        'only_on_homepage' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (PromoPopup $popup): void {
            if ($popup->isDirty('image')) {
                static::deleteManagedImageIfUnused($popup->getOriginal('image'), $popup->id);
            }
        });

        static::deleted(function (PromoPopup $popup): void {
            static::deleteManagedImageIfUnused($popup->image, $popup->id);
        });
    }

    /**
     * Filter pop-ups that are active and within their scheduled date range.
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
     * Order pop-ups by configured sort_order then latest updated.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('updated_at')->orderByDesc('id');
    }

    public function getImageUrlAttribute(): string
    {
        $path = trim((string) $this->image);

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    /**
     * Version key changes whenever the admin updates this pop-up so new brochures show again.
     */
    public function getVersionKeyAttribute(): string
    {
        return $this->id . '_' . ($this->updated_at?->timestamp ?? 0);
    }

    /**
     * @return array<string, string>
     */
    public static function frequencyOptions(): array
    {
        return [
            self::FREQUENCY_ONCE_EVER => 'Sekali per pengunjung (tampil lagi jika brosur diubah)',
            self::FREQUENCY_ONCE_PER_SESSION => 'Sekali per sesi browser',
            self::FREQUENCY_ONCE_PER_DAY => 'Sekali setiap 24 jam',
        ];
    }

    private static function deleteManagedImageIfUnused(?string $path, int $ignorePopupId): void
    {
        if (!$path || Str::startsWith($path, ['images/', 'http://', 'https://'])) {
            return;
        }

        $stillReferenced = static::where('id', '!=', $ignorePopupId)
            ->where('image', $path)
            ->exists();

        if (!$stillReferenced && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
