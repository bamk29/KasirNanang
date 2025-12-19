<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Customer;
use App\Models\TransactionDetail;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('q', '');
        $categoryId = $request->query('category_id', '');
        $customerId = $request->query('customer_id', '');

        // If performing a specific search or category filter, strict caching is difficult/unnecessary 
        // because combinations are infinite. We fetch directly.
        // But for the default view (no search, no category), we can leverage caching carefully.
        
        // HOWEVER, with the new requirement to show "Personal Recommendations" at the top for a specific customer,
        // the "default view" now depends on WHO the customer is.
        
        // DEBUG: Log incoming request params to debug Mobile issue
        \Illuminate\Support\Facades\Log::info('Product Search Request:', [
            'q' => $search, 
            'cat_id' => $categoryId, 
            'cust_id' => $customerId,
            'is_mobile' => $request->header('User-Agent')
        ]);

        return $this->fetchProducts($search, $categoryId, $customerId);
    }

    private function fetchProducts($search, $categoryId, $customerId = null)
    {
        // 1. Base Query Construction with Usage Stats join (Always join for consistent sorting)
        // 1. Base Query Construction with Usage Stats join (Always join for consistent sorting)
        // FIX: Use subquery to Aggregate usage counts first to prevent duplicate rows from exploding the result set
        $usageSubquery = \Illuminate\Support\Facades\DB::table('product_usages')
            ->select('product_id', \Illuminate\Support\Facades\DB::raw('SUM(usage_count) as usage_count'))
            ->groupBy('product_id');

        $query = Product::query()
            ->select('products.id', 'products.name', 'products.code', 'products.retail_price', 'products.stock', 'products.category_id', 'products.wholesale_price', 'products.wholesale_min_qty', 'products.cost_price', 'products.box_cost', 'products.units_in_box', 'products.description', 'products.product_type')
            // ->leftJoin('product_usages', 'products.id', '=', 'product_usages.product_id');
            ->leftJoinSub($usageSubquery, 'product_usages', 'products.id', '=', 'product_usages.product_id');

        // 2. Handle Search & Category Filtering
        if ($search) {
             // Optimized search
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "{$search}%")
                  ->orWhere('products.code', 'like', "{$search}%")
                  ->orWhere('products.name', 'like', "%{$search}%")
                  ->orWhere('products.code', 'like', "%{$search}%")
                  ->orWhere('products.description', 'like', "%{$search}%");
            });
            
            // Order by: 
            // 1. Relevance (Exact/Prefix)
            // 2. Popularity (Most used items first)
            // 3. Alphabetical
            $query->orderByRaw("CASE WHEN products.name = ? THEN 1 WHEN products.code = ? THEN 2 WHEN products.name LIKE ? THEN 3 WHEN products.code LIKE ? THEN 4 ELSE 5 END", [$search, $search, "{$search}%", "{$search}%"])
                  ->orderBy('product_usages.usage_count', 'desc')
                  ->orderBy('products.name', 'asc');

            $products = $query->when($categoryId, fn($q) => $q->where('products.category_id', $categoryId))
                ->limit(100) // Increased limit to prevent relevant items from being cut off
                ->get()
                ->map(function($p) { $p->is_recommended = false; return $p; });
        } elseif ($categoryId) {
            // Category Filter
             $products = $query->where('products.category_id', $categoryId)
                ->orderBy('products.name', 'asc')
                ->limit(50)->get()
                ->map(function($p) { $p->is_recommended = false; return $p; });

        } elseif ($customerId) {
            // 3. Customer Recommendations (Default View with Customer)
            
            // A. Personal Recommendations
            $recommendations = TransactionDetail::whereHas('transaction', function ($q) use ($customerId) {
                    $q->where('customer_id', $customerId);
                })
                ->select('product_id', DB::raw('count(*) as frequency'))
                ->with('product')
                ->groupBy('product_id')
                ->orderByDesc('frequency')
                ->limit(20)
                ->get()
                ->map(function ($item) {
                    $product = $item->product;
                    if ($product) {
                        $product->is_recommended = true;
                        // Manual select fields if needed, or rely on model serialization
                    }
                    return $product;
                })
                ->filter()
                ->values();
                
            $recommendedIds = $recommendations->pluck('id')->toArray();
            
            // B. Global Popular Items (excluding recommendations)
            // Base query already has leftJoin to product_usages, so we can just order by usage_count
            // B. Global Popular Items (excluding recommendations)
            // Base query already has leftJoin to product_usages, so we can just order by usage_count
            // Fix: Apply same subquery join
            $globalPopular = Product::select('products.id', 'products.name', 'products.code', 'products.retail_price', 'products.stock', 'products.category_id', 'products.wholesale_price', 'products.wholesale_min_qty', 'products.cost_price', 'products.box_cost', 'products.units_in_box', 'products.description', 'products.product_type')
                  ->leftJoinSub($usageSubquery, 'product_usages', 'products.id', '=', 'product_usages.product_id')
                  ->whereNotIn('products.id', $recommendedIds)
                  ->orderBy('product_usages.usage_count', 'desc')
                  ->orderBy('products.name', 'asc')
                  ->limit(30)
                  ->get()
                  ->map(function ($product) {
                      $product->is_recommended = false;
                      return $product;
                  });
                  
             $products = $recommendations->merge($globalPopular);
             
        } else {
            // 4. Default Global Popular (No Customer)
            // Base query has leftJoin, so just order
            $query->orderBy('product_usages.usage_count', 'desc')
                  ->orderBy('products.name', 'asc');
                  
            $products = $query->limit(50)->get()
                ->map(function($p) { $p->is_recommended = false; return $p; });
        }

        // Common Post-Processing: Bundle Stock
        $products = $products->map(function ($product) {
            if ($product->product_type === 'bundle') {
                $bundleProduct = Product::with('bundleComponents')->find($product->id);
                if ($bundleProduct) {
                    $product->stock = $bundleProduct->getAvailableQuantity();
                }
            }
            return $product;
        });
        
        // Ensure values are re-indexed and unique
        
        // DEBUG: Log the first product to see what's actually being returned
        if ($products->isNotEmpty()) {
            \Illuminate\Support\Facades\Log::info('DEBUG: API Product Sample', ['first_item' => $products->first()]);
        } else {
             \Illuminate\Support\Facades\Log::info('DEBUG: API Product Empty', ['count' => 0]);
        }
        
        return response()->json($products->unique('id')->values());
    }

    public function getByCode($code)
    {
        $product = Product::where('code', $code)->first();

        if ($product) {
            return response()->json($product);
        }

        return response()->json(['message' => 'Produk tidak ditemukan'], 404);
    }

    public function getCategories()
    {
        // DEBUG: Force Clear Cache to verify fix
        // Cache::forget('product_categories'); 
        
        // Cache categories for 24 hours (86400 seconds)
        $categories = Cache::remember('product_categories', 86400, function () {
            $data = Category::select('id', 'name')
                ->orderBy('name', 'asc')
                ->get();
            \Illuminate\Support\Facades\Log::info('DEBUG: Regenerating Category Cache', ['count' => $data->count(), 'sample' => $data->take(3)]);
            return $data;
        });
        
        \Illuminate\Support\Facades\Log::info('DEBUG: Serving Categories', ['count' => $categories->count()]);
        
        return response()->json($categories);
    }

    public function getForPurchaseOrder(Request $request)
    {
        $search = $request->query('q', '');

        $products = Product::query()
            ->when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            })
            ->select('id', 'name', 'code', 'stock', 'units_in_box', 'unit_cost', 'box_cost', 'cost_price')
            ->limit(10)
            ->get();

        return response()->json($products);
    }

    public function getRecommendations(Customer $customer)
    {
        $products = TransactionDetail::whereHas('transaction', function ($query) use ($customer) {
                $query->where('customer_id', $customer->id);
            })
            ->select('product_id', DB::raw('count(*) as frequency'))
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('frequency')
            ->limit(20)
            ->get()
            ->map(function ($item) {
                return $item->product;
            })
            ->filter()
            ->values();

        // Fallback: If no personal history, return global popular products
        // Fallback: If no personal history, return global popular products
        if ($products->isEmpty()) {
             // FIX: Duplicate prevention
             $usageSubquery = \Illuminate\Support\Facades\DB::table('product_usages')
                ->select('product_id', \Illuminate\Support\Facades\DB::raw('SUM(usage_count) as usage_count'))
                ->groupBy('product_id');

             $products = Product::select('products.id', 'products.name', 'products.code', 'products.retail_price', 'products.stock', 'products.category_id', 'products.wholesale_price', 'products.wholesale_min_qty', 'products.cost_price', 'products.box_cost', 'products.units_in_box', 'products.description', 'products.product_type')
                  ->leftJoinSub($usageSubquery, 'product_usages', 'products.id', '=', 'product_usages.product_id')
                  ->orderBy('product_usages.usage_count', 'desc')
                  ->orderBy('products.name', 'asc')
                  ->limit(20)
                  ->get();
        }

        return response()->json($products);
    }

    public function search(Request $request)
    {
        $search = $request->query('q', '');
        
        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $products = Product::where('name', 'like', "%{$search}%")
            ->orWhere('code', 'like', "%{$search}%")
            ->orWhere('barcode', 'like', "%{$search}%")
            ->orWhere('description', 'like', "%{$search}%")
            ->select('id', 'name', 'code', 'barcode', 'stock')
            ->limit(10)
            ->get();

        return response()->json($products);
    }
}
