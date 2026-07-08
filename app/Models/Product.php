<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'description', 'image', 'stock', 'daily_stock', 'cogs', 'price', 'is_active', 'category_id'])]
class Product extends Model
{
    use SoftDeletes;

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'daily_stock' => 'integer',
            'cogs' => 'integer',
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
