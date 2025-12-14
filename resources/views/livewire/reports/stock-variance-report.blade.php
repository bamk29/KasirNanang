<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center justify-between">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-bold text-gray-900">Laporan Selisih Stok</h1>
                <p class="mt-2 text-sm text-gray-700">Deteksi perbedaan antara stok yang seharusnya dengan stok aktual untuk mengidentifikasi kehilangan atau kesalahan pencatatan.</p>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Produk</dt>
                                <dd class="text-lg font-semibold text-gray-900">{{ $stats['total_products'] }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Ada Selisih</dt>
                                <dd class="text-lg font-semibold text-yellow-600">{{ $stats['products_with_variance'] }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Kritis (>10 pcs)</dt>
                                <dd class="text-lg font-semibold text-red-600">{{ $stats['critical_variances'] }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Selisih</dt>
                                <dd class="text-lg font-semibold {{ $stats['total_variance'] < 0 ? 'text-red-600' : 'text-blue-600' }}">
                                    {{ $stats['total_variance'] > 0 ? '+' : '' }}{{ number_format($stats['total_variance']) }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="mt-6 p-4 bg-white rounded-lg shadow" x-data="{
            startDate: '{{ $startDate }}',
            endDate: '{{ $endDate }}',
            storeFilter: '{{ $storeFilter }}',
            categoryFilter: '{{ $categoryFilter }}',
            varianceFilter: '{{ $varianceFilter }}',
            applyFilters() {
                $wire.set('startDate', this.startDate);
                $wire.set('endDate', this.endDate);
                $wire.set('storeFilter', this.storeFilter);
                $wire.set('categoryFilter', this.categoryFilter);
                $wire.set('varianceFilter', this.varianceFilter);
                $wire.runReport();
            }
        }">
            <div class="mb-4 flex space-x-2">
                <button wire:click="setDateRange('week')" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-md transition-colors">
                    Minggu Ini
                </button>
                <button wire:click="setDateRange('month')" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-md transition-colors">
                    Bulan Ini
                </button>
                <button wire:click="setDateRange('year')" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-md transition-colors">
                    Tahun Ini
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label for="startDate" class="block text-sm font-medium text-gray-700">Tanggal Mulai</label>
                    <input x-model="startDate" type="date" id="startDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>
                <div>
                    <label for="endDate" class="block text-sm font-medium text-gray-700">Tanggal Akhir</label>
                    <input x-model="endDate" type="date" id="endDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>
                <div>
                    <label for="storeFilter" class="block text-sm font-medium text-gray-700">Toko</label>
                    <select x-model="storeFilter" id="storeFilter" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="all">Semua Toko</option>
                        <option value="nanang_store">Nanang Store</option>
                        <option value="bakso">Giling Bakso</option>
                    </select>
                </div>
                <div>
                    <label for="categoryFilter" class="block text-sm font-medium text-gray-700">Kategori</label>
                    <select x-model="categoryFilter" id="categoryFilter" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="all">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="varianceFilter" class="block text-sm font-medium text-gray-700">Tampilkan</label>
                    <select x-model="varianceFilter" id="varianceFilter" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="all">Semua Produk</option>
                        <option value="variance_only">Ada Selisih Saja</option>
                        <option value="critical">Kritis Saja (>10)</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 border-t pt-4 flex justify-end">
                <button @click="applyFilters()" type="button" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700">
                    🔍 Terapkan Filter
                </button>
            </div>
        </div>

        <!-- Legend -->
        <div class="mt-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
            <div class="flex items-center space-x-6 text-xs">
                <div class="flex items-center">
                    <div class="w-3 h-3 rounded-full bg-green-500 mr-2"></div>
                    <span class="text-gray-600">Normal (selisih 0)</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 rounded-full bg-yellow-300 mr-2"></div>
                    <span class="text-gray-600">Minor (1-2 pcs)</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 rounded-full bg-yellow-500 mr-2"></div>
                    <span class="text-gray-600">Warning (3-10 pcs)</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 rounded-full bg-red-600 mr-2"></div>
                    <span class="text-gray-600">Critical (>10 pcs)</span>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div wire:loading.remove class="-mx-4 mt-8 shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Status</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Produk</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Kategori</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Stok Awal</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Masuk</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Keluar</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Seharusnya</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Aktual</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Selisih</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">%</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse ($varianceData as $data)
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 pl-4 pr-3 text-sm sm:pl-6">
                                <div class="flex items-center">
                                    @if($data['severity'] === 'normal')
                                        <div class="w-3 h-3 rounded-full bg-green-500" title="Normal"></div>
                                    @elseif($data['severity'] === 'minor')
                                        <div class="w-3 h-3 rounded-full bg-yellow-300" title="Minor"></div>
                                    @elseif($data['severity'] === 'warning')
                                        <div class="w-3 h-3 rounded-full bg-yellow-500" title="Warning"></div>
                                    @else
                                        <div class="w-3 h-3 rounded-full bg-red-600" title="Critical"></div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-4 text-sm font-medium text-gray-900">{{ $data['product_name'] }}</td>
                            <td class="px-3 py-4 text-sm text-gray-500">{{ $data['category_name'] }}</td>
                            <td class="px-3 py-4 text-sm text-right text-gray-500">{{ number_format($data['stock_at_start']) }}</td>
                            <td class="px-3 py-4 text-sm text-right text-green-600">+{{ number_format($data['stock_in']) }}</td>
                            <td class="px-3 py-4 text-sm text-right text-red-600">-{{ number_format($data['stock_out']) }}</td>
                            <td class="px-3 py-4 text-sm text-right text-gray-900 font-medium">{{ number_format($data['expected_stock']) }}</td>
                            <td class="px-3 py-4 text-sm text-right text-blue-600 font-medium">{{ number_format($data['actual_stock']) }}</td>
                            <td class="px-3 py-4 text-sm text-right font-bold {{ $data['variance'] < 0 ? 'text-red-600' : ($data['variance'] > 0 ? 'text-green-600' : 'text-gray-500') }}">
                                {{ $data['variance'] > 0 ? '+' : '' }}{{ number_format($data['variance']) }}
                            </td>
                            <td class="px-3 py-4 text-sm text-right text-gray-500">{{ number_format($data['variance_percentage'], 1) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data untuk periode yang dipilih.</td>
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
