<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-bold text-gray-900">Laporan Penjualan Produk</h1>
                <p class="mt-2 text-sm text-gray-700">Analisis performa setiap produk berdasarkan penjualan, kuantitas, dan keuntungan.</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="mt-6 p-4 bg-white rounded-lg shadow">
            <div class="mb-4 flex justify-between items-center">
                <div class="flex space-x-2">
                    <button wire:click="setDateRange('today')" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-md transition-colors">
                        Hari Ini
                    </button>
                    <button wire:click="setDateRange('week')" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-md transition-colors">
                        Minggu Ini
                    </button>
                    <button wire:click="setDateRange('month')" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-md transition-colors">
                        Bulan Ini
                    </button>
                </div>
                
                <!-- Comparison Toggle -->
                <div class="flex items-center space-x-2">
                    <label class="inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model.live="compareMode" class="sr-only peer">
                        <div class="relative w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        <span class="ms-3 text-sm font-medium text-gray-700">Bandingkan Periode</span>
                    </label>
                    @if($compareMode)
                        <span class="text-xs text-blue-600 bg-blue-50 px-2 py-1 rounded-full">vs Periode Sebelumnya</span>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="startDate" class="block text-sm font-medium text-gray-700">Tanggal Mulai</label>
                    <input wire:model.lazy="startDate" type="date" id="startDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>
                <div>
                    <label for="endDate" class="block text-sm font-medium text-gray-700">Tanggal Akhir</label>
                    <input wire:model.lazy="endDate" type="date" id="endDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>
                <div>
                    <label for="storeFilter" class="block text-sm font-medium text-gray-700">Toko</label>
                    <select wire:model.lazy="storeFilter" id="storeFilter" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="all">Semua Toko</option>
                        <option value="nanang_store">Nanang Store</option>
                        <option value="bakso">Giling Bakso</option>
                    </select>
                </div>
                <div>
                    <label for="categoryFilter" class="block text-sm font-medium text-gray-700">Kategori</label>
                    <select wire:model.lazy="categoryFilter" id="categoryFilter" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="all">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4 border-t pt-4 flex justify-between items-center">
                <div>
                    <span class="text-sm font-medium text-gray-700">Urutkan Berdasarkan:</span>
                    <span class="isolate inline-flex rounded-md shadow-sm ml-2">
                        <button wire:click="$set('sortBy', 'total_profit')" type="button" class="relative inline-flex items-center rounded-l-md border px-3 py-2 text-sm font-medium {{ $sortBy === 'total_profit' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                            Paling Untung
                        </button>
                        <button wire:click="$set('sortBy', 'total_sales')" type="button" class="relative -ml-px inline-flex items-center border px-3 py-2 text-sm font-medium {{ $sortBy === 'total_sales' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                            Penjualan Tertinggi
                        </button>
                        <button wire:click="$set('sortBy', 'total_quantity')" type="button" class="relative -ml-px inline-flex items-center rounded-r-md border px-3 py-2 text-sm font-medium {{ $sortBy === 'total_quantity' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                            Paling Laris
                        </button>
                    </span>
                </div>
                <button wire:click="runReport" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700">
                    Terapkan
                </button>
            </div>
        </div>

        <!-- Search Input -->
        <div class="mt-6 mb-4">
            <input type="text" 
                   x-data="{ search: '' }"
                   x-model="$root.search"
                   x-init="$root.search = ''"
                   placeholder="🔍 Cari produk, kategori, penjualan, keuntungan..."
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>

        <!-- Data Table -->
        <div wire:loading.remove class="-mx-4 mt-8 shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg overflow-x-auto" x-data="{ search: '' }">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Peringkat</th>
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900">Produk</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Kategori</th>
                        @if($compareMode)
                            <th scope="col" class="px-3 py-3.5 text-center text-sm font-semibold text-gray-900">Trend</th>
                        @endif
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Harga Rata²</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Jml Terjual</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Total Penjualan</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Total Keuntungan</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Margin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse ($productsData as $index => $data)
                        <tr class="hover:bg-gray-50"
                            x-show="search === '' || 
                                '{{ strtolower($data['product_name']) }}'.includes(search.toLowerCase()) ||
                                '{{ strtolower($data['category_name'] ?? '') }}'.includes(search.toLowerCase()) ||
                                '{{ number_format($data['total_sales'], 0) }}'.includes(search.toLowerCase()) ||
                                '{{ number_format($data['total_profit'], 0) }}'.includes(search.toLowerCase()) ||
                                '{{ number_format($data['total_quantity'], 2) }}'.includes(search.toLowerCase())"
                            x-cloak>
                            <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $index + 1 }}</td>
                            <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900">
                                {{ $data['product_name'] }}
                                @if(isset($data['product_type']) && $data['product_type'] === 'bundle')
                                    <span class="ml-2 inline-flex items-center rounded-full bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-800">
                                        📦 Bundle
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-sm text-gray-500">{{ $data['category_name'] }}</td>
                            
                            @if($compareMode)
                                <td class="px-3 py-4 text-sm text-center">
                                    @if($data['trend'] === 'up')
                                        <span class="inline-flex items-center text-green-600 font-medium">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                            </svg>
                                            {{ number_format(abs($data['qty_change_percent']), 1) }}%
                                        </span>
                                    @elseif($data['trend'] === 'down')
                                        <span class="inline-flex items-center text-red-600 font-medium">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6"/>
                                            </svg>
                                            {{ number_format(abs($data['qty_change_percent']), 1) }}%
                                        </span>
                                    @elseif($data['trend'] === 'stable')
                                        <span class="inline-flex items-center text-gray-500 font-medium">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"/>
                                            </svg>
                                            0%
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-blue-600 font-medium text-xs">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                            </svg>
                                            NEW
                                        </span>
                                    @endif
                                </td>
                            @endif
                            
                            <td class="px-3 py-4 text-sm text-right text-gray-500">Rp {{ number_format($data['avg_price'], 0, ',', '.') }}</td>
                            <td class="px-3 py-4 text-sm text-right font-medium">
                                <div>{{ number_format($data['total_quantity']) }}</div>
                                @if($compareMode && isset($data['prev_quantity']))
                                    <div class="text-xs {{ $data['qty_change'] > 0 ? 'text-green-600' : ($data['qty_change'] < 0 ? 'text-red-600' : 'text-gray-400') }}">
                                        {{ $data['qty_change'] > 0 ? '+' : '' }}{{ number_format($data['qty_change']) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-sm text-right">
                                <div>Rp {{ number_format($data['total_sales'], 0, ',', '.') }}</div>
                                @if($compareMode && isset($data['sales_change_percent']))
                                    <div class="text-xs {{ $data['sales_change'] > 0 ? 'text-green-600' : ($data['sales_change'] < 0 ? 'text-red-600' : 'text-gray-400') }}">
                                        {{ $data['sales_change_percent'] > 0 ? '+' : '' }}{{ number_format($data['sales_change_percent'], 1) }}%
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-sm text-right font-bold {{ $data['total_profit'] < 0 ? 'text-red-600' : 'text-green-600' }}">
                                <div>Rp {{ number_format($data['total_profit'], 0, ',', '.') }}</div>
                                @if($compareMode && isset($data['profit_change_percent']))
                                    <div class="text-xs {{ $data['profit_change'] > 0 ? 'text-green-600' : ($data['profit_change'] < 0 ? 'text-red-600' : 'text-gray-400') }}">
                                        {{ $data['profit_change_percent'] > 0 ? '+' : '' }}{{ number_format($data['profit_change_percent'], 1) }}%
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-sm text-right {{ $data['margin_percentage'] < 0 ? 'text-red-600' : 'text-gray-500' }}">{{ number_format($data['margin_percentage'], 1) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $compareMode ? 10 : 9 }}" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data penjualan produk untuk periode dan filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Loading Indicator -->
        <div wire:loading.flex class="w-full items-center justify-center py-10">
             <svg class="animate-spin -ml-1 mr-3 h-8 w-8 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-gray-600">Memuat laporan...</span>
        </div>

    </div>
</div>
