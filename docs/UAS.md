# Panduan Fitur UAS Poliklinik

## Menjalankan aplikasi

1. Gunakan PHP 8.3+ dengan ekstensi `gd`, `zip`, `mbstring`, `xml`, dan driver database yang aktif.
2. Jalankan `composer install` dan `npm install`.
3. Sesuaikan `.env` dengan database lokal, kemudian jalankan `php artisan migrate`.
4. Jalankan `npm run build`, lalu buka aplikasi melalui konfigurasi Laragon atau `php artisan serve`.
5. Setelah mengaktifkan ekstensi PHP, mulai ulang layanan PHP/server pengembangan yang sudah berjalan.

Laravel Excel dan DOMPDF dipasang melalui Composer. Dependensi dan versi terkuncinya tersimpan di `composer.json` dan `composer.lock`.

## Dashboard setelah login

- **Admin:** jumlah pasien dan dokter, kunjungan serta antrean menunggu hari ini, lima pendaftaran terbaru, obat dengan stok 10 atau kurang, dan pintasan pengelolaan data.
- **Dokter:** kunjungan, status pemeriksaan hari ini, antrean milik dokter yang login, jadwal praktik pribadi, dan pintasan pemeriksaan serta riwayat.
- **Pasien:** jumlah pendaftaran, status pemeriksaan, kunjungan mendatang terdekat, nomor rekam medis, dan lima pendaftaran terbaru miliknya sendiri.
- Perhitungan hari ini dan tanggal dashboard mengikuti **Asia/Jakarta (WIB)**. Jadwal dan tanggal kunjungan tetap memakai data yang sudah disimpan.
- Kunjungan terdekat memilih pendaftaran yang belum diperiksa mulai hari ini, diurutkan berdasarkan tanggal dan jam praktik.
- Controller: `App\Http\Controllers\DashboardController`. Pengujian: `DashboardTest`.

## Riwayat pendaftaran pasien

- Login sebagai pasien, pilih **Pendaftaran Periksa**, kemudian pilih poli, jadwal, tanggal kunjungan, dan isi keluhan.
- Tanggal harus hari ini atau setelahnya serta sesuai hari praktik dokter.
- Buka **Riwayat Pendaftaran Poli**. Data ditampilkan terbaru dahulu, 15 pendaftaran per halaman.
- Status **Belum Diperiksa** berubah menjadi **Sudah Diperiksa** ketika dokter menyimpan pemeriksaan.
- Tombol **Detail** membuka catatan dokter, obat, jumlah, harga saat pemeriksaan, dan total biaya.
- Akses daftar dan detail dibatasi ke pasien yang sedang login.
- Data lama tanpa tanggal menampilkan **Tanggal belum tercatat**. Tanggal kunjungan berbeda dari tanggal pemeriksaan aktual.

Route: `pasien.riwayat.index` dan `pasien.riwayat.show`.
Controller: `App\Http\Controllers\Pasien\RiwayatPendaftaranController`.

### Perlindungan riwayat dan antrean harian

- Poli yang masih digunakan dokter tidak dapat dihapus. Dokter yang masih memiliki jadwal tidak dapat dihapus.
- Pasien yang sudah memiliki pendaftaran dan jadwal yang sudah dipakai pendaftaran tidak dapat dihapus, termasuk ketika pasien belum diperiksa.
- Relasi database menggunakan `RESTRICT`, sehingga penghapusan langsung tidak menghapus pendaftaran, pemeriksaan, atau resep secara berantai.
- Data master yang belum memiliki relasi tersebut tetap boleh dihapus. Aplikasi menampilkan alasan ketika penghapusan ditolak.
- Nomor antrean dihitung per kombinasi **jadwal dokter dan tanggal kunjungan**, dari nomor terbesar ditambah satu. Tanggal atau jadwal lain dimulai dari 1.
- Pengalokasian nomor berjalan dalam transaksi dengan penguncian baris jadwal agar dua pendaftaran tidak membaca nomor terakhir yang sama. Ada percobaan ulang terbatas jika terjadi deadlock.
- Data lama tanpa tanggal tidak ikut dalam antrean tanggal tertentu. Nomor antrean lama tidak diubah atau diurutkan ulang.
- Daftar pasien di sisi dokter menampilkan tanggal dan jam praktik, serta diurutkan berdasarkan tanggal, jadwal, lalu nomor antrean.

## Stok dan resep

- Admin mengisi stok melalui **Manajemen Obat**. Stok awal data obat lama adalah 0; isi sesuai persediaan nyata sebelum digunakan.
- Dokter membuka **Periksa Pasien**, memilih obat dan memasukkan jumlahnya. Pemeriksaan boleh tanpa obat.
- Total = jasa pemeriksaan Rp150.000 + jumlah × harga setiap obat. Server menghitung ulang total.
- Penyimpanan memakai transaksi dan penguncian pendaftaran serta obat. Stok tidak cukup membatalkan seluruh penyimpanan.
- Pendaftaran yang sudah diperiksa tidak boleh disimpan lagi, sehingga pengiriman ulang tidak mengurangi stok dua kali.
- Harga satuan disimpan pada detail resep; perubahan harga master tidak mengubah rincian biaya pemeriksaan baru yang sudah tersimpan.
- Resep lama memiliki jumlah default 1 dan harga satuan yang belum tercatat. Total biaya historis tetap dipertahankan.
- Obat yang sudah digunakan dalam resep tidak dapat dihapus melalui halaman admin.

Controller: `App\Http\Controllers\Dokter\PeriksaPasienController`.

## Export Excel dan PDF

- Login sebagai admin, buka **Manajemen Dokter**, **Manajemen Pasien**, atau **Manajemen Obat**.
- Tombol **Export Excel** mengunduh `.xlsx` melalui Laravel Excel.
- Tombol **Export PDF** mengunduh PDF melalui DOMPDF.
- Export obat memuat nama, kemasan, stok, dan harga. Export pengguna tidak menyertakan password atau token.
- Nomor identitas dan telepon dipertahankan sebagai teks; input menyerupai formula juga ditulis sebagai teks.
- Dataset kosong tetap dapat diexport. Dokter dan pasien tidak dapat mengakses route export admin.

Controller: `App\Http\Controllers\Admin\ExportController`.
Sumber kolom dan data: `App\Reports\MasterDataReport`.
Excel: `App\Exports\MasterDataExport`.
PDF: `resources/views/admin/exports/pdf.blade.php`.

## Ganti password semua role

- Buka **Profil & Ganti Password** dari sidebar admin, dokter, atau pasien.
- Isi password lama, password baru minimal 8 karakter, dan konfirmasinya.
- Password lama diverifikasi terhadap akun yang login. Password baru harus berbeda dan konfirmasinya cocok.
- Kesalahan ditampilkan di bawah kolom terkait. Pesan sukses tampil setelah perubahan tersimpan.
- Password disimpan sebagai hash melalui cast Model User. Token remember-me diganti dan ID sesi diperbarui.
- Password tidak ditampilkan kembali sebagai input lama setelah validasi gagal.

Controller: `App\Http\Controllers\ProfileController`.

## Relasi utama

```mermaid
erDiagram
    POLI ||--o{ USERS : "id_poli (dokter)"
    USERS ||--o{ JADWAL_PERIKSA : "id_dokter"
    USERS ||--o{ DAFTAR_POLI : "id_pasien"
    JADWAL_PERIKSA ||--o{ DAFTAR_POLI : "id_jadwal"
    DAFTAR_POLI ||--o{ PERIKSA : "id_daftar_poli"
    PERIKSA ||--o{ DETAIL_PERIKSA : "id_periksa"
    OBAT ||--o{ DETAIL_PERIKSA : "id_obat"
```

Model masih memakai relasi banyak pemeriksaan untuk kompatibilitas data lama. Aplikasi menolak pembuatan pemeriksaan kedua pada satu pendaftaran dan riwayat membaca pemeriksaan terakhir bila data lama memiliki lebih dari satu.

## Urutan demo

1. Admin: tambah stok obat, lalu unduh data dokter, pasien, dan obat dalam kedua format.
2. Pasien: daftar poli dengan tanggal sesuai hari praktik dan buka riwayat berstatus belum diperiksa.
3. Dokter: periksa pendaftaran, pilih jumlah obat, lalu simpan. Coba juga stok tidak cukup.
4. Admin: lihat stok yang sudah berkurang.
5. Pasien: refresh riwayat, buka Detail, lalu lihat resep dan total biaya.
6. Ketiga role: buka profil dan demonstrasikan validasi password serta perubahan password dengan akun demo.
7. Tampilkan route, controller, model, migration, dan pengujian terkait.

## Pengujian

Jalankan `php artisan test --compact`. Test memakai SQLite in-memory sesuai `phpunit.xml` dan tidak menghapus database MySQL aplikasi.

Fitur diuji pada `RiwayatPendaftaranTest`, `PatientHistoryProtectionTest`, `DailyQueueTest`, `PrescriptionStockTest`, `ExportMasterDataTest`, dan `ProfilePasswordTest`, bersama pengujian autentikasi dan CRUD yang sudah ada.
