<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Limit Tercapai</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-lg text-center max-w-md">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 mb-4">
            <svg class="h-10 w-10 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Limit Tercapai</h2>
        <p class="text-gray-600 mb-6">Maaf, Anda telah mencapai batas penggunaan harian untuk fitur <b>{{ $feature ?? 'ini' }}</b> di versi Gratis.</p>
        
        <div class="bg-yellow-50 p-4 rounded-md mb-6 text-left text-sm text-yellow-800">
            <p><strong>Kenapa Upgrade?</strong></p>
            <ul class="list-disc pl-5 mt-1 space-y-1">
                <li>Cetak struk tanpa batas.</li>
                <li>Manajemen hutang pelanggan.</li>
                <li>Laporan keuangan lengkap.</li>
            </ul>
        </div>
        
        <button onclick="window.close()" class="w-full bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded hover:bg-gray-300 transition duration-200 mb-2">
            Tutup Halaman
        </button>
    </div>
</body>
</html>
