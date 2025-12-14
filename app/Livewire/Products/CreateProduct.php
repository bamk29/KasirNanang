<?php

namespace App\Livewire\Products;

use Livewire\Attributes\Validate;
use App\Models\Product;
use App\Models\ProductComponent;
use App\Models\Category;
use App\Models\Supplier;
use Livewire\Component;
use App\Models\Unit;

class CreateProduct extends Component
{
    #[Validate]
    public $name = '';
    public $code = '';
    public $description = '';
    public $category_id = '';
    public $supplier_id = '';
    public $product_type = 'simple';  // NEW: simple or bundle
    public $stock = 0;
    public $retail_price = 0;
    public $wholesale_price = 0;
    public $wholesale_min_qty = 1;
    public $cost_price = 0;

    public $base_unit_id = '';
    public $box_unit_id = '';
    public $unit_price = 0;
    public $box_price = 0;
    public $units_in_box = 1;
    public $unit_cost = 0;
    public $box_cost = 0;
    public $calculatedBoxStock = 0;
    
    // Bundle components
    public $components = [];  // [['product_id' => '', 'quantity' => 1]]

    public function getRecommendedCostPriceProperty()
    {
        if ($this->box_cost > 0 && $this->units_in_box > 0) {
            return $this->box_cost / $this->units_in_box;
        }
        return 0;
    }
    
    /**
     * Calculate available bundle quantity from components
     */
    public function getBundleAvailableQuantityProperty()
    {
        if ($this->product_type !== 'bundle' || empty($this->components)) {
            return 0;
        }
        
        $minAvailable = PHP_INT_MAX;
        
        foreach ($this->components as $component) {
            if (empty($component['product_id']) || empty($component['quantity'])) {
                continue;
            }
            
            $product = Product::find($component['product_id']);
            if (!$product) continue;
            
            $availableUnits = floor($product->stock / $component['quantity']);
            $minAvailable = min($minAvailable, $availableUnits);
        }
        
        return $minAvailable == PHP_INT_MAX ? 0 : $minAvailable;
    }
    
    /**
     * Calculate total retail price of components (per bundle)
     */
    public function getTotalComponentRetailPriceProperty()
    {
        if ($this->product_type !== 'bundle' || empty($this->components)) {
            return 0;
        }
        
        $total = 0;
        
        foreach ($this->components as $component) {
            if (empty($component['product_id']) || empty($component['quantity'])) {
                continue;
            }
            
            $product = Product::find($component['product_id']);
            if (!$product) continue;
            
            $total += $product->retail_price * $component['quantity'];
        }
        
        return $total;
    }
    
    /**
     * Calculate total cost price of components (per bundle)
     */
    public function getTotalComponentCostPriceProperty()
    {
        if ($this->product_type !== 'bundle' || empty($this->components)) {
            return 0;
        }
        
        $total = 0;
        
        foreach ($this->components as $component) {
            if (empty($component['product_id']) || empty($component['quantity'])) {
                continue;
            }
            
            $product = Product::find($component['product_id']);
            if (!$product) continue;
            
            $total += $product->cost_price * $component['quantity'];
        }
        
        return $total;
    }

    protected function rules()
    {
        $rules = [
            'name' => 'required|string|min:3|max:255',
            'code' => 'required|unique:products,code',
            'category_id' => 'required|exists:categories,id',
            'product_type' => 'required|in:simple,bundle',
            'retail_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
            'wholesale_min_qty' => 'required|integer|min:1',
            'base_unit_id' => 'nullable|exists:units,id',
            'box_unit_id' => 'nullable|exists:units,id',
            'unit_price' => 'nullable|numeric|min:0',
            'box_price' => 'nullable|numeric|min:0',
            'units_in_box' => 'nullable|integer|min:1',
            'unit_cost' => 'nullable|numeric|min:0',
            'box_cost' => 'nullable|numeric|min:0',
        ];
        
        // Different validation for simple vs bundle
        if ($this->product_type === 'simple') {
            $rules['stock'] = 'required|integer|min:0';
            $rules['cost_price'] = 'required|numeric|min:0';
        } else {
            // Bundle: components required, stock not needed
            $rules['components'] = 'required|array|min:1';
            $rules['components.*.product_id'] = 'required|exists:products,id|different:id';
            $rules['components.*.quantity'] = 'required|numeric|min:0.001';
        }
        
        return $rules;
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['stock', 'units_in_box'])) {
            if ($this->units_in_box > 0) {
                $this->calculatedBoxStock = floor((int)$this->stock / (int)$this->units_in_box);
            } else {
                $this->calculatedBoxStock = 0;
            }
        }
    }

    public function save()
    {
        $validated = $this->validate();

        if ($this->product_type === 'simple') {
            // Simple product: normal creation with initial stock
            $initialStock = (int) $validated['stock'];
            $validated['stock'] = 0;

            $product = Product::create($validated);

            if ($initialStock > 0) {
                $product->adjustStock($initialStock, 'item_add', 'Initial Stock via Create Product');
            }
        } else {
            // Bundle product: create with components
            $components = $validated['components'];
            unset($validated['components']);
            
            // Bundle stock is always 0 (virtual stock)
            $validated['stock'] = 0;
            $validated['cost_price'] = 0;  // Bundle doesn't have cost_price
            
            $product = Product::create($validated);

            // Save bundle components
            foreach ($components as $component) {
                ProductComponent::create([
                    'bundle_product_id' => $product->id,
                    'component_product_id' => $component['product_id'],
                    'quantity' => $component['quantity'],
                ]);
            }
        }

        $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Produk berhasil ditambahkan.']);
        return redirect()->route('products.index');
    }
    
    public function addComponent()
    {
        $this->components[] = ['product_id' => '', 'quantity' => 1];
    }
    
    public function removeComponent($index)
    {
        unset($this->components[$index]);
        $this->components = array_values($this->components);  // Re-index
    }

    public function generateCode()
    {
        $prefix = 'P';
        $lastProduct = Product::latest('id')->first();
        $nextId = $lastProduct ? $lastProduct->id + 1 : 1;
        $this->code = $prefix . str_pad($nextId, 5, '0', STR_PAD_LEFT);
    }

    public function mount()
    {
        $this->generateCode();
    }

    public function render()
    {
        // Get products for component selection (exclude bundle products to prevent circular dependency)
        $availableProducts = Product::where('product_type', 'simple')
                                    ->orderBy('name')
                                    ->get();
        
        // Prepare products data for Alpine.js (client-side calculations)
        $productsData = $availableProducts->mapWithKeys(function($product) {
            return [$product->id => [
                'id' => $product->id,
                'name' => $product->name,
                'stock' => $product->stock,
                'retail_price' => $product->retail_price,
                'cost_price' => $product->cost_price,
            ]];
        });
        
        return view('livewire.products.create-product', [
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'base_units' => Unit::orderBy('name')->get(),
            'box_units' => Unit::orderBy('name')->get(),
            'availableProducts' => $availableProducts,
            'productsData' => $productsData
        ]);
    }
}
