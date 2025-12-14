<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <!-- Header and Filters -->
        <div class="sm:flex sm:items-center print:hidden">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-bold text-gray-900">Laporan Penggunaan Komponen</h1>
                <p class="mt-2 text-sm text-gray-700">Tracking penggunaan komponen dari penjualan langsung dan paket bundle.</p>
            </div>
            <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
                <button onclick="window.print()" type="button" class="inline-flex items-center justify-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:w-auto">
                    Print Laporan
                </button>
            </div>
        </div>

        <div class="mt-6 p-4 bg-white rounded-lg shadow print:hidden">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="selectedDate" class="block text-sm font-medium text-gray-700">Pilih Tanggal</label>
                    <input wire:model="selectedDate" wire:change="runReport" type="date" id="selectedDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Filter Cepat per Toko</label>
                    <div class="mt-1 isolate inline-flex rounded-md shadow-sm w-full">
                        <button wire:click="setStoreFilter('all')" type="button" class="relative inline-flex items-center justify-center rounded-l-md border px-3 py-2 text-sm font-medium w-1/3 {{ $storeFilter === 'all' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                            Semua
                        </button>
                        <button wire:click="setStoreFilter('bakso')" type="button" class="relative -ml-px inline-flex items-center justify-center border px-3 py-2 text-sm font-medium w-1/3 {{ $storeFilter === 'bakso' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                            Bakso
                        </button>
                        <button wire:click="setStoreFilter('nanang_store')" type="button" class="relative -ml-px inline-flex items-center justify-center rounded-r-md border px-3 py-2 text-sm font-medium w-1/3 {{ $storeFilter === 'nanang_store' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                            Toko
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Report Content -->
        <div id="report-content" class="mt-8">
            <!-- Print Header -->
            <div class="hidden print:block mb-8">
                <h1 class="text-2xl font-bold">Laporan Penggunaan Komponen - {{ \Carbon\Carbon::parse($selectedDate)->format('d F Y') }}</h1>
                <p>Dicetak pada: {{ now()->format('d M Y, H:i') }}</p>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white overflow-hidden shadow rounded-lg print:shadow-none print:border">
                    <div class="p-5">
                        <h3 class="text-sm font-medium text-gray-500 truncate">Total Komponen</h3>
                        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $summary['total_components'] ?? 0 }}</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow rounded-lg print:shadow-none print:border">
                    <div class="p-5">
                        <h3 class="text-sm font-medium text-gray-500 truncate">Jual Langsung</h3>
                        <p class="mt-1 text-2xl font-semibold text-blue-600">{{ number_format($summary['total_direct_sales'] ?? 0, 2, ',', '.') }}</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow rounded-lg print:shadow-none print:border">
                    <div class="p-5">
                        <h3 class="text-sm font-medium text-gray-500 truncate">Untuk Bundle</h3>
                        <p class="mt-1 text-2xl font-semibold text-purple-600">{{ number_format($summary['total_bundle_usage'] ?? 0, 2, ',', '.') }}</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow rounded-lg print:shadow-none print:border">
                    <div class="p-5">
                        <h3 class="text-sm font-medium text-gray-500 truncate">% Dari Bundle</h3>
                        <p class="mt-1 text-2xl font-semibold text-green-600">{{ number_format($summary['bundle_percentage'] ?? 0, 1) }}%</p>
                    </div>
                </div>
            </div>

            <!-- Component Usage Details -->
            <div class="mt-8" x-data="{ search: '' }">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium leading-6 text-gray-900">Rincian Penggunaan Komponen pada {{ \Carbon\Carbon::parse($selectedDate)->format('d F Y') }}</h3>
                    <input type="text" 
                           x-model="search" 
                           placeholder="Cari komponen..." 
                           class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block sm:text-sm border-gray-300 rounded-md w-64 print:hidden">
                </div>
                
                <div class="-mx-4 mt-4 overflow-x-auto shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg print:shadow-none print:ring-0">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Nama Komponen</th>
                                <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Stok Awal</th>
                                <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Jual Langsung</th>
                                <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Untuk Bundle</th>
                                <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Total Terpakai</th>
                                <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Stok Akhir</th>
                                <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">% Bundle</th>
                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Digunakan Dalam</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($componentUsageData as $data)
                                <tr x-show="search === '' || 
                                    '{{ strtolower($data['product_name']) }}'.includes(search.toLowerCase()) ||
                                    '{{ number_format($data['starting_stock'] ?? 0, 2) }}'.includes(search.toLowerCase()) ||
                                    '{{ number_format($data['direct_sales'], 2) }}'.includes(search.toLowerCase()) ||
                                    '{{ number_format($data['bundle_usage'], 2) }}'.includes(search.toLowerCase()) ||
                                    '{{ number_format($data['total_usage'], 2) }}'.includes(search.toLowerCase()) ||
                                    '{{ number_format($data['current_stock'] ?? 0, 2) }}'.includes(search.toLowerCase()) ||
                                    '{{ number_format($data['bundle_percentage'], 1) }}'.includes(search.toLowerCase())"
                                    x-cloak>
                                    <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $data['product_name'] }}</td>
                                    <td class="px-3 py-4 text-sm text-right text-blue-600 font-semibold">{{ number_format($data['starting_stock'] ?? 0, 2, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-sm text-right text-blue-600 font-medium">{{ number_format($data['direct_sales'], 2, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-sm text-right text-purple-600 font-medium">{{ number_format($data['bundle_usage'], 2, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-sm text-right text-gray-900 font-bold">{{ number_format($data['total_usage'], 2, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-sm text-right text-green-600 font-semibold">{{ number_format($data['current_stock'] ?? 0, 2, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-sm text-right">
                                        <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium {{ $data['bundle_percentage'] > 50 ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-800' }}">
                                            {{ number_format($data['bundle_percentage'], 1) }}%
                                        </span>
                                    </td>
                                    <td class="px-3 py-4 text-sm text-gray-500">
                                        @if(!empty($data['bundles']))
                                            <div class="space-y-1">
                                                @foreach($data['bundles'] as $bundle)
                                                    <div class="text-xs">
                                                        <span class="font-medium text-purple-700">{{ $bundle['bundle_name'] }}</span>
                                                        <span class="text-gray-600">
                                                            ({{ number_format($bundle['bundles_sold'], 0) }} paket × {{ number_format($bundle['component_qty_per_bundle'], 2, ',', '.') }} = {{ number_format($bundle['total_component_used'], 2, ',', '.') }})
                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-400 italic">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada penggunaan komponen pada tanggal ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
