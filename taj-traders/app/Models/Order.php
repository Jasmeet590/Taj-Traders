<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];

    protected $fillable = [
        'order_number', 'user_id', 'address_id', 'customer_name', 'phone', 'email',
        'address_line', 'city', 'state', 'pincode', 'payment_method',
        'subtotal', 'shipping_charge', 'total', 'status',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(OrderItem::class); }

    public function getBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'text-bg-warning',
            'confirmed' => 'text-bg-info',
            'processing' => 'text-bg-primary',
            'shipped' => 'text-bg-secondary',
            'delivered' => 'text-bg-success',
            'cancelled' => 'text-bg-danger',
            default => 'text-bg-light',
        };
    }

    public function getIsCancelledAttribute(): bool { return $this->status === 'cancelled'; }

    public static function generateNumber(): string
    {
        do {
            $n = 'TT'.now()->format('ymd').strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        } while (static::where('order_number', $n)->exists());
        return $n;
    }

    /** Cancel the order and return the stock. Safe to call only once. */
    public function cancelAndRestock(): bool
    {
        return DB::transaction(function () {
            $order = static::whereKey($this->id)->lockForUpdate()->first();
            if ($order->status === 'cancelled' || $order->status === 'delivered') {
                return false;
            }
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }
            $order->update(['status' => 'cancelled']);
            $this->status = 'cancelled';
            return true;
        });
    }
}
