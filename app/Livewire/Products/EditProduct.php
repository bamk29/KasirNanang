<?php

namespace App\Livewire\Products;

use App\Models\Product;
use App\Models\ProductComponent;
use App\Models\Category;
use App\Models\Supplier;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use App\Models\Unit;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class EditProduct extends Component
{
    public Product $product;

    public $name;
    public $code;
    public $description;
    public $category_id;
    public $supplier_id;
    public $product_type;  // NEW: simple or bundle
    public $stock;
    public $retail_price;
    public $wholesale_price;
    public $wholesale_min_qty;
    public $cost_price;

    public $base_unit_id;
    public $box_unit_id;
    public $unit_price;
    public $box_price;
    public $units_in_box;
    public $unit_cost;
    public $box_cost;
    
    // Bundle components
    public $components = [];  // [['product_id' => '', 'quantity' => 1]]

    protected function rules()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:products,code,' . $this->product->id,
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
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
            'box_cost' => 'nullable|numeric|min:0'
        ];
        
        // Different validation for simple vs bundle
        if ($this->product_type === 'simple') {
            $rules['stock'] = 'required|numeric|min:0';
            $rules['cost_price'] = 'required|numeric|min:0';
        } else {
            // Bundle: components required
            $rules['components'] = 'required|array|min:1';
            $rules['components.*.product_id'] = 'required|exists:products,id';
            $rules['components.*.quantity'] = 'required|numeric|min:0.001';
        }
        
        return $rules;
    }

    public function mount(Product $product)
    {
        $this->product = $product->load('bundleComponents');
        $this->name = $product->name;
        $this->code = $product->code;
        $this->description = $product->description;
        $this->category_id = $product->category_id;
        $this->supplier_id = $product->supplier_id;
        $this->product_type = $product->product_type ?? 'simple';
        $this->stock = $product->stock;
        $this->retail_price = $product->retail_price;
        $this->wholesale_price = $product->wholesale_price;
        $this->wholesale_min_qty = $product->wholesale_min_qty;
        $this->cost_price = $product->cost_price;
        $this->base_unit_id = $product->base_unit_id;
        $this->box_unit_id = $product->box_unit_id;
        $this->unit_price = $product->unit_price;
        $this->box_price = $product->box_price;
        $this->units_in_box = $product->units_in_box;
        $this->unit_cost = $product->unit_cost;
        $this->box_cost = $product->box_cost;
        
        // Load existing bundle components
        if ($this->product_type === 'bundle') {
            foreach ($product->bundleComponents as $component) {
                $this->components[] = [
                    'product_id' => $component->id,
                    'quantity' => $component->pivot->quantity
                ];
            }
        }
    }

    public $calculatedBoxStock = 0;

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

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['stock', 'units_in_box'])) {
            if ($this->units_in_box > 0) {
                $this->calculatedBoxStock = floor($this->stock / $this->units_in_box);
            } else {
                $this->calculatedBoxStock = 0;
            }
        }
    }

    public function save()
    {
        try {
            $validatedData = $this->validate();
            
            if ($this->product_type === 'simple') {
                // Simple product: handle stock separately
                $newStock = $validatedData['stock'];
                unset($validatedData['stock']);

                // Update data non-stok
                $this->product->update($validatedData);

                // Cek perubahan stok
                $currentStock = $this->product->stock;
                $diff = $newStock - $currentStock;

                if (abs($diff) > 0) {
                    $type = $diff > 0 ? 'adjustment' : 'correction';
                    $this->product->adjustStock($diff, $type, 'Manual Adjustment via Edit Product');
                }
            } else {
                // Bundle product: update components
                $components = $validatedData['components'];
                unset($validatedData['components']);
                
                // Bundle stock is always 0 (virtual stock)
                $validatedData['stock'] = 0;
                $validatedData['cost_price'] = 0;
                
                $this->product->update($validatedData);

                // Delete old components and add new ones
                ProductComponent::where('bundle_product_id', $this->product->id)->delete();
                
                foreach ($components as $component) {
                    ProductComponent::create([
                        'bundle_product_id' => $this->product->id,
                        'component_product_id' => $component['product_id'],
                        'quantity' => $component['quantity'],
                    ]);
                }
            }

            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Produk berhasil diperbarui.']);
            return redirect()->route('products.index');

        } catch (ValidationException $e) {
            Log::error('Validation Errors on EditProduct: ', $e->errors());
            $this->dispatch('show-alert', [
                'type' => 'error',
                'message' => 'Gagal menyimpan. Periksa kembali data yang Anda masukkan.'
            ]);
            throw $e;

        } catch (\Exception $e) {
            Log::error('An unexpected error occurred in EditProduct: ' . $e->getMessage());
            $this->dispatch('show-alert', [
                'type' => 'error',
                'message' => 'Terjadi kesalahan tak terduga: ' . $e->getMessage()
            ]);
        }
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

    public function printLabel()
    {
        $printData = [
            'printType' => 'priceLabel',
            'product' => [
                'name' => $this->name,
                'code' => $this->code,
                'price' => $this->retail_price,
                'base_unit' => $this->base_unit_id,
                'box_unit' => $this->box_unit_id,
            ]
        ];

        try {
            Http::timeout(5)->post('http://localhost:8000/print', $printData);
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Label harga untuk ' . $this->name . ' dikirim ke printer!']);
        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal terhubung ke server printer.']);
        }
    }

    public function printQR()
    {
        $printData = [
            'printType' => 'qrLabel',
            'product' => [
                'name' => $this->name,
                'code' => $this->code,
                'price' => $this->retail_price,
            ]
        ];

        try {
            Http::timeout(5)->post('http://localhost:8000/print', $printData);
            $this->dispatch('show-alert', ['type' => 'success', 'message' => 'Label QR Code untuk ' . $this->name . ' dikirim ke printer!']);
        } catch (\Exception $e) {
            $this->dispatch('show-alert', ['type' => 'error', 'message' => 'Gagal terhubung ke server printer.']);
        }
    }

    public function render()
    {
        // Get products for component selection (exclude bundle products and current product)
        $availableProducts = Product::where('product_type', 'simple')
                                    ->where('id', '!=', $this->product->id)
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
        
        return view('livewire.products.edit-product', [
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'base_units' => Unit::orderBy('name')->get(),
            'box_units' => Unit::orderBy('name')->get(),
            'availableProducts' => $availableProducts,
            'productsData' => $productsData
        ]);
    }
}

