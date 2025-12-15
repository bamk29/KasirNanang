# NanangStore POS System

![Dashboard Preview](docs/images/img(1).png)

Aplikasi Point of Sale (POS) modern yang dirancang untuk efisiensi tinggi, mendukung berbagai perangkat (PC, Tablet, HP), dan dioptimalkan untuk penggunaan cepat dengan keyboard maupun layar sentuh.

## ⚡ Teknologi Stack

Dibangun dengan kombinasi teknologi modern untuk performa maksimal:
*   **Laravel**: Framework PHP robust untuk backend yang aman dan scalable.
*   **Livewire**: Full-stack framework untuk antarmuka dinamis tanpa kompleksitas SPA.
*   **Alpine.js**: Framework JavaScript ringan untuk interaktivitas UI yang reaktif.
*   **Tailwind CSS**: Utility-first CSS framework untuk desain custom yang cepat.

## 🚀 Fitur Utama

### 1. Dashboard & Analisis
*   **Ringkasan Penjualan**: Pantau omzet harian Toko Nanang dan Bakso secara real-time.
*   **Quick Actions**: Akses cepat ke menu penting (Kasir, Laporan, Stok, dll).
*   **Grafik & Statistik**: Visualisasi data penjualan untuk pengambilan keputusan.

### 2. Point of Sale (Kasir)
![Tampilan Kasir](docs/images/img(2).png)
![Tampilan Kasir](docs/images/img(11).png)
*   **Multi-Device Support**: Tampilan responsif yang menyesuaikan otomatis dengan layar PC, Tablet, atau HP.
*   **Mode Scanner (F3)**: Dukungan penuh untuk barcode scanner. Tekan `F3` untuk toggle mode scanner.
*   **Pencarian Cepat**: Cari produk berdasarkan nama atau kode dengan cepat.
*   **Kategori Pintar**:
    *   **Pinned Categories**: Akses instan ke kategori utama ("Giling Bakso", "Toko Nanang").
    *   **Sering Dibeli**: Rekomendasi otomatis berdasarkan riwayat pelanggan.
*   **Keranjang Belanja**: Kelola item, ubah kuantitas, dan hapus item dengan mudah.
*   **Komposisi Produk / Bundling**: Dukungan untuk produk paket yang otomatis mengurangi stok komponen penyusunnya.
*   **Diskon & Pajak**: Dukungan untuk diskon manual dan perhitungan pajak otomatis.
*   **Hold/Pending Transaksi**: Simpan transaksi sementara dan lanjutkan nanti.
![Tampilan Kasir](docs/images/img(7).png)
*   **Cetak Struk & Share WA**: Cetak struk belanja langsung ke printer thermal atau kirim digital receipt via WhatsApp ke pelanggan.

### 3. Laporan Lengkap
![Laporan](docs/images/img(8).png)
*   **Laporan Transaksi**: Detail setiap transaksi dengan filter tanggal dan status.
*   **Laporan Harian**: Rekapitulasi penjualan harian per produk.
*   **Laporan Stok & Pergerakan**: Pantau stok masuk, keluar, dan riwayat pergerakan stok (Stock Movement) secara detail.
*   **Laporan Keuangan**: Laporan laba rugi sederhana.
*   **Manajemen Kasir Terpadu**: Pantau arus kas (Cash Drawer) harian untuk semua unit usaha dalam satu tampilan terpusat.

### 4. Manajemen Data
*   **Produk**: Tambah, edit, hapus produk, atur harga (ecer/grosir), dan stok.
*   **Komposisi**: Atur bahan baku atau komponen untuk produk bundling/resep.
*   **Pelanggan**: Database pelanggan dengan riwayat hutang dan pembelian.
![Pelanggan](docs/images/img(12).png)
*   **Stok Opname**: Fitur untuk penyesuaian stok fisik dan sistem.

---

## 🔧 Setup Server STB (HG680P)
Panduan lengkap mengubah STB Android menjadi Web Server & Printer Server:
👉 **[Buka Panduan Setup STB](docs/Task/TaskSTBSetub.md)**

---

## 🖥️ Kompatibilitas Perangkat

![Mobile & Tablet View](docs/images/img(6).png)
![Mobile & Tablet View](docs/images/img(5).png)
![Mobile & Tablet View](docs/images/img(8).png)
![Mobile & Tablet View](docs/images/img(9).png)s
![Mobile & Tablet View](docs/images/img(3).png)

Aplikasi ini dibangun dengan teknologi **Responsive Web Design**, sehingga dapat berjalan optimal di:

*   **PC / Laptop / Monitor Besar**:
    *   Tampilan penuh dengan grid produk yang luas.
    *   Dioptimalkan untuk penggunaan Mouse & Keyboard.
    *   Cocok untuk kasir utama.
*   **Tablet (iPad / Android Tab)**:
    *   Tampilan touch-friendly dengan tombol yang mudah ditekan.
    *   Layout adaptif (Landscape/Portrait).
*   **HP / Smartphone**:
    *   Tampilan mobile-first yang ringkas.
    *   Navigasi bawah (Bottom Navigation) untuk kemudahan akses satu tangan.
    *   Menu sidebar tersembunyi untuk memaksimalkan ruang layar.

---

## ⌨️ Shortcut Keyboard (Tanpa Mouse)

Untuk mempercepat operasional kasir, gunakan tombol pintas berikut:

| Tombol | Fungsi | Keterangan |
| :--- | :--- | :--- |
| **F1** | **Uang Pas** | Mengisi nominal bayar dengan "Uang Pas" secara otomatis (hanya di menu pembayaran). |
| **F2** | **Bayar** | Membuka menu pembayaran / checkout. |
| **F3** | **Mode Scanner** | Mengaktifkan/menonaktifkan input khusus scanner barcode. Saat aktif, input manual dimatikan untuk mencegah error. |
| **F4** | **Pending Transaksi** | Menyimpan transaksi sementara (Hold) untuk dilanjutkan nanti. |
| **F7** | **Diskon** | Membuka menu input diskon atau potongan harga. |
| **F8** | **Ubah Kuantitas** | Mengubah jumlah barang item yang dipilih di keranjang. |
| **F9** | **Pilih Pelanggan** | Membuka modal pencarian dan pemilihan pelanggan. |
| **+ / -** | **Cepat Ubah Qty** | Menambah (+) atau mengurangi (-) kuantitas barang yang *terakhir dimasukkan* ke keranjang. |
| **Delete** | **Hapus Pencarian** | Menghapus isi pencarian & langsung fokus kembali ke kolom cari (saat tidak mengetik). |
| **/** | **Fokus Cari** | Fokus ke kolom pencarian produk (alternatif Spasi 2x). |
| **Spasi (2x)** | **Reset Pencarian** | Tekan Spasi 2 kali dengan cepat untuk menghapus pencarian dan fokus kembali ke input cari. |
| **Enter** | **Cari / Tambah** | Tekan Enter di kolom pencarian untuk mencari produk atau menambah produk terpilih ke keranjang. |
| **Panah** | **Navigasi Produk** | Gunakan panah Atas/Bawah/Kiri/Kanan untuk memilih produk di hasil pencarian. |
| **Esc** | **Batal / Tutup** | Menutup modal atau membatalkan pencarian. |

---

## 📖 Panduan Penggunaan Singkat

### Memulai Transaksi (Kasir)
1.  Buka menu **Kasir Bersama** atau klik ikon POS di navigasi bawah.
2.  **Scan Barcode**: Pastikan mode scanner aktif (tekan F3), lalu scan barang.
3.  **Cari Manual**: Ketik nama barang di kolom pencarian, pilih barang, atur jumlah, klik **Simpan**.
4.  **Checkout**: Klik tombol **Bayar** (atau ikon keranjang di HP), pilih metode pembayaran, masukkan nominal, dan proses transaksi.

### Mengelola Stok
1.  Masuk ke menu **Stok Opname** atau **Produk**.
2.  Lakukan penyesuaian stok jika ada selisih.
3.  Gunakan **Goods Receipt** untuk mencatat barang masuk dari supplier.

### Laporan
1.  Akses menu **Laporan & Analisis** di Dashboard.
2.  Pilih jenis laporan (Transaksi, Harian, dll).
3.  Gunakan filter tanggal untuk melihat data periode tertentu.

---

## 🛠️ Instalasi & Teknis

**Persyaratan Sistem:**
*   PHP 8.3+
*   Composer
*   Node.js & NPM
*   Database MySQL/MariaDB

**Cara Install:**
1.  Clone repository.
2.  Jalankan `composer install`.
3.  Jalankan `npm install && npm run build`.
4.  Copy `.env.example` ke `.env` dan atur database.
5.  Jalankan `php artisan key:generate`.
6.  pindahaka database/finish ke migrations
7.  Jalankan `php artisan migrate --seed`.
8.  Akses aplikasi di browser.

---

*Dibuat dengan ❤️ untuk NanangStore.*
