<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class SitewideDiscount extends Model
{
    protected $fillable = ['enabled', 'percentage', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'percentage' => 'decimal:2', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        $clear = static function () {
            if (app()->bound('request')) {
                request()->attributes->remove('sitewide_discount');
            }
        };
        static::saved($clear);
        static::deleted($clear);
    }

    public static function forRequest(): ?self
    {
        $attributes = request()->attributes;
        if (! $attributes->has('sitewide_discount')) {
            $attributes->set('sitewide_discount', static::find(1));
        }

        return $attributes->get('sitewide_discount');
    }

    public function isActiveAt(Carbon $time): bool
    {
        return $this->enabled && (float) $this->percentage > 0
            && (! $this->starts_at || $this->starts_at->lte($time))
            && (! $this->ends_at || $this->ends_at->gt($time));
    }

    public function basisPoints(): int
    {
        return (int) round((float) $this->percentage * 100);
    }
}
