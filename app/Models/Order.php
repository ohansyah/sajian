<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'invoice', 'user_id', 'customer_id', 'type', 'initial_price',
    'discount', 'final_price', 'payment_status', 'order_status', 'payment_method',
])]
class Order extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    protected function casts(): array
    {
        return [
            'initial_price' => 'integer',
            'discount' => 'integer',
            'final_price' => 'integer',
        ];
    }

    public static function generateInvoice(): string
    {
        $prefix = date('Ymd');
        $last = static::where('invoice', 'like', "{$prefix}%")
            ->orderBy('invoice', 'desc')
            ->first();

        $number = $last ? (int) substr($last->invoice, -4) + 1 : 1;

        return $prefix.str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
