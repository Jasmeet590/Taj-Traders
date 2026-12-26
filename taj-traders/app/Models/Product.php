<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description',
        'price', 'stock', 'is_active', 'is_featured',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean', 'is_featured' => 'boolean'];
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
