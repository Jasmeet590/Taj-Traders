<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = ['user_id', 'name', 'phone', 'address_line', 'city', 'state', 'pincode', 'is_default'];

    protected function casts(): array { return ['is_default' => 'boolean']; }

    public function user() { return $this->belongsTo(User::class); }
}
