<div class="min-h-screen bg-slate-50 pb-20" 
     x-data="{
        physicalCounts: {},
        selectedProducts: @entangle('selectedProducts'),
        categoryFilter: @entangle('categoryFilter'),
        searchTerm: @entangle('searchTerm'),
        periodType: @entangle('periodType'),
        
        init() {
            // Watch for filter changes and clear state
            this.$watch('categoryFilter', () => { 
                this.physicalCounts = {}; 
                this.selectedProducts = [];
            });
            this.$watch('searchTerm', () => { 
                // Don't clear on search, just on category/period change
            });
            this.$watch('periodType', () => { 
                this.physicalCounts = {}; 
                this.selectedProducts = [];
            });
            
            // Listen for save success event to clear input fields
            window.addEventListener('opname-saved', () => {
                this.physicalCounts = {};
                this.selectedProducts = [];
            });
        },
        
        updatePhysical(productId, value) {
            this.physicalCounts[productId] = parseFloat(value) || 0;
        },
        
        calculateGap(expected, productId) {
            if (!this.physicalCounts[productId]) return null;
            return this.physicalCounts[productId] - expected;
        },
        
        saveOpname() {
            console.log('Alpine physicalCounts:', this.physicalCounts);
            console.log('Selected products:', this.selectedProducts);
            
            // Sync to Livewire using set method  
            $wire.set('physicalCounts', this.physicalCounts);
            
            // Small delay to ensure sync completes
            setTimeout(() => {
                $wire.call('saveOpname').then(() => {
                    // Clear Alpine state after successful save
                    this.physicalCounts = {};
                    this.selectedProducts = [];
                    console.log('Save completed, state cleared');
                });
            }, 100);
        }
    }">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between py-4 gap-4">
                <div class="flex items-center gap-4">
                    <a href="{{ route('dashboard') }}" class="p-2 rounded-full hover:bg-slate-100 transition-colors">
                        <svg class="w-6 h-6 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </a>
                    <div>
                        <h1 class="text-2xl font-bold text-slate-800">Stock Opname</h1>
                        <p class="text-sm text-slate-500">Perhitungan stok fisik dengan analisa penjualan (Sorted: Paling sering dibeli)</p>
                    </div>
                </div>
                
                <button x-show="selectedProducts.length > 0"
                    @click="
                        Swal.fire({
                            title: 'Konfirmasi',
                            text: 'Yakin ingin terapkan opname untuk ' + selectedProducts.length + ' produk terpilih?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Terapkan',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $wire.set('physicalCounts', physicalCounts);
                                $wire.call('saveOpname');
                            }
                        })
                    "
                    class="bg-blue-600 text-white px-6 py-2.5 rounded-lg hover:bg-blue-700 flex items-center gap-2 font-medium shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span x-text="'Terapkan Opname (' + selectedProducts.length + ')'"></span>
                </button>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        @if (session()->has('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                {{ session('success') }}
            </div>
        @endif
        
        @if (session()->has('error'))
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                {{ session('error') }}
            </div>
        @endif

        <!-- Info Box -->
        <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-blue-600 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                </svg>
                <div class="flex-1">
                    <h3 class="font-semibold text-blue-900 mb-1">Cara Menggunakan Stock Opname</h3>
                    <ul class="text-sm text-blue-800 space-y-1">
                        <li>• Pilih periode untuk melihat data penjualan</li>
                        <li>• Kolom <strong>Expected</strong> = Stok System - Terjual (perkiraan stok seharusnya)</li>
                        <li>• Masukkan stok fisik yang dihitung di lapangan pada kolom <strong>Stok Fisik</strong></li>
                        <li>• <strong>Gap</strong> akan otomatis terhitung (positif = lebih, negatif = kurang)</li>
                        <li>• Centang produk yang mau diupdate, lalu klik <strong>Terapkan Opname</strong></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Category Filter -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Business Unit</label>
                    <select wire:model.live="categoryFilter" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200">
                        <option value="all">Semua Unit</option>
                        <option value="giling_bakso">Giling Bakso</option>
                        <option value="nanang_store">Nanang Store</option>
                    </select>
                </div>

                <!-- Period Filter -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Periode Penjualan</label>
                    <select wire:model.live="periodType" wire:change="setPeriod($event.target.value)" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200">
                        <option value="today">Hari Ini</option>
                        <option value="7days">7 Hari Terakhir</option>
                        <option value="30days">30 Hari Terakhir</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>

                <!-- Custom Date Range (shown only if custom selected) -->
                @if($periodType === 'custom')
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Dari Tanggal</label>
                        <input type="datetime-local" wire:model.live="startDate" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Sampai Tanggal</label>
                        <input type="datetime-local" wire:model.live="endDate" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200">
                    </div>
                @endif

                <!-- Search with Autocomplete -->
                <div class="{{ $periodType === 'custom' ? 'md:col-span-2 lg:col-span-4' : '' }}" 
                     x-data="{
                         search: @entangle('searchTerm'),
                         products: [],
                         isSearching: false,
                         
                         async searchProducts() {
                             if (this.search.length < 2) {
                                 this.products = [];
                                 return;
                             }
                             
                             this.isSearching = true;
                             try {
                                 const response = await fetch(`/api/products?q=${encodeURIComponent(this.search)}`, {
                                     headers: {
                                         'Accept': 'application/json',
                                         'X-Requested-With': 'XMLHttpRequest'
                                     }
                                 });
                                 
                                 if (response.ok) {
                                     this.products = await response.json();
                                 }
                             } catch (error) {
                                 console.error('Search error:', error);
                             } finally {
                                 this.isSearching = false;
                             }
                         },
                         
                         selectProduct(product) {
                             this.search = product.name;
                             this.products = [];
                             $wire.searchTerm = product.name;
                         }
                     }">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Cari Produk</label>
                    <div class="relative">
                        <input type="text" 
                            x-model="search"
                            @input.debounce.300ms="searchProducts()"
                            placeholder="Ketik minimal 2 karakter untuk mencari..." 
                            class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 pr-10">
                        
                        <!-- Loading spinner -->
                        <div x-show="isSearching" class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <svg class="animate-spin h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        
                        <!-- Search Results Dropdown -->
                        <div x-show="products.length > 0" x-cloak class="absolute z-50 mt-1 w-full bg-white rounded-xl shadow-xl border border-slate-200 max-h-60 overflow-y-auto">
                            <template x-for="product in products" :key="product.id">
                                <button type="button" 
                                    @click="selectProduct(product)"
                                    class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-colors border-b border-slate-100 last:border-0 group">
                                    <div class="font-medium text-slate-800 group-hover:text-blue-600" x-text="product.name"></div>
                                    <div class="text-xs text-slate-500">
                                        Stok: <span class="font-bold" x-text="product.stock"></span>
                                        <span x-show="product.code" class="ml-2 text-slate-400">| Kode: <span x-text="product.code"></span></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Color Legend -->
        <div class="flex gap-4 mb-4 text-sm">
            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-full bg-green-500"></span>
                <span>Gap = 0 (Sesuai)</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-full bg-yellow-500"></span>
                <span>Gap 1-10 (Minor)</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-full bg-red-500"></span>
                <span>Gap >10 (Major)</span>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-slate-100">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b">
                        <tr>
                            <th class="p-4 w-10">
                                <input type="checkbox" 
                                    wire:click="$toggle('selectAll')" 
                                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            </th>
                            <th class="p-4 font-semibold text-slate-600">Produk</th>
                            <th class="p-4 font-semibold text-slate-600 text-center">Stok System</th>
                            <th class="p-4 font-semibold text-slate-600 text-center">Terjual</th>
                            <th class="p-4 font-semibold text-slate-600 text-center">Expected</th>
                            <th class="p-4 font-semibold text-slate-600 text-center">Stok Fisik</th>
                            <th class="p-4 font-semibold text-slate-600 text-center">Gap/Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                            @php
                                $gapColor = 'text-slate-400';
                                $gapBg = 'bg-slate-50';
                                
                                if ($product->gap !== null) {
                                    $absGap = abs($product->gap);
                                    if ($absGap === 0) {
                                        $gapColor = 'text-green-700';
                                        $gapBg = 'bg-green-50';
                                    } elseif ($absGap <= 10) {
                                        $gapColor = 'text-yellow-700';
                                        $gapBg = 'bg-yellow-50';
                                    } else {
                                        $gapColor = 'text-red-700';
                                        $gapBg = 'bg-red-50';
                                    }
                                }
                            @endphp
                            
                            <tr wire:key="opname-row-{{ $product->id }}" class="hover:bg-slate-50 transition-colors">
                                <td class="p-4">
                                    <input type="checkbox" 
                                        value="{{ $product->id }}" 
                                        wire:model.live="selectedProducts" 
                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                </td>
                                <td class="p-4">
                                    <div class="font-medium text-slate-900">{{ $product->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $product->code }}</div>
                                    <div class="text-xs text-slate-400">{{ $product->category_name }}</div>
                                    @if($product->last_opname)
                                        <div class="text-xs text-blue-600 mt-1">
                                            <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            Opname: 
                                            @if($product->last_opname->isToday())
                                                <span class="font-medium">Hari ini {{ $product->last_opname->format('H:i') }}</span>
                                            @elseif($product->last_opname->isYesterday())
                                                <span class="font-medium">Kemarin {{ $product->last_opname->format('H:i') }}</span>
                                            @elseif($product->last_opname->diffInDays() < 7)
                                                <span class="font-medium">{{ $product->last_opname->diffForHumans() }}</span>
                                            @else
                                                <span>{{ $product->last_opname->format('d M Y') }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="p-4 text-center">
                                    <span class="font-mono font-bold text-slate-800">{{ number_format($product->stock_system, 2) }}</span>
                                </td>
                                <td class="p-4 text-center">
                                    <span class="font-mono text-blue-600">{{ number_format($product->sold, 2) }}</span>
                                </td>
                                <td class="p-4 text-center">
                                    <span class="font-mono font-semibold text-slate-700">{{ number_format($product->expected, 2) }}</span>
                                </td>
                                <td class="p-4 text-center">
                                    <input type="number" 
                                        x-model.number="physicalCounts[{{ $product->id }}]"
                                        @input="physicalCounts[{{ $product->id }}] = parseFloat($event.target.value) || null"
                                        step="0.01"
                                        placeholder="0"
                                        class="w-24 px-2 py-1 text-center rounded border-slate-300 focus:border-blue-500 focus:ring focus:ring-blue-200 font-mono">
                                </td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center">
                                        @php $expected = $product->expected; @endphp
                                        <span x-show="physicalCounts[{{ $product->id }}] !== null && physicalCounts[{{ $product->id }}] !== undefined"
                                            x-bind:class="{
                                                'text-green-700 bg-green-50': Math.abs((physicalCounts[{{ $product->id }}] || 0) - {{ $expected }}) === 0,
                                                'text-yellow-700 bg-yellow-50': Math.abs((physicalCounts[{{ $product->id }}] || 0) - {{ $expected }}) > 0 && Math.abs((physicalCounts[{{ $product->id }}] || 0) - {{ $expected }}) <= 10,
                                                'text-red-700 bg-red-50': Math.abs((physicalCounts[{{ $product->id }}] || 0) - {{ $expected }}) > 10
                                            }"
                                            class="px-3 py-1.5 rounded-lg font-mono font-bold">
                                            <span x-text="(((physicalCounts[{{ $product->id }}] || 0) - {{ $expected }}) >= 0 ? '+' : '') + ((physicalCounts[{{ $product->id }}] || 0) - {{ $expected }}).toFixed(2)"></span>
                                        </span>
                                        <span x-show="!physicalCounts[{{ $product->id }}] && physicalCounts[{{ $product->id }}] !== 0" 
                                            class="text-slate-400 text-xs">-</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-500">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                        </svg>
                                        <p class="font-medium">Tidak ada produk ditemukan</p>
                                        <p class="text-sm">Coba ubah filter atau kata kunci pencarian</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if(count($products) > 0)
                <div class="p-4 border-t bg-slate-50 text-sm text-slate-600">
                    Menampilkan {{ count($products) }} produk
                    @if(count($selectedProducts) > 0)
                        • <strong class="text-blue-600">{{ count($selectedProducts) }} dipilih</strong>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
