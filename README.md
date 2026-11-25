# Gawean — Platform Jasa Freelance Mahasiswa Berbasis Web

Proyek mata kuliah Perancangan Sistem, Prodi Teknik Informatika, Universitas Maritim Raja Ali Haji (2025/2026).
Dibangun dengan **Laravel 13**, **SQLite**, dan Bootstrap 5.

## Alur transaksi

1. Client memesan jasa (catatan opsional; tidak bisa memesan jasa sendiri).
2. Client memilih metode bayar (BCA, BRI, QRIS, e-wallet) dan mengunggah bukti transfer. Tanpa payment gateway.
3. Admin memeriksa bukti. Valid -> dana berstatus **held** (ditahan). Ditolak -> client mengunggah ulang.
4. Freelancer **menerima** atau **menolak** pesanan. Ditolak -> dana **refunded**.
5. Pesanan diterima dikerjakan, freelancer klik **Selesai** -> dana **dicairkan**, pesanan masuk hitungan leaderboard.
6. Client memberi **rating bintang (1-5)** dan ulasan di halaman *Pesanan Saya*.

Status pesanan: `menunggu -> diterima | ditolak -> selesai` (tanpa status revisi).

## Fitur yang sudah ada

| Modul | Fitur |
|---|---|
| Autentikasi & profil | Register/login (peran freelancer, client, atau keduanya, minimal satu); edit profil, foto, bio, jurusan + kampus; keahlian freelancer maks. 8 item; profil publik freelancer (bio, keahlian, jasa, rating, ulasan) dan client (info dasar) |
| Admin | Guard & tabel terpisah (`admins`), login lewat `/admin` dibatasi 5 percobaan/menit, akun dibuat lewat `php artisan admin:create` (tidak ada pendaftaran admin lewat web) |
| Listing jasa | Buat/edit/hapus jasa (judul, harga, kategori, deskripsi, gambar); kategori; pencarian; filter **kategori dan harga maksimal**; rating hanya ditampilkan |
| Transaksi & order | Pemesanan, pembayaran manual + bukti, verifikasi admin, terima/tolak freelancer, **Pesanan Saya** dan **Pesanan Masuk** |
| Komunikasi | Chat client-freelancer (maks. 30 pesan/menit) dengan pembaruan **realtime lewat Firebase Firestore** sebagai sinyal; polling lewat Laravel tetap jadi cadangan (3 detik, atau 15 detik saat Firebase aktif); client boleh chat ke freelancer, freelancer hanya ke client yang membeli jasanya; badge jumlah belum dibaca di navbar ikut diperbarui lewat sinyal Firebase (polling cadangan 20 detik lewat `/badge-counts`); chat tidak membuat notifikasi |
| Notifikasi | Order baru; pembayaran terverifikasi; pesanan siap diproses; bukti pembayaran ditolak; pesanan diterima / ditolak / selesai |
| Rating | Rating bintang + ulasan setelah pesanan selesai (satu ulasan per pesanan) |
| Panel admin | Dashboard (jumlah pengguna, freelancer, jasa, pesanan, pembayaran menunggu verifikasi, 5 pesanan terbaru); antrean verifikasi pembayaran; CRUD kategori; moderasi (hapus pengguna, lihat/hapus jasa, pantau pesanan) |
| Leaderboard | 10 freelancer dengan pesanan selesai terbanyak, rating rata-rata sebagai pembeda bila jumlah sama |

### Tampilan, pendaftaran, dan pengaturan akun (redesain)
- Tampilan memakai desain baru (hasil Stitch + referensi marketplace freelance) dengan palet *Fresh Greens*. Tanpa Bootstrap; CSS dikompilasi ke `public/css/gawean.css` dan JS ringan ada di `public/js/gawean.js`.
- Header satu baris (logo, pencarian, chat, notifikasi, pesanan, avatar) + bilah kategori dari tabel `categories`. Tidak ada baris tautan teks terpisah di atas.
- Setelah **daftar**, pengguna memilih peran di layar `/mulai` (client, freelancer, atau keduanya). Pengguna lama tidak terpengaruh. Layar ini hanya **menambah** peran, tidak pernah mencopot.
- **Jadi freelancer** (`/jadi-freelancer`): wizard 3 langkah (foto & nama, tentang kamu, keahlian), lalu diarahkan menambah jasa pertama.
- **Pengaturan akun** (`/pengaturan`): ringkasan akun, peran, dan ganti password.
- Beranda menampilkan jasa terbaru dengan sidebar kategori dan jumlah jasa. Pencarian mendukung urutan harga (`?sort=termurah|termahal`).

## Pengembangan lanjutan (belum diimplementasikan)

Fitur berikut **tidak ada** di alur saat ini dan tidak dijanjikan sebagai bagian rilis ini:

- Portofolio hasil kerja freelancer
- Modul Job Posting (posting kebutuhan, apply, pilih freelancer)
- Status order Revisi dan fitur request revisi
- Upload file hasil kerja (deliverable)
- Halaman riwayat transaksi khusus
- Filter pencarian berdasarkan rating
- Notifikasi untuk pesan masuk (saat ini hanya badge jumlah belum dibaca)
- Badge / level freelancer
- Dashboard freelancer (pendapatan, performa jasa) dan dashboard client
- Penanganan laporan user bermasalah
- Wishlist dan rekomendasi jasa
- WebSocket (Laravel Echo + Pusher) sebagai pengganti polling
- Login OAuth 2.0 dengan akun Google mahasiswa

## Menjalankan proyek

Syarat: PHP 8.4+ (sesuai `composer.lock`), Composer, dan Node.js (opsional).

```bash
composer install
copy .env.example .env          # Windows. Di Linux/macOS: cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan db:seed --class=CategorySeeder
php artisan admin:create        # buat akun admin, lalu buka /admin
php artisan serve
```

Data contoh (opsional): `php artisan db:seed --class=FreelancerPerKategoriSeeder`
(membuat freelancer, jasa, pesanan selesai, dan ulasan contoh; password semua akun contoh: `12345678`).
Daftar email akun contoh ditampilkan sebagai tabel di terminal setelah seeder selesai.

## Konfigurasi Firebase (chat realtime)

Chat realtime memakai **Firebase Firestore**. Data pesan tetap disimpan di database Laravel; Firestore hanya menyimpan
sinyal berupa id pesan terakhir (koleksi `chatSignals` dan `userSignals`). Tanpa konfigurasi ini aplikasi tetap berjalan
memakai polling.

1. Buat proyek di [Firebase Console](https://console.firebase.google.com), tambahkan aplikasi Web, lalu salin nilai konfigurasinya.
2. Buat database di menu **Firestore Database** (mode production).
3. Buka tab **Rules**, tempel isi `firebase/firestore.rules`, lalu **Publish**.
4. Isi variabel berikut di file `.env` (nilainya ada di konfigurasi aplikasi Web Firebase):

```env
FIREBASE_API_KEY=
FIREBASE_AUTH_DOMAIN=
FIREBASE_PROJECT_ID=
FIREBASE_STORAGE_BUCKET=
FIREBASE_MESSAGING_SENDER_ID=
FIREBASE_APP_ID=
```

5. Jalankan `php artisan config:clear`.

Keterbatasan: aplikasi belum memakai Firebase Authentication, sehingga Rules hanya membatasi bentuk data, bukan siapa yang
boleh membaca. Id percakapan dan waktu pesan dapat dibaca pihak yang mengetahui konfigurasi Firebase; isi pesan tidak.

## Mengubah tampilan

Kelas Tailwind yang dipakai di `resources/views` dikompilasi menjadi satu file statis, jadi **menjalankan aplikasi tetap tidak butuh Node**. Node hanya diperlukan kalau kamu mengubah kelas atau token desain:

```bash
npm run css          # kompilasi sekali (minify)
npm run css:watch    # kompilasi otomatis saat file view berubah
```

Token warna dan font ada di `tailwind.config.js` (palet `g100`..`g900`, `ink`, `mute`, `line`, `mist`), komponen bersama (tombol, field, kartu, badge) ada di `resources/css/gawean.css`. Perintah di atas memakai Tailwind v3 lewat `npx`, terpisah dari konfigurasi Vite bawaan.

## Pengujian

```bash
php artisan test
```

`tests/Feature/GaweanFlowTest.php` menguji aturan di proposal: alur status pesanan, dana held/refunded/dicairkan, ulasan,
aturan chat, batas 30 pesan/menit, batas 5 percobaan login admin, maks. 8 keahlian, leaderboard, dan CRUD kategori.

## Catatan teknis

- Foto dan bukti pembayaran disimpan di `storage/app/public` (perlu `php artisan storage:link`).
- URL gambar memakai `asset('storage/...')`, bukan `Storage::url()`, supaya tidak bergantung pada `APP_URL`.
- Kolom `users.is_admin` adalah sisa lama dan tidak dipakai; admin sekarang di tabel `admins`.
