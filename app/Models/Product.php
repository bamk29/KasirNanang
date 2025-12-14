<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Product extends Model
{


    protected $fillable = [
        'name',
        'code',
        'description',
        'category_id',
        'supplier_id',
        'product_type',  // NEW: simple or bundle
        'stock',
        'box_stock',
        'retail_price',
        'wholesale_price',
        'wholesale_min_qty',
        'cost_price',
        'base_unit_id',
        'box_unit_id',
        'unit_price',
        'box_price',
        'units_in_box',
        'unit_cost',
        'box_cost',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function getPriceForQuantity($quantity)
    {
        return $quantity >= $this->wholesale_min_qty ? $this->wholesale_price : $this->retail_price;
    }

    public function usage()
    {
        return $this->hasOne(ProductUsage::class);
    }

    public function baseUnit()
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    public function boxUnit()
    {
        return $this->belongsTo(Unit::class, 'box_unit_id');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Bundle product relationships
     */
    public function bundleComponents()
    {
        return $this->belongsToMany(
            Product::class,
            'product_components',
            'bundle_product_id',
            'component_product_id'
        )->withPivot('quantity')->withTimestamps();
    }

    public function components()
    {
        return $this->hasMany(ProductComponent::class, 'bundle_product_id');
    }

    /**
     * Check if this product is a bundle
     */
    public function isBundle(): bool
    {
        return $this->product_type === 'bundle';
    }

    /**
     * Get available quantity
     * For simple products: return stock
     * For bundle products: calculate from components (virtual stock)
     */
    public function getAvailableQuantity(): float
    {
        if (!$this->isBundle()) {
            return (float) $this->stock;
        }
        
        // For bundles: calculate from components
        $components = $this->bundleComponents;
        if ($components->isEmpty()) {
            return 0;
        }
        
        $minAvailable = PHP_INT_MAX;
        foreach ($components as $component) {
            $neededQty = $component->pivot->quantity;
            $availableUnits = floor($component->stock / $neededQty);
            $minAvailable = min($minAvailable, $availableUnits);
        }
        
        return $minAvailable == PHP_INT_MAX ? 0 : $minAvailable;
    }

    /**
     * Adjust product stock and record movement in ledger.
     * 
     * @param float $quantity Amount to adjust (positive adds stock, negative removes stock)
     * @param string $type Type of movement (sale, purchase, adjustment, return, correction, etc)
     * @param string|null $description Description of the movement
     * @param string|null $referenceId Transaction ID or PO ID
     * @param int|null $userId User performing the action (optional, defaults to auth user)
     */
    public function adjustStock($quantity, $type, $description = null, $referenceId = null, $userId = null)
    {
        $currentStock = $this->stock;
        $newStock = $currentStock + $quantity;
        
        $this->stock = $newStock;
        
        // Recalculate box stock if applicable
        if ($this->units_in_box > 0) {
            $this->box_stock = floor($newStock / $this->units_in_box);
        }

        $this->save();

        $this->stockMovements()->create([
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $currentStock,
            'stock_after' => $newStock,
            'description' => $description,
            'reference_id' => $referenceId,
            'user_id' => $userId ?? auth()->id(),
        ]);

        return $newStock;
    }

    public function scopeOrderByUsage($query, $period = '7days')
    {
        $column = match ($period) {
            '30days' => 'last_30_days_count',
            'total' => 'total_count',
            default => 'last_7_days_count'
        };

        return $query->leftJoin('product_usages', 'products.id', '=', 'product_usages.product_id')
            ->select('products.*')
            ->orderByRaw("COALESCE(product_usages.{$column}, 0) DESC");
    }
}
