# AGENTS.md – Andixi Laptop

Website e-commerce dan company profile toko laptop **Andixi Laptop**. File ini adalah instruksi tetap untuk agent. Ikuti isinya sebelum mengerjakan tugas apa pun.

## Sumber kebenaran

- Kebutuhan produk ada di @prd.md. Baca bagian yang relevan sebelum membuat atau mengubah fitur, dan pakai ID fitur di sana (mis. SH-05, PY-04, UN-05) saat menamai tugas, test, dan commit.
- Jika PRD dan kode bertentangan, jangan menebak: tunjukkan perbedaannya dan tanya.
- Jika PRD tidak menjawab suatu hal (mis. aturan harga, definisi grade), jangan mengarang aturan bisnis. Catat sebagai pertanyaan terbuka dan tanya.

## Tech stack

- Backend: **Laravel** (PHP, versi stabil terbaru), MySQL 8
- Storefront: **React + Inertia.js dengan SSR**, Tailwind CSS, TypeScript
- Panel admin: **Filament**
- Antrean dan scheduler: Laravel Queue dan Scheduler (driver database dulu, Redis nanti)
- Pembayaran: **Midtrans (Snap)**, alternatif Xendit, di balik antarmuka `PaymentGateway`
- Ongkir dan pelacakan resi: **RajaOngkir (Komerce) API v1**, di balik antarmuka `ShippingService` dan `TrackingService`
- Media: Spatie Media Library, penyimpanan S3-compatible
- Pengujian: Pest. Format PHP: Laravel Pint. Lint dan format frontend: ESLint dan Prettier
- Jangan menambah dependensi besar atau framework baru tanpa bertanya.

## Perintah umum

Sesuaikan jika `composer.json` atau `package.json` menyatakan lain.

```bash
composer install && npm install        # pasang dependensi
cp .env.example .env && php artisan key:generate
php artisan migrate --seed             # database lokal
composer dev                           # server dev (jika skrip tersedia), atau php artisan serve + npm run dev
npm run build                          # build frontend (termasuk bundle SSR bila dikonfigurasi)
php artisan inertia:start-ssr          # jalankan server SSR
php artisan test                       # atau ./vendor/bin/pest
./vendor/bin/pint                      # format PHP
npm run lint && npm run types          # lint dan cek tipe frontend (sesuai skrip yang ada)
```

Sebelum menyatakan tugas selesai: jalankan test yang relevan, Pint, dan lint/tipe frontend, lalu laporkan hasilnya apa adanya.

## Struktur dan konvensi

- Ikuti struktur bawaan Laravel. Logika bisnis ditaruh di kelas **Service/Action** (mis. `app/Services`, `app/Actions`), bukan di controller, model, atau komponen React.
- Controller tipis: validasi lewat **Form Request**, panggil service, kembalikan respons Inertia.
- Gunakan **Eloquent API Resource** atau DTO untuk data yang dikirim ke frontend. Jangan mengirim seluruh model, terutama field internal (harga modal, catatan admin, data pembeli lain).
- Hindari N+1: gunakan eager loading dan pertimbangkan indeks untuk kolom filter dan pencarian.
- Migrasi harus bisa dibalik (`down`) dan tidak merusak data. Jangan mengubah migrasi yang sudah dijalankan di lingkungan bersama; buat migrasi baru.
- Frontend: komponen fungsional, TypeScript strict, tanpa `any` kecuali terpaksa dan diberi komentar. Halaman Inertia di `resources/js/Pages`, komponen bersama di `resources/js/Components`.
- Panel admin dibuat dengan Filament (Resource, Page, Widget). Jangan membangun admin dengan React kecuali PRD menyebutkan.
- Bahasa: teks antarmuka dan pesan untuk pengguna dalam **Bahasa Indonesia**. Nama kelas, variabel, kolom database, komentar kode, dan pesan commit dalam **Bahasa Inggris**.
- Uang disimpan sebagai **integer rupiah** (bukan float). Berat dalam gram.

## Aturan domain yang tidak boleh dilanggar

**Stok dan pesanan**
- Pengurangan stok, reservasi unit, dan pembuatan pesanan harus dalam **transaksi database** dengan penguncian baris (`lockForUpdate`) agar tidak ada stok minus atau satu unit terjual dua kali.
- Pesanan yang kedaluwarsa atau dibatalkan mengembalikan stok dan melepas reservasi unit.
- Harga, nama produk, tarif ongkir, dan nomor seri disalin ke `order_items`/pesanan saat transaksi (snapshot). Jangan bergantung pada data produk yang bisa berubah.
- Produk bermode **Per unit** (laptop bekas) tidak punya stok jumlah; tiap unit punya catatan sendiri dan tidak bisa berstatus Tersedia sebelum QC lulus.

**Pembayaran (Midtrans/Xendit)**
- Total pesanan **selalu dihitung di server**. Nilai dari browser tidak dipercaya.
- Webhook wajib: verifikasi signature, idempoten, cek ulang status ke API gateway, respons 200 cepat, proses via queue, simpan payload mentah. Nominal webhook harus cocok dengan total pesanan.
- Redirect kembali dari gateway hanya menampilkan status; **status pesanan hanya berubah lewat webhook atau rekonsiliasi terjadwal**.
- **Server Key tidak boleh sampai ke frontend.** Hanya Client Key yang boleh dikirim ke browser. Data kartu tidak boleh melewati server.

**Ongkir dan resi (RajaOngkir/Komerce)**
- Gunakan API v1 Komerce. Jangan memakai API lama RajaOngkir.
- Jangan mengarang nama endpoint, parameter, atau field respons. Periksa dokumentasi resmi atau lakukan panggilan sandbox, dan jika tidak bisa memverifikasi, katakan terus terang.
- Hormati kuota: cache hasil pencarian tujuan dan tarif, beri backoff saat kena batas, dan buat checkout tetap berjalan (dengan pesan ramah) bila API gagal.
- Server menghitung ulang tarif saat pesanan dibuat. Tarif dari browser tidak dipercaya.

**Nomor seri dan garansi**
- Pesanan tidak boleh berstatus Dikirim sebelum semua nomor seri terisi dan unik.
- Halaman publik Cek Garansi hanya menampilkan informasi minimal (tanpa data pribadi), dengan rate limiting dan CAPTCHA.

**SEO**
- Semua halaman publik harus dirender di server (SSR) dengan judul, meta, canonical, dan JSON-LD di HTML awal. Gunakan komponen `Head` Inertia.
- JSON-LD (Product, Offer, Organization, LocalBusiness, Article, BreadcrumbList) dibuat dari data yang sama dengan yang tampil di halaman. Jangan membuat rating atau ulasan palsu.
- Produk habis atau terjual tidak menjadi 404: tampilkan statusnya dan tautan ke pengganti. Produk dihentikan dialihkan 301.
- Jaga Core Web Vitals: gambar responsif (WebP/AVIF), lazy loading kecuali gambar utama, dan hindari bundle JavaScript besar di halaman publik.

## Keamanan

- Jangan pernah menaruh rahasia (API key, Server Key, token) di kode, log, atau frontend. Semua lewat `.env`; perbarui `.env.example` hanya dengan nama variabel dan nilai contoh kosong.
- Jangan membaca, mencetak, atau meng-commit isi `.env`.
- Validasi semua input di server. Gunakan Eloquent atau query builder dengan binding; jangan menyusun SQL dari input pengguna.
- Terapkan otorisasi (Policy/Gate) pada setiap akses data pesanan, alamat, garansi, dan klaim milik pengguna.
- Rate limiting untuk login, formulir publik, Cek Garansi, dan pencarian.
- Data pribadi (alamat, telepon, nomor seri) tidak dicatat ke log dan tidak dikirim ke layanan pihak ketiga tanpa kebutuhan jelas.

## Testing dan kualitas

- Setiap perubahan perilaku bisnis disertai test (Pest). Wajib ada test untuk: reservasi dan pengurangan stok, pembuatan pesanan, penanganan webhook (sukses, ganda, signature salah, nominal tidak cocok, terlambat), pembatalan otomatis, dan aturan nomor seri/garansi.
- Jangan memanggil API pembayaran atau ongkir sungguhan di test. Gunakan fake/mock (`Http::fake`) dan fixture respons.
- Perbaiki penyebab kegagalan test, bukan menghapus atau melemahkan test.
- Jangan membuat perubahan besar yang tidak diminta (refactor menyeluruh, mengganti nama massal, mengubah format file).

## Cara kerja agent

1. **Rencanakan dulu** untuk tugas yang menyentuh lebih dari satu modul: tulis rencana singkat (file yang akan diubah, risiko), tunggu persetujuan bila perubahan besar atau menyangkut uang, stok, atau data pengguna.
2. **Kerjakan dalam langkah kecil** dan mudah ditinjau. Satu tugas, satu perubahan yang fokus.
3. **Tanya bila ambigu** soal aturan bisnis. Jangan mengisi celah dengan asumsi diam-diam; sebutkan asumsi yang dipakai.
4. **Baca kode yang ada** sebelum menulis yang baru, dan ikuti pola yang sudah dipakai.
5. **Perintah berisiko perlu konfirmasi**: `migrate:fresh`, `db:wipe`, menghapus data, `git reset --hard`, `git push --force`, atau perintah apa pun yang bisa menghapus data. Jangan dijalankan terhadap database selain lokal.
6. **Jangan mengubah** file `.env`, `composer.lock`/`package-lock.json` tanpa alasan, atau konfigurasi infrastruktur dan CI di luar tugas.
7. **Laporkan jujur**: apa yang diubah, apa yang diuji, apa yang belum bisa diverifikasi (mis. perilaku API pihak ketiga), dan pertanyaan yang tersisa.

## Git

- Cabang fitur dari `main`: `feat/<id-fitur>-<deskripsi-singkat>`, `fix/...`, `chore/...`.
- Pesan commit gaya Conventional Commits dalam Bahasa Inggris, menyebut ID PRD bila ada, mis. `feat(payment): verify midtrans webhook signature (PY-04)`.
- Jangan commit langsung ke `main`, dan jangan commit file rahasia atau hasil build.

## Definition of Done

- Sesuai kriteria di @prd.md untuk fitur terkait dan aturan domain di atas.
- Test relevan lulus; Pint dan lint/tipe frontend bersih.
- Tidak ada rahasia, `dd()`, `console.log`, atau kode debug yang tertinggal.
- Halaman publik yang baru atau diubah memiliki meta SEO dan data terstruktur yang sesuai, dan lolos pemeriksaan Core Web Vitals dasar.
- Perubahan skema database disertai migrasi yang bisa dibalik dan pembaruan seeder/factory bila perlu.
