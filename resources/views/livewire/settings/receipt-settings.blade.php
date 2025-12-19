<div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
        <h2 class="text-2xl font-bold mb-6 text-gray-800 border-b pb-2">Pengaturan Struk (Receipt)</h2>

        @if (session()->has('message'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline">{{ session('message') }}</span>
            </div>
        @endif

        <form wire:submit.prevent="save">
            <div class="mb-4">
                <label for="store_name" class="block text-gray-700 text-sm font-bold mb-2">Nama Usaha (Header Struk)</label>
                <input wire:model="store_name" type="text" id="store_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                @error('store_name') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label for="store_address" class="block text-gray-700 text-sm font-bold mb-2">Alamat Usaha (Opsional)</label>
                <input wire:model="store_address" type="text" id="store_address" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                @error('store_address') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
            </div>

            <div class="mb-6">
                <label for="footer_text" class="block text-gray-700 text-sm font-bold mb-2">Teks Footer (Bawah Struk)</label>
                <input wire:model="footer_text" type="text" id="footer_text" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                @error('footer_text') <span class="text-red-500 text-xs italic">{{ $message }}</span> @enderror
            </div>

            <div class="flex items-center justify-between">
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
        
        <div class="mt-8 p-4 bg-gray-50 rounded-lg border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-700 mb-2">Preview Header:</h3>
            <div class="text-center font-mono text-sm bg-white p-4 border border-gray-300 w-64 mx-auto shadow-sm">
                <div class="font-bold">{{ $store_name }}</div>
                <div class="text-xs text-gray-500">{{ $store_address }}</div>
                <div class="my-2 border-b border-dashed border-gray-400"></div>
                <!-- ... content ... -->
                <div class="my-2 border-b border-dashed border-gray-400"></div>
                <div class="text-xs">{{ $footer_text }}</div>
            </div>
        </div>
    </div>
</div>
