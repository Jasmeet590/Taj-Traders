<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description',
        'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'stock', 'is_active', 'is_featured',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'sale_price' => 'decimal:2', 'sale_starts_at' => 'datetime', 'sale_ends_at' => 'datetime', 'is_active' => 'boolean', 'is_featured' => 'boolean'];
    }

    public function hasProductSaleAt(Carbon $time): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price < (float) $this->price
            && (! $this->sale_starts_at || $this->sale_starts_at->lte($time))
            && (! $this->sale_ends_at || $this->sale_ends_at->gt($time));
    }

    public function effectivePriceAt(?SitewideDiscount $sitewide, Carbon $time): string
    {
        if ($this->hasProductSaleAt($time)) {
            return $this->sale_price;
        }
        if (! $sitewide || ! $sitewide->isActiveAt($time)) {
            return $this->price;
        }

        $cents = (int) round((float) $this->price * 100);
        $discounted = intdiv($cents * (10000 - $sitewide->basisPoints()) + 5000, 10000);

        return sprintf('%d.%02d', intdiv($discounted, 100), $discounted % 100);
    }

    public function getOnSaleAttribute(): bool
    {
        return (float) $this->effective_price < (float) $this->price;
    }

    public function getEffectivePriceAttribute(): string
    {
        return $this->effectivePriceAt(SitewideDiscount::forRequest(), now());
    }

    public function getDiscountLabelAttribute(): ?string
    {
        $regular = (int) round((float) $this->price * 100);
        $effective = (int) round((float) $this->effective_price * 100);
        if ($regular <= 0 || $effective >= $regular) {
            return null;
        }

        $hundredths = intdiv(($regular - $effective) * 10000, $regular);
        if ($hundredths === 0) {
            return 'Less than 0.01% OFF';
        }

        return rtrim(rtrim(number_format($hundredths / 100, 2, '.', ''), '0'), '.').'% OFF';
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function images() { return $this->hasMany(ProductImage::class)->orderBy('id'); }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)
                 ->where(fn ($c) => $c->whereNull('category_id')->orWhereHas('category', fn ($x) => $x->where('is_active', true)));
    }

    public function getRouteKeyName(): string { return 'slug'; }

    public function getImageUrlAttribute(): string
    {
        $first = $this->images->first();
        return $first ? Storage::disk('public')->url($first->path) : asset('images/placeholder.svg');
    }

    public function getThumbnailUrlAttribute(): string
    {
        $image = $this->images->first();
        if (! $image) {
            return asset('images/placeholder.svg');
        }
        if (preg_match('/^products\/([A-Za-z0-9_-]+\.(?:webp|jpg|jpeg|png))$/', $image->path, $matches)) {
            return route('product-thumbnail', ['filename' => $matches[1]]);
        }
        return $image->url;
    }

    public function getInStockAttribute(): bool { return $this->stock > 0; }

    public static function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base; $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }
}
