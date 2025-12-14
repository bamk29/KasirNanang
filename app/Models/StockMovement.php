<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'reference_id',
        'description',
        'user_id',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'reference_id');
    }

    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class, 'reference_id');
    }

    /**
     * Scope untuk filter by type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope untuk filter by product
     */
    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    /**
     * Scope untuk filter by date range
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope untuk stock in (positive movements)
     */
    public function scopeStockIn($query)
    {
        return $query->where('quantity', '>', 0);
    }

    /**
     * Scope untuk stock out (negative movements)
     */
    public function scopeStockOut($query)
    {
        return $query->where('quantity', '<', 0);
    }

    /**
     * Get net change untuk product dalam periode tertentu
     */
    public static function getNetChange($productId, $startDate, $endDate)
    {
        return static::forProduct($productId)
            ->betweenDates($startDate, $endDate)
            ->sum('quantity');
    }
}

