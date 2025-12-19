<div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="mx-auto h-16 w-16 bg-gradient-to-tr from-indigo-500 to-purple-500 rounded-xl shadow-lg flex items-center justify-center transform rotate-3 hover:rotate-6 transition-transform duration-300">
            <svg class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 11H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
        </div>
        <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
            Aktivasi KasirNanang PRO
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Masukkan kode lisensi untuk membuka fitur unlimited.
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 shadow rounded-lg sm:px-10 border border-gray-100 relative overflow-hidden">
            
            <!-- Pro Badge Decoration -->
            <div class="absolute top-0 right-0 -mr-8 -mt-8 w-24 h-24 bg-gradient-to-br from-yellow-400 to-yellow-600 transform rotate-45 flex items-end justify-center pb-2 pl-2 shadow-sm">
                <span class="text-white font-bold text-xs uppercase tracking-widest transform -rotate-45">PRO</span>
            </div>

            <div class="mb-6 bg-indigo-50 rounded-lg p-4 border border-indigo-100 text-center">
                <p class="text-xs text-gray-500 uppercase tracking-wide font-semibold">Harga Spesial</p>
                <div class="flex items-center justify-center space-x-2 mt-1">
                    <span class="text-sm text-gray-400 line-through">Rp 500.000</span>
                    <span class="text-2xl font-bold text-indigo-700">Rp 250.000</span>
                </div>
                <p class="text-[10px] text-gray-400 mt-1 italic">*Nego? Tanya admin via WA</p>
            </div>

            <form class="space-y-6" wire:submit.prevent="activate">
                <div>
                    <label for="license_key" class="block text-sm font-medium text-gray-700">
                        License Key
                    </label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <input wire:model="licenseKey" type="text" id="license_key" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md py-3 text-center tracking-widest" placeholder="XXXX-XXXX-XXXX-XXXX">
                    </div>
                </div>

                <!-- Alerts handled by SweetAlert via Livewire events -->

                <div>
                    <button type="submit" wire:loading.attr="disabled" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors duration-200">
                        <svg wire:loading class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Aktifkan Sekarang</span>
                    </button>
                </div>
            </form>

            <div class="mt-8">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-200"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-400 text-xs">Atau kirim Hardware ID Manual</span>
                    </div>
                </div>

                <div class="mt-4">
                <div class="mt-4">
                    <label class="block text-xs font-medium text-gray-500 text-center mb-2">Hardware ID Anda:</label>
                    <div class="flex items-center justify-center space-x-2">
                        <div class="relative rounded-md shadow-sm w-full max-w-xs">
                            <input type="text" id="machine_id" readonly value="{{ $machineId }}" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md bg-gray-50 text-center font-mono text-gray-600 cursor-not-allowed">
                        </div>
                        <button type="button" onclick="copyMachineId()" class="inline-flex items-center p-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" title="Copy ID">
                            <svg class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                        </button>
                    </div>
                    <p id="copy_msg" class="text-[10px] text-green-600 text-center mt-1 hidden font-semibold transition-opacity duration-300">ID berhasil disalin! ✅</p>
                </div>
    
                <div class="mt-4 flex flex-col space-y-3 justify-center">
                    <a href="https://wa.me/6282167996595?text={{ urlencode('Halo Admin, saya ingin aktivasi KasirNanang PRO. Hardware ID saya: ' . $machineId) }}" 
                       target="_blank"
                       class="inline-flex justify-center items-center px-4 py-2 bg-green-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-600 active:bg-green-700 focus:outline-none focus:border-green-700 focus:ring ring-green-300 disabled:opacity-25 transition ease-in-out duration-150">
                        <svg class="h-5 w-5 mr-2" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                        Kirim ID ke Admin (WA)
                    </a>

                    <a href="https://chat.whatsapp.com/D5Thu1ocJ6l1vp9e3APWgq" 
                       target="_blank"
                       class="inline-flex justify-center items-center px-4 py-2 bg-blue-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-600 active:bg-blue-700 focus:outline-none focus:border-blue-700 focus:ring ring-blue-300 transition ease-in-out duration-150">
                        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        Gabung Grup Diskusi
                    </a>
                </div>
            </div>
            
            <script src="{{ asset('js/sounds.js') }}"></script>
            <script>
                function copyMachineId() {
                    var copyText = document.getElementById("machine_id");
                    copyText.select();
                    copyText.setSelectionRange(0, 99999); 
                    navigator.clipboard.writeText(copyText.value);
                    
                    var msg = document.getElementById("copy_msg");
                    msg.classList.remove('hidden');
                    setTimeout(function(){ msg.classList.add('hidden'); }, 2000);
                }

                document.addEventListener('livewire:initialized', () => {
                    @this.on('activation-success', (event) => {
                        playSuccessSound();
                    });
                    @this.on('activation-failed', (event) => {
                        playErrorSound();
                    });
                });
            </script>

                <div class="mt-6 grid grid-cols-1 gap-3">
                    <a href="#" class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                        <span class="sr-only">Contact Sales</span>
                        <svg class="w-5 h-5 text-green-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        Hubungi Sales (WA)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
