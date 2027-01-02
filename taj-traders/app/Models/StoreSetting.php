<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = ['minimum_order_amount'];

    protected function casts(): array
    {
        return ['minimum_order_amount' => 'decimal:2'];
    }
}
