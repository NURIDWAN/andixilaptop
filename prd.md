# PRD – Website E-commerce & Company Profile Andixi Laptop

Versi 1.0 · 29 November 2026 · Status: Draft untuk review

## 1. Ringkasan

Andixi Laptop adalah toko laptop yang membutuhkan satu website terpadu dengan dua fungsi: (1) **company profile** untuk membangun kepercayaan dan kredibilitas brand, dan (2) **e-commerce** untuk menjual laptop, aksesori, dan layanan terkait secara online.

PRD ini mendefinisikan tujuan, pengguna, fitur, kebutuhan non-fungsional, rekomendasi teknologi, dan roadmap pengembangan. Hal-hal yang belum diketahui ditulis sebagai asumsi di bagian 14 dan perlu dikonfirmasi dengan pemilik toko.

## 2. Latar Belakang & Masalah

Pembeli laptop biasanya melakukan riset panjang: membandingkan spesifikasi, mencari harga terbaik, dan ragu soal keaslian barang serta garansi. Toko laptop lokal sering kehilangan calon pembeli karena:

- Informasi produk tidak lengkap atau tersebar di marketplace dan media sosial.
- Stok dan harga tidak sinkron antara toko fisik dan kanal online.
- Tidak ada halaman resmi yang meyakinkan soal garansi, alamat toko, dan legalitas.
- Ketergantungan pada komisi marketplace.

Website sendiri memberi kontrol atas brand, data pelanggan, dan margin.

## 3. Tujuan Produk

**Tujuan bisnis**

- Membangun kanal penjualan online milik sendiri selain marketplace.
- Meningkatkan kepercayaan pembeli lewat profil toko, garansi jelas, dan ulasan.
- Mengumpulkan data pelanggan (dengan persetujuan) untuk remarketing.
- Mengurangi beban admin lewat otomasi stok, order, dan notifikasi.

**Tujuan pengguna**

- Menemukan laptop yang sesuai kebutuhan dan budget dengan cepat.
- Membandingkan spesifikasi secara jelas.
- Membeli dengan aman, ongkir transparan, dan bisa melacak pesanan.
- Mudah menghubungi toko (WhatsApp) sebelum dan sesudah membeli.

**Metrik keberhasilan (target diusulkan, disepakati bersama pemilik toko setelah ada data dasar)**

- Conversion rate kunjungan ke pesanan
- Jumlah pesanan online per bulan
- Rasio keranjang ditinggalkan (cart abandonment)
- Skor performa Core Web Vitals (LCP, CLS, INP) kategori "Good"
- Trafik organik dari mesin pencari
- Jumlah klik tombol WhatsApp

## 4. Target Pengguna & Persona

| Persona | Kebutuhan utama |
| --- | --- |
| **Mahasiswa / pelajar** | Laptop terjangkau, spesifikasi cukup untuk kuliah, cicilan, promo pelajar |
| **Profesional / pekerja kantoran** | Laptop andal dan ringan, garansi resmi, faktur untuk keperluan kantor |
| **Kreator & gamer** | GPU dan layar bagus, perbandingan performa, stok model terbaru |
| **Pembeli bisnis / instansi** | Pembelian jumlah banyak, penawaran harga, faktur pajak |
| **Admin / staf toko** | Kelola produk, stok, pesanan, dan konten dengan mudah tanpa coding |
| **Pemilik toko** | Laporan penjualan dan performa website |

## 5. Ruang Lingkup

**Termasuk (MVP)**

- Company profile: beranda, tentang kami, kontak & lokasi, kebijakan, FAQ, blog.
- Katalog produk dengan pencarian dan filter spesifikasi.
- Halaman detail produk, keranjang, checkout, pembayaran online, pelacakan pesanan.
- Akun pelanggan (opsional untuk checkout, ada guest checkout).
- Panel admin untuk produk, stok, pesanan, konten, dan promo.
- Integrasi pembayaran, ongkos kirim, dan notifikasi.

**Tidak termasuk (fase berikutnya)**

- Aplikasi mobile native.
- Marketplace multi-penjual.
- Sinkronisasi dua arah otomatis dengan marketplace (Tokopedia, Shopee).
- Sistem poin loyalitas dan program afiliasi.
- Chatbot AI untuk rekomendasi laptop.

## 6. Kebutuhan Fungsional – Company Profile

| ID | Halaman / fitur | Deskripsi |
| --- | --- | --- |
| CP-01 | Beranda | Hero banner promo, kategori unggulan, produk terlaris/terbaru, keunggulan toko (garansi, original, servis), testimoni, CTA ke katalog dan WhatsApp |
| CP-02 | Tentang Kami | Profil, visi misi, sejarah, tim, legalitas, foto toko |
| CP-03 | Kontak & Lokasi | Alamat, jam operasional, peta (embed), tombol WhatsApp, formulir kontak |
| CP-04 | Layanan | Servis, upgrade RAM/SSD, instalasi software, trade-in (jika ada) |
| CP-05 | Blog / Artikel | Tips memilih laptop, review, panduan; mendukung SEO dan kategori (spesifikasi lengkap di bagian 8, Modul Artikel) |
| CP-06 | FAQ & Garansi | Kebijakan garansi, retur, pengiriman, cara pembayaran |
| CP-07 | Halaman legal | Syarat & ketentuan, kebijakan privasi, kebijakan pengembalian |
| CP-08 | Testimoni & ulasan | Ulasan pelanggan yang dikurasi admin |
| CP-09 | Bahasa | Bahasa Indonesia sebagai utama; bahasa Inggris opsional di fase lanjut |

## 7. Kebutuhan Fungsional – E-commerce

### 7.1 Katalog & Pencarian

- EC-01: Kategori dan merek (laptop, aksesori, komponen, software).
- EC-02: Filter berdasarkan harga, merek, prosesor, RAM, penyimpanan, ukuran layar, GPU, kondisi (baru / bekas), dan ketersediaan stok.
- EC-03: Pengurutan: terbaru, termurah, termahal, terlaris.
- EC-04: Pencarian dengan saran otomatis dan toleransi salah ketik.
- EC-05: Filter yang dapat dibagikan lewat URL.

### 7.2 Halaman Produk

- EC-06: Galeri foto, tabel spesifikasi terstruktur, deskripsi, informasi garansi, status stok.
- EC-07: Varian produk (misalnya konfigurasi RAM/SSD, warna) dengan harga dan stok per varian.
- EC-08: Produk terkait dan aksesori yang cocok.
- EC-09: Ulasan pelanggan yang sudah membeli (verified purchase).
- EC-10: Tombol "Tanya via WhatsApp" dengan pesan otomatis berisi nama produk.
- EC-11: Data terstruktur schema.org (Product, Offer, Review, Breadcrumb) untuk SEO.

### 7.3 Bandingkan Produk

- EC-12: Pengguna dapat membandingkan hingga 3–4 laptop dalam satu tabel, dengan penyorotan perbedaan spesifikasi.

### 7.4 Keranjang & Checkout

- EC-13: Keranjang dengan ubah jumlah, hapus, dan penyimpanan untuk pengguna login.
- EC-14: Guest checkout dan checkout dengan akun.
- EC-15: Alamat pengiriman dengan pemilihan provinsi–kecamatan.
- EC-16: Ongkos kirim real-time dari beberapa kurir.
- EC-17: Kode voucher / diskon.
- EC-18: Opsi asuransi pengiriman (disarankan untuk elektronik).
- EC-19: Metode pembayaran: transfer bank/virtual account, e-wallet (GoPay, OVO, DANA, ShopeePay), QRIS, kartu kredit, dan cicilan (jika didukung payment gateway).
- EC-20: Ringkasan pesanan sebelum bayar; batas waktu pembayaran dengan pembatalan otomatis dan pengembalian stok.
- EC-21: Opsi ambil di toko (pickup) untuk pelanggan sekitar lokasi toko.

### 7.5 Pesanan & Akun

- EC-22: Status pesanan: menunggu pembayaran, dibayar, diproses, dikirim, selesai, dibatalkan, retur.
- EC-23: Pelacakan resi dan halaman lacak pesanan tanpa login (nomor pesanan + email/HP).
- EC-24: Invoice PDF yang dapat diunduh.
- EC-25: Riwayat pesanan, buku alamat, wishlist, profil, dan ganti kata sandi.
- EC-26: Pengajuan klaim garansi / retur dari halaman pesanan.
- EC-27: Login dengan email dan Google; verifikasi email.

### 7.6 Notifikasi

- EC-28: Email transaksional (konfirmasi pesanan, pembayaran berhasil, pengiriman).
- EC-29: Notifikasi WhatsApp untuk admin saat ada pesanan baru dan untuk pelanggan saat status berubah (opsional, via penyedia WhatsApp API resmi).

### 7.7 Integrasi Ongkos Kirim (RajaOngkir)

Ongkos kirim dihitung real-time lewat RajaOngkir, yang kini dikelola Komerce. Pakai API v1 terbaru (`rajaongkir.komerce.id/api/v1`, autentikasi dengan API key di header); API lama RajaOngkir tercatat akan dihentikan, jadi jangan dipakai. Kuota harian bergantung paket: menurut data pihak ketiga per 19 Juli 2026, paket Starter gratis dengan 100 permintaan cek ongkir per hari, sedangkan Pro dan Enterprise punya kuota jauh lebih besar dan berbayar bulanan. Karena 100 permintaan per hari cepat habis di toko yang aktif, rencanakan paket berbayar untuk produksi dan verifikasi harga terbaru di [halaman pricing RajaOngkir](https://rajaongkir.com/pricing).

| ID | Fitur | Spesifikasi |
| --- | --- | --- |
| SH-01 | Konfigurasi | API key di `.env` server (tidak pernah di frontend); kunci sandbox dan produksi terpisah; ID lokasi asal toko diatur di pengaturan admin |
| SH-02 | Alamat tujuan | Pelanggan mengetik kecamatan, kelurahan, atau kode pos dengan autocomplete dari pencarian tujuan RajaOngkir (debounce dan cache); ID tujuan disimpan di buku alamat dan pesanan |
| SH-03 | Berat | Berat per varian (gram) wajib diisi di admin; berat kirim = total berat barang + berat kemasan yang dapat diatur admin |
| SH-04 | Kurir & layanan | Admin memilih kurir aktif sesuai yang tersedia di paket (mis. JNE, J&T, POS); checkout menampilkan layanan, tarif, dan estimasi hari, diurutkan dari termurah, dengan pilihan layanan |
| SH-05 | Cache & kuota | Cache hasil pencarian tujuan (lama) dan tarif per kombinasi asal, tujuan, berat, dan kurir (beberapa jam); backoff saat kena batas permintaan; bila API gagal, tampilkan pesan dan tombol tanya via WhatsApp, checkout tidak error |
| SH-06 | Validasi server | Tarif dari browser tidak dipercaya: server menghitung ulang saat pesanan dibuat dan menyimpan snapshot (kurir, layanan, tarif, estimasi, berat) di pesanan |
| SH-07 | Asuransi & packing | Biaya asuransi dan packing tambahan (bubble wrap, kardus ganda) bisa ditambahkan sebagai baris biaya terpisah; asuransi diwajibkan untuk laptop, aturan nilainya diatur admin sesuai ketentuan kurir |
| SH-08 | Gratis ongkir & ambil di toko | Aturan subsidi ongkir (minimal belanja, wilayah) di admin; opsi ambil di toko berongkos nol |
| SH-09 | Resi & pelacakan | Admin menginput nomor resi; status pengiriman diambil lewat API pelacakan resi, di-cache, dan diperbarui terjadwal untuk pesanan yang sedang dikirim; ditampilkan di halaman pesanan pelanggan. Pembuatan resi dan pickup otomatis lewat produk Shipping Delivery bersifat opsional (cek kebutuhan paket) |
| SH-10 | Ketahanan | Timeout pendek (mis. 10 detik), retry terbatas, error dicatat ke Sentry, dan kegagalan tidak memblokir halaman |

**Catatan teknis**: bungkus pemanggilan dalam satu kelas `ShippingService` berbasis antarmuka agar penyedia bisa diganti (mis. ke Biteship) tanpa mengubah checkout. Klien HTTP tipis buatan sendiri dengan facade `Http` Laravel lebih aman daripada bergantung pada paket komunitas kecil karena API Komerce baru berubah.

### 7.8 Integrasi Pembayaran (Payment Gateway)

Rekomendasi: **Midtrans (Snap)** sebagai gateway utama, **Xendit** sebagai alternatif. Keduanya mendukung virtual account, QRIS, e-wallet, dan kartu. Perbedaan yang relevan untuk toko laptop: Midtrans mendukung GoPay dan cicilan kartu kredit, sedangkan Xendit mendukung OVO dan halaman invoice. Biaya QRIS diatur regulator sebesar 0,7% di kedua gateway; biaya virtual account, kartu, dan e-wallet berbeda per metode dan kontrak, jadi cek tarif resmi sebelum memilih. Siapkan dokumen usaha sejak awal (umumnya KTP dan NPWP, kadang NIB atau izin usaha) karena verifikasi akun produksi butuh waktu.

| ID | Fitur | Spesifikasi |
| --- | --- | --- |
| PY-01 | Abstraksi | Antarmuka `PaymentGateway` dengan implementasi Midtrans terlebih dulu; gateway lain bisa ditambah tanpa mengubah alur pesanan |
| PY-02 | Metode bayar | Virtual account bank (BCA, BNI, BRI, Mandiri, Permata, dll.), QRIS, e-wallet (GoPay, ShopeePay, DANA, OVO sesuai gateway), kartu kredit/debit dengan 3D Secure, cicilan kartu kredit, dan PayLater atau cicilan tanpa kartu bila didukung; metode aktif diatur admin |
| PY-03 | Alur | Pesanan dibuat berstatus Menunggu pembayaran dan stok ditahan, server membuat transaksi di gateway (Snap token), pelanggan membayar di popup gateway, webhook mengubah status menjadi Dibayar; halaman kembali dari gateway hanya menampilkan status dan tidak mengubahnya |
| PY-04 | Webhook | Endpoint publik dengan verifikasi signature (Midtrans: `signature_key`; Xendit: callback token), idempoten sehingga notifikasi ganda aman, status dicek ulang ke API gateway, respons 200 cepat, pemrosesan lewat queue, payload mentah dilog |
| PY-05 | Nominal | Total (barang, ongkir, asuransi, diskon) dihitung server; nominal di webhook harus cocok dengan total pesanan; nomor pesanan unik sebagai `order_id` gateway |
| PY-06 | Kedaluwarsa | Batas bayar dapat diatur per metode (mis. 24 jam untuk VA, lebih singkat untuk QRIS dan e-wallet); kedaluwarsa membatalkan pesanan otomatis dan mengembalikan stok; pelanggan bisa membayar ulang tanpa mengisi keranjang lagi |
| PY-07 | Status & rekonsiliasi | Status: pending, paid, failed, expired, refunded, partially refunded; perintah terjadwal mencocokkan pesanan yang masih menunggu dengan status di gateway untuk menutup webhook terlewat; laporan harian pesanan vs settlement di admin |
| PY-08 | Refund | Refund dari admin atau dashboard gateway tercatat di pesanan, terhubung ke alur retur dan klaim garansi |
| PY-09 | Biaya gateway & pajak | Pemilik toko memutuskan biaya ditanggung toko atau dibebankan ke pelanggan (tampil jelas di checkout); perlakuan pajak dan faktur dikonfirmasi dengan akuntan |
| PY-10 | Keamanan | Server Key hanya di server, browser hanya memegang Client Key; data kartu tidak melewati server (halaman gateway); HTTPS wajib; sandbox dan produksi terpisah; kunci dirotasi bila bocor |
| PY-11 | Pengujian | Sandbox untuk skenario sukses, gagal, kedaluwarsa, webhook ganda, webhook terlambat, nominal tidak cocok, dan refund; uji end-to-end sebelum go-live |
| PY-12 | Notifikasi | Email atau WhatsApp berisi instruksi bayar (nomor VA atau QR) dan pengingat sebelum kedaluwarsa |

### 7.9 Nomor Seri & Cek Garansi

Setiap unit laptop yang terjual dicatat nomor serinya dan dikaitkan dengan garansi. Pelanggan bisa memeriksa status garansi sendiri, dan klaim garansi memakai nomor seri yang sama. Prioritas: **P0** wajib di MVP, **P1** fase 3.

| ID | Fitur | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| SN-01 | Pencatatan nomor seri | Nomor seri diinput atau dipindai (scan barcode) oleh staf saat packing dan dikaitkan ke item pesanan; wajib untuk laptop baru maupun bekas, tidak boleh sama dengan unit lain, dan pesanan tidak bisa berstatus Dikirim sebelum semua nomor seri terisi | P0 |
| SN-02 | Data garansi | Saat pesanan dikirim atau selesai, sistem membuat catatan garansi per nomor seri: jenis (garansi resmi distributor atau garansi toko), durasi, tanggal mulai, tanggal berakhir, cakupan, dan pengecualian. Aturan tanggal mulai (tanggal faktur, kirim, atau diterima) ditentukan pemilik toko | P0 |
| SN-03 | Halaman Cek Garansi | Halaman publik dengan input nomor seri plus nomor pesanan atau empat digit terakhir telepon pembeli. Hasil menampilkan model, status (Aktif atau Kedaluwarsa), jenis garansi, dan masa berlaku, tanpa data pribadi. Dilindungi rate limiting dan CAPTCHA agar nomor seri tidak bisa ditebak massal | P0 |
| SN-04 | Garansi di akun | Menu Garansi Saya menampilkan semua unit yang pernah dibeli dengan status, masa berlaku, dan tombol Ajukan klaim | P0 |
| SN-05 | Invoice | Invoice PDF memuat nomor seri, jenis dan masa garansi, serta kode QR yang membuka halaman cek garansi unit tersebut | P0 |
| SN-06 | Klaim garansi | Form klaim memvalidasi nomor seri dan masa garansi, menerima deskripsi masalah, foto, dan video; status: Diajukan, Diterima, Diperiksa, Diperbaiki atau Diganti, Selesai, Ditolak (dengan alasan); riwayat klaim tampil per nomor seri; terhubung ke alur retur dan servis | P0 |
| SN-07 | Pencarian admin | Admin mencari berdasarkan nomor seri dan melihat riwayat lengkap unit: asal barang, pesanan, pembeli, garansi, klaim, dan servis | P0 |
| SN-08 | Penyesuaian garansi | Admin dapat memperpanjang, membatalkan, atau menandai garansi gugur (mis. segel rusak) dengan alasan wajib diisi dan tercatat di log aktivitas | P1 |
| SN-09 | Unit pengganti | Unit pengganti memiliki nomor seri baru yang ditautkan ke garansi asal; aturan masa garansi unit pengganti diatur admin | P1 |
| SN-10 | Pengingat | Email atau WhatsApp otomatis sebelum garansi berakhir, berisi tawaran servis atau perpanjangan; laporan garansi yang segera berakhir di admin | P1 |
| SN-11 | Privasi | Data nomor seri dan pembeli hanya dapat diakses pemilik akun dan admin berizin; pencarian publik hanya menampilkan informasi minimal sesuai UU PDP | P0 |

### 7.10 Stok per Unit (Laptop Bekas)

Laptop bekas bersifat unik: tiap unit punya kondisi, foto, dan harga sendiri. Maka sistem mendukung dua mode stok per produk: **Jumlah** (laptop baru dan aksesori, stok berupa angka per varian) dan **Per unit** (laptop bekas, satu catatan per nomor seri). Laptop baru juga bisa dicatat nomor serinya saat penjualan (bagian 7.9) tanpa harus memakai mode per unit.

| ID | Fitur | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| UN-01 | Mode stok | Setiap produk bermode Jumlah atau Per unit; produk Per unit tidak punya varian stok, tiap unit adalah item jual tersendiri | P0 |
| UN-02 | Halaman produk unit | Setiap unit bekas punya halaman dan URL sendiri berisi harga, spesifikasi aktual, foto unit asli (minimal jumlah foto ditentukan admin), grade kondisi, kesehatan baterai, kelengkapan, deskripsi minus, hasil QC, dan garansi toko | P0 |
| UN-03 | Data unit | Nomor seri, grade kondisi (skala ditentukan pemilik, mis. A, B, C), kesehatan baterai (persen atau jumlah siklus), kelengkapan (charger, dus, tas), catatan minus, spesifikasi yang bisa berbeda dari model dasar (mis. RAM atau SSD sudah di-upgrade), sumber (supplier atau trade-in), harga modal, harga jual, dan lama garansi toko | P0 |
| UN-04 | Status unit | Draft, QC, Tersedia, Direservasi, Terjual, Servis, Retur, Tidak dijual; perubahan status dicatat dengan waktu dan pelaku | P0 |
| UN-05 | Reservasi atomik | Unit dikunci saat masuk keranjang atau checkout dengan batas waktu dan dilepas otomatis bila pembayaran kedaluwarsa; penjualan ganda atas satu unit tidak boleh terjadi (transaksi database dengan penguncian baris) | P0 |
| UN-06 | Unit terjual | Halaman unit yang terjual tetap online dengan label Terjual dan tautan ke unit serupa yang tersedia, bukan 404 (selaras dengan SE-07) | P0 |
| UN-07 | Barang masuk & QC | Formulir barang masuk satu per satu atau impor CSV; daftar periksa QC per unit (layar, keyboard, trackpad, port, kamera, Wi-Fi, baterai, kesehatan SSD) dengan hasil dan catatan; unit tidak bisa berstatus Tersedia sebelum QC lulus | P0 |
| UN-08 | Label & scan | Cetak label dengan barcode atau QR berisi kode internal unit; staf memindai saat QC, penyimpanan, dan packing | P1 |
| UN-09 | Riwayat unit | Log lengkap per unit: masuk, QC, tayang, direservasi, terjual, retur, servis, beserta pelaku | P0 |
| UN-10 | Katalog & filter | Filter grade, kesehatan baterai, rentang harga, dan kondisi (baru atau bekas); label Bekas jelas di kartu produk; kondisi dan ketersediaan masuk data terstruktur (itemCondition dan availability) | P0 |
| UN-11 | Retur unit bekas | Unit yang diretur kembali ke status QC, diperiksa ulang, lalu dapat ditayangkan lagi dengan catatan riwayat | P1 |
| UN-12 | Laporan | Stok unit per status, umur stok (lama unit belum terjual), margin per unit (harga jual dikurangi harga modal), dan unit bermasalah | P1 |

**Keputusan yang dibutuhkan dari pemilik toko**

1. Apakah toko menjual laptop bekas, baru, atau keduanya, dan apakah ada trade-in? Jawabannya menentukan apakah mode Per unit masuk MVP.
2. Garansi dihitung sejak tanggal faktur, tanggal kirim, atau tanggal diterima?
3. Skala grade kondisi apa yang dipakai dan apa definisi tiap grade?
4. Apakah laptop baru juga dicatat nomor serinya saat penjualan? (disarankan ya, agar cek garansi dan klaim konsisten)
5. Siapa yang melakukan QC dan input barang masuk?

## 8. Kebutuhan Fungsional – Panel Admin

- AD-01: Login admin dengan peran dan izin (Pemilik, Admin, Staf Gudang, Staf Konten).
- AD-02: Manajemen produk, kategori, merek, varian, atribut spesifikasi, dan gambar.
- AD-03: Manajemen stok per varian, peringatan stok menipis, dan riwayat perubahan stok; produk bernomor seri dan laptop bekas dikelola per unit (bagian 7.9 dan 7.10).
- AD-04: Manajemen pesanan: ubah status, input nomor resi, cetak invoice dan label pengiriman, catatan internal.
- AD-05: Manajemen retur dan klaim garansi.
- AD-06: Manajemen promo: voucher, diskon produk, banner, flash sale terjadwal.
- AD-07: Manajemen konten: halaman statis, blog, FAQ, testimoni, banner beranda.
- AD-08: Pengaturan SEO per halaman dan produk (judul, deskripsi, slug).
- AD-09: Dashboard: penjualan harian/bulanan, produk terlaris, pesanan baru, stok kritis.
- AD-10: Ekspor data pesanan dan produk (CSV/Excel) dan impor produk massal.
- AD-11: Log aktivitas admin (audit trail).
- AD-12: Pengaturan toko: informasi kontak, jam operasional, kurir aktif, metode pembayaran, template email.

### Modul Artikel / Blog (setara WordPress)

Modul artikel harus bisa dipakai staf non-teknis seperti WordPress: tulis, atur gambar dan SEO, jadwalkan, lalu terbit tanpa bantuan developer. Dibuat di Filament, bukan memasang WordPress terpisah.

| ID | Fitur | Spesifikasi |
| --- | --- | --- |
| BL-01 | Editor | Editor visual (WYSIWYG) dengan heading, daftar, tabel, kutipan, tautan, embed YouTube, dan sisip gambar. Opsional: editor berbasis blok (Builder) untuk tata letak seperti Gutenberg |
| BL-02 | Status artikel | Draft, Menunggu review, Terjadwal, Terbit, Privat. Pratinjau (preview) sebelum terbit |
| BL-03 | Penjadwalan | Atur tanggal dan jam terbit; terbit otomatis lewat scheduler Laravel |
| BL-04 | Kategori & tag | Kategori bertingkat (induk-anak) dan tag bebas; satu artikel bisa banyak kategori dan tag |
| BL-05 | Permalink | Slug otomatis dari judul dan bisa diedit; URL ramah SEO, mis. `/blog/cara-memilih-laptop-kuliah`; redirect 301 otomatis bila slug diubah |
| BL-06 | Gambar utama & media | Featured image, pustaka media (unggah, cari, alt text, caption), kompres dan konversi otomatis ke WebP |
| BL-07 | Ringkasan (excerpt) | Ringkasan manual atau otomatis dari paragraf awal untuk kartu daftar artikel dan meta description |
| BL-08 | SEO per artikel | Meta title, meta description, canonical, gambar Open Graph, opsi noindex, pratinjau tampilan di Google, dan data terstruktur schema.org `Article` |
| BL-09 | Revisi & autosave | Simpan otomatis saat menulis; riwayat revisi dengan kemampuan membandingkan dan memulihkan versi lama |
| BL-10 | Penulis & peran | Penulis ditampilkan di artikel dan punya halaman profil. Peran: Penulis (hanya artikel sendiri, tidak bisa menerbitkan), Editor (menyunting dan menerbitkan semua artikel), Admin |
| BL-11 | Halaman publik | Daftar artikel dengan paginasi, halaman arsip per kategori, tag, penulis, dan bulan; pencarian artikel; artikel terkait; estimasi waktu baca; daftar isi otomatis; tombol bagikan |
| BL-12 | Artikel unggulan | Tandai artikel sebagai sticky untuk ditampilkan di beranda |
| BL-13 | Tautan ke produk | Sisipkan kartu produk dari katalog ke dalam artikel (nilai tambah dibanding WordPress biasa) dengan tombol beli/WhatsApp |
| BL-14 | Komentar (opsional) | Komentar dengan moderasi admin, proteksi spam (Turnstile/honeypot), dapat dimatikan per artikel |
| BL-15 | Feed & sitemap | RSS feed dan sitemap XML yang diperbarui otomatis saat artikel terbit |
| BL-16 | Aksi massal | Hapus, ubah status, dan ubah kategori banyak artikel sekaligus; tempat sampah dengan pemulihan |
| BL-17 | Impor dari WordPress (opsional) | Impor artikel, kategori, tag, dan gambar dari file ekspor WordPress (WXR) bila toko sudah punya blog lama |

**Teknologi pendukung**: Filament Rich Editor atau plugin editor TipTap untuk BL-01, Spatie Media Library untuk BL-06, paket sitemap dan feed Spatie untuk BL-15, pencatatan revisi dengan paket auditing, dan Laravel Scheduler untuk BL-03.

**Di luar lingkup**: sistem tema dan plugin ala WordPress, page builder drag-and-drop penuh seperti Elementor, dan marketplace plugin.

## 9. Kebutuhan Non-Fungsional

**Performa**

- Core Web Vitals kategori "Good" untuk halaman utama, katalog, dan detail produk di jaringan seluler.
- Gambar dioptimasi otomatis (format WebP/AVIF, ukuran responsif, lazy loading) dan disajikan lewat CDN.
- Caching halaman dan query katalog.

**SEO**

- Halaman dirender di server agar mudah diindeks.
- URL ramah SEO, sitemap XML, robots.txt, canonical, Open Graph, dan data terstruktur.
- Integrasi Google Search Console, Google Analytics 4, dan Meta Pixel (dengan persetujuan cookie).

### Strategi SEO, GEO, dan Visibilitas Online (detail)

Tujuannya agar Andixi Laptop muncul di Google, di peta (pencarian lokal), dan di jawaban mesin pencari AI. Menurut panduan resmi Google (dirilis 15 Mei 2026), optimasi untuk AI Overviews dan AI Mode pada dasarnya tetap SEO. Maka prioritas PRD ini adalah fondasi SEO yang kuat, lalu lapisan GEO yang terbukti, bukan trik khusus AI. Prioritas: **P0** wajib di MVP, **P1** fase 3, **P2** fase 4.

**A. SEO teknis**

| ID | Area | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| SE-01 | Rendering | Semua halaman publik dirender di server (Inertia SSR) sehingga teks, judul, meta, dan JSON-LD sudah ada di HTML awal | P0 |
| SE-02 | Core Web Vitals | LCP, INP, dan CLS kategori Good di seluler: gambar WebP/AVIF responsif, lazy loading kecuali gambar utama, preload gambar hero dan font, code splitting JavaScript, CDN Cloudflare | P0 |
| SE-03 | URL & struktur | URL pendek dan deskriptif (mis. `/laptop/asus/vivobook-14`), hierarki kategori > merek > produk, breadcrumb di semua halaman | P0 |
| SE-04 | Navigasi filter | Kombinasi filter bernilai (merek + kategori, RAM, rentang harga populer) punya URL bersih, konten unik, dan boleh diindeks; kombinasi lain memakai canonical ke halaman induk atau noindex agar tidak memboroskan crawl budget | P0 |
| SE-05 | Sitemap & robots | Sitemap terpisah (produk, kategori, artikel, halaman, gambar) dengan lastmod akurat dan diperbarui otomatis; robots.txt memblokir keranjang, checkout, akun, dan pencarian internal | P0 |
| SE-06 | Canonical | Canonical di semua halaman; varian produk berada dalam satu halaman produk; paginasi memakai tautan biasa yang bisa dirayapi | P0 |
| SE-07 | Siklus hidup produk | Stok habis tetap tampil dengan status dan notifikasi tersedia lagi; produk dihentikan dialihkan 301 ke pengganti atau kategori; tidak ada soft 404 | P0 |
| SE-08 | Redirect & error | Pengelola redirect di admin, 301 otomatis saat slug berubah, halaman 404 berisi pencarian dan produk populer | P1 |
| SE-09 | Tautan internal | Produk terkait, kategori, dan panduan saling menaut; artikel menaut ke produk yang dibahas | P1 |
| SE-10 | Gambar | Nama file deskriptif, alt text wajib diisi di admin, sitemap gambar | P1 |

**B. Konten & kredibilitas (E-E-A-T)**

| ID | Area | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| SC-01 | Judul & meta | Template otomatis per produk (merek + model + spesifikasi kunci + nama toko) dengan override manual per halaman | P0 |
| SC-02 | Deskripsi unik | Deskripsi ditulis sendiri, bukan salinan pabrikan, ditambah ringkasan "cocok untuk siapa" dan perbandingan dengan model sejenis | P0 |
| SC-03 | Halaman landing | Halaman untuk pencarian bernilai tinggi (laptop gaming, laptop kuliah, laptop desain grafis, laptop murah, per merek) dengan teks editorial unik, panduan memilih, dan FAQ | P0 |
| SC-04 | Kredibilitas | Halaman penulis dan tim, legalitas dan alamat toko nyata, kebijakan garansi dan retur jelas, ulasan hanya dari pembeli nyata | P0 |
| SC-05 | Blog | Panduan beli, review hands-on dengan foto dan tes sendiri, perbandingan model, tips perawatan; jadwal terbit rutin | P1 |
| SC-06 | Kesegaran | Harga dan stok akurat, artikel lama diperbarui dengan tanggal pembaruan | P1 |

**C. Data terstruktur (JSON-LD)**

| ID | Jenis | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| SD-01 | Organization, WebSite | Di beranda, dengan logo, profil sosial, dan SearchAction | P0 |
| SD-02 | Product, Offer | Nama, gambar, deskripsi, sku, mpn/gtin bila ada, brand, price, priceCurrency IDR, availability, itemCondition, kebijakan retur dan pengiriman | P0 |
| SD-03 | Review, AggregateRating | Hanya dari ulasan nyata di situs; tidak boleh dibuat-buat | P1 |
| SD-04 | BreadcrumbList, Article, FAQPage, VideoObject | Sesuai jenis halaman | P1 |
| SD-05 | Validasi | JSON-LD dibuat dari data yang sama dengan yang tampil di halaman; semua template diuji di Rich Results Test dan dipantau di laporan Search Console | P0 |

**D. SEO lokal (geo: lokasi toko)**

| ID | Area | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| LS-01 | Google Business Profile | Terverifikasi, kategori toko komputer/laptop, jam buka, foto, produk, layanan, tautan website | P0 |
| LS-02 | Konsistensi NAP | Nama, alamat, dan telepon identik di website, Google Business Profile, media sosial, dan direktori lokal | P0 |
| LS-03 | Halaman toko | Alamat, peta, rute, jam buka, foto toko; schema LocalBusiness (ComputerStore) dengan koordinat, openingHours, dan telepon | P0 |
| LS-04 | Ulasan Google | Pelanggan diminta mengulas setelah pesanan selesai (tautan lewat email atau WhatsApp); ulasan dibalas | P1 |
| LS-05 | Halaman layanan lokal | Servis, upgrade, dan jual beli untuk area toko dengan konten unik, bukan halaman kota massal yang mirip | P1 |

**E. GEO / AEO (mesin pencari AI: AI Overviews, AI Mode, ChatGPT, Gemini, Perplexity)**

| ID | Area | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| AI-01 | Fondasi | Seluruh poin A–D dikerjakan lebih dulu; halaman yang bagus untuk SEO adalah yang paling mungkin dikutip | P0 |
| AI-02 | Data produk rapi | Spesifikasi dalam tabel konsisten (prosesor, RAM, penyimpanan, layar, GPU, baterai, berat, garansi), harga dan stok akurat | P0 |
| AI-03 | Akses crawler | robots.txt dan firewall Cloudflare tidak memblokir Googlebot dan Bingbot; periksa pengaturan blokir bot AI bawaan Cloudflare dan putuskan sadar apakah crawler AI lain (mis. OAI-SearchBot, PerplexityBot) diizinkan | P0 |
| AI-04 | Jawaban langsung | Artikel dan panduan dibuka dengan jawaban atau rekomendasi singkat, lalu penjelasan; judul memakai pertanyaan yang benar-benar dicari orang | P1 |
| AI-05 | Informasi orisinal | Tes sendiri (benchmark, foto, video unboxing), pengalaman servis, dan data harga, bukan ringkasan ulang spesifikasi pabrikan | P1 |
| AI-06 | Entitas merek | Nama toko, deskripsi, dan profil (Google Business Profile, media sosial, marketplace) konsisten; mention asli lewat ulasan, komunitas, YouTube, dan media lokal | P1 |
| AI-07 | Product feed | Daftar di Google Merchant Center dengan feed otomatis dari katalog (harga, stok, gtin) agar produk bisa tampil di Google Shopping dan pengalaman belanja AI | P1 |
| AI-08 | Pantau sitasi | Daftar pertanyaan target (mis. "laptop kuliah terbaik 8 jutaan") dicek bulanan di Google, ChatGPT, Gemini, dan Perplexity untuk melihat apakah toko dikutip | P1 |

**Tidak diprioritaskan**: llms.txt, halaman Markdown khusus AI, memecah teks jadi potongan kecil khusus AI, penulisan ulang khusus mesin AI, schema khusus AI, mention atau ulasan palsu, dan konten massal buatan AI tanpa nilai tambah. Google menyatakan tidak perlu untuk fitur AI di Google Search, dan kebijakan spam Google berlaku juga untuk jawaban AI. llms.txt boleh dibuat belakangan karena murah, tetapi jangan dijadikan andalan.

**F. Pengukuran & perawatan**

| ID | Area | Spesifikasi | Prioritas |
| --- | --- | --- | --- |
| AN-01 | Webmaster tools | Google Search Console dan Bing Webmaster Tools; IndexNow ke Bing untuk pembaruan cepat | P0 |
| AN-02 | GA4 e-commerce | Event `view_item`, `add_to_cart`, `begin_checkout`, `purchase`; segmen trafik dari mesin pencari AI berdasarkan referrer | P0 |
| AN-03 | Laporan bulanan | Klik, impresi, posisi rata-rata, halaman dan kueri teratas (merek vs non-merek), klik WhatsApp, konversi organik | P1 |
| AN-04 | Audit berkala | Lighthouse CI di pipeline, crawl teknis berkala, dan pemantauan Core Web Vitals data lapangan | P1 |

Sumber: [Optimizing your website for generative AI features on Google Search](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide).

**Keamanan**

- HTTPS wajib, proteksi CSRF, XSS, dan SQL injection (bawaan framework + validasi ketat).
- Kata sandi di-hash (bcrypt/argon2), rate limiting login dan formulir, CAPTCHA/Turnstile untuk formulir publik.
- Data kartu tidak pernah disimpan di server sendiri; seluruh pembayaran melalui payment gateway tersertifikasi.
- Verifikasi tanda tangan webhook pembayaran dan pengiriman.
- Backup database otomatis harian dan uji pemulihan berkala.
- Kepatuhan terhadap UU Pelindungan Data Pribadi (UU PDP): persetujuan, kebijakan privasi, hak hapus data.

**Keandalan & skalabilitas**

- Operasi kritis (pengurangan stok, pembuatan pesanan) dilakukan dalam transaksi database untuk mencegah stok minus dan pesanan ganda.
- Pemrosesan tugas berat (email, webhook, resize gambar) lewat antrean (queue).
- Pemantauan error dan uptime.

**Aksesibilitas & kompatibilitas**

- Desain mobile-first dan responsif; mayoritas pembeli diperkirakan mengakses dari ponsel.
- Mengikuti praktik dasar WCAG (kontras, label form, navigasi keyboard).
- Mendukung dua versi terbaru browser utama.

## 10. Rekomendasi Teknologi

Pertimbangan utama: toko laptop skala kecil–menengah, kebutuhan SEO kuat, pembayaran dan kurir lokal Indonesia, tim kecil yang butuh pengembangan cepat dan biaya hosting wajar.

| Lapisan | Pilihan | Alasan |
| --- | --- | --- |
| Backend | **Laravel** (PHP, versi stabil terbaru) | Matang, ekosistem e-commerce lengkap, autentikasi, antrean, scheduler, dan keamanan bawaan; banyak paket integrasi untuk gateway pembayaran Indonesia |
| Storefront | **React + Inertia.js (SSR) + Tailwind CSS** | Inertia menghubungkan Laravel dan React tanpa API terpisah; SSR menjaga halaman publik cepat dan ramah SEO (butuh satu proses Node di server), React memberi interaktivitas kaya untuk filter, keranjang, dan bandingkan produk |
| Panel admin | **Filament** | Admin panel Laravel yang cepat dibangun: CRUD, tabel, filter, dashboard, dan manajemen peran |
| Database | **MySQL 8** (atau PostgreSQL) | Relasional, cocok untuk produk, varian, stok, dan transaksi |
| Pencarian | Awal: MySQL fulltext lewat Laravel Scout; lanjut: **Meilisearch** | Pencarian cepat dengan toleransi salah ketik saat katalog bertambah |
| Cache & antrean | Awal: database/file; lanjut: Redis | Mulai sederhana, naik bila trafik membutuhkan |
| Penyimpanan media | Object storage S3-compatible (mis. Cloudflare R2) + Spatie Media Library | Gambar produk skalabel dan murah, mudah dioptimasi |
| Pembayaran | **Midtrans** (Snap), alternatif **Xendit** | Mendukung VA, e-wallet, QRIS, kartu, dan cicilan; dokumentasi dan SDK PHP tersedia |
| Ongkos kirim | **RajaOngkir (Komerce)** | Tarif multi-kurir, pencarian tujuan, dan pelacakan resi; pakai API v1 terbaru, detail di bagian 7.7 |
| Email | Penyedia SMTP/API transaksional (Resend, Mailgun, atau Amazon SES) | Pengiriman email transaksional andal |
| WhatsApp | Tautan klik-ke-chat (MVP); WhatsApp Business API resmi (fase 2) | Kanal komunikasi dominan di Indonesia |
| Infrastruktur | VPS (Docker) atau PaaS + **Cloudflare** (CDN, WAF, DNS) | Biaya terkendali, performa dan keamanan lebih baik |
| CI/CD & kualitas | GitHub Actions, Pest/PHPUnit untuk pengujian, Laravel Pint | Rilis konsisten dan terotomasi |
| Monitoring | Sentry, uptime monitor, GA4 | Deteksi error dan analisis perilaku |

**Alternatif yang dipertimbangkan**

- **Laravel + Livewire + Alpine.js**: lebih cepat dibangun dan tanpa proses Node di server, tetapi interaktivitas dan pilihan komponen UI lebih terbatas dibanding React.
- **Shopify / WooCommerce**: peluncuran lebih cepat tanpa coding, tetapi biaya langganan/plugin berjalan, kustomisasi terbatas (terutama filter spesifikasi laptop dan integrasi lokal), dan kontrol data lebih rendah. Cocok jika prioritas utama adalah waktu peluncuran.
- **Headless (Next.js + backend terpisah)**: fleksibel dan sangat cepat, namun biaya dan kerumitan pengembangan lebih besar daripada kebutuhan MVP.

Keputusan akhir: **Laravel + React (Inertia.js) + Filament** untuk MVP, dengan jalur peningkatan (Redis, Meilisearch, CDN, WhatsApp API) saat trafik dan kebutuhan bertumbuh.

## 11. Arsitektur & Model Data (Garis Besar)

**Arsitektur**: aplikasi Laravel monolitik modular (storefront publik, panel admin, API internal untuk webhook) di belakang Cloudflare; database MySQL; worker antrean dan scheduler terpisah; storage objek untuk media.

**Entitas utama**

- `users`, `roles`, `addresses`
- `brands`, `categories`, `products`, `product_variants`, `product_specs` (atribut terstruktur: prosesor, RAM, storage, layar, GPU, baterai, OS, berat, dll.), `product_images`
- `inventory_movements` (riwayat stok), `product_units` (unit per nomor seri: grade, baterai, harga modal, status), `unit_photos`, `qc_results`, `warranties`
- `carts`, `cart_items`, `wishlists`
- `orders`, `order_items`, `order_status_histories`, `shipments`, `payments`
- `vouchers`, `promotions`
- `reviews`, `warranty_claims`, `returns`
- `pages`, `posts`, `faqs`, `testimonials`, `banners`, `settings`
- `activity_logs`, `contact_messages`

**Prinsip data**

- Spesifikasi disimpan terstruktur (bukan teks bebas) agar bisa difilter dan dibandingkan.
- Harga dan nama produk pada `order_items` disalin saat transaksi agar riwayat tetap akurat.
- Stok berkurang secara atomik saat pesanan dibuat dan dikembalikan saat pembayaran kedaluwarsa atau pesanan dibatalkan.

## 12. Alur Pengguna Utama

**Pembelian**

1. Pengguna membuka beranda atau hasil pencarian Google ke halaman produk.
2. Memfilter dan membandingkan laptop, lalu membuka detail produk.
3. Menambahkan ke keranjang, mengisi alamat, memilih kurir dan metode pembayaran.
4. Membayar lewat payment gateway; webhook memperbarui status menjadi "dibayar".
5. Admin memproses pesanan, mengisi resi; pelanggan menerima notifikasi dan melacak pengiriman.
6. Setelah pesanan selesai, pelanggan diminta memberi ulasan.

**Konsultasi sebelum membeli**

1. Pengguna membuka detail produk atau halaman kontak.
2. Menekan tombol WhatsApp dengan pesan otomatis yang menyertakan nama produk.
3. Staf toko menjawab dan mengarahkan ke checkout.

**Pengelolaan produk (admin)**

1. Admin menambah produk beserta varian, spesifikasi, foto, dan stok.
2. Mengatur harga dan promo, lalu menerbitkan.
3. Produk langsung muncul di katalog dan terindeks pada sitemap.

## 13. Roadmap & Fase

**Fase 1 – Fondasi & Company Profile**

- Desain UI/UX (wireframe, desain visual mobile-first), identitas visual.
- Setup proyek, CI/CD, lingkungan staging, panel admin dasar.
- Halaman company profile lengkap dan blog.

**Fase 2 – MVP E-commerce**

- Katalog, filter, detail produk, varian, stok.
- Keranjang, checkout, pembayaran, ongkos kirim, pesanan, invoice.
- Akun pelanggan, notifikasi email, dashboard admin.
- Uji menyeluruh (fungsional, keamanan, performa) dan peluncuran terbatas.

**Fase 3 – Peningkatan**

- Bandingkan produk, ulasan terverifikasi, wishlist, voucher dan flash sale.
- Klaim garansi dan retur online, notifikasi WhatsApp.
- Optimasi SEO lanjutan dan konten blog.

**Fase 4 – Pertumbuhan**

- Meilisearch, Redis, laporan lanjutan.
- Integrasi marketplace atau sinkronisasi stok dengan sistem kasir toko fisik.
- Program loyalitas, trade-in, dan penawaran untuk pembeli bisnis.

Estimasi waktu dan biaya ditentukan setelah lingkup, jumlah produk awal, dan sumber daya tim dikonfirmasi.

## 14. Asumsi, Risiko, dan Pertanyaan Terbuka

**Asumsi**

- Toko memiliki lokasi fisik dan mengirim ke seluruh Indonesia.
- Barang yang dijual baru dan resmi, dengan kemungkinan unit bekas.
- Pemilik toko menyediakan foto, data spesifikasi, dan logo.
- Satu bahasa (Indonesia) pada peluncuran.

**Risiko & mitigasi**

| Risiko | Mitigasi |
| --- | --- |
| Stok online dan toko fisik tidak sinkron | Pengurangan stok atomik, riwayat stok, dan prosedur input stok jelas; sinkronisasi kasir di fase 4 |
| Pesanan palsu / penipuan | Pembayaran di muka lewat gateway, verifikasi pesanan bernilai tinggi, rate limiting |
| Kerusakan barang saat pengiriman | Wajib asuransi dan packing aman untuk laptop, dokumentasi unboxing sebagai syarat klaim |
| Persaingan harga dengan marketplace | Fokus pada layanan, garansi toko, konsultasi, dan bundling aksesori |
| Input data produk memakan waktu | Impor massal CSV, template atribut spesifikasi per kategori |
| Kepatuhan data pribadi | Kebijakan privasi, persetujuan cookie, pembatasan akses admin |

**Pertanyaan terbuka untuk pemilik toko**

1. Berapa perkiraan jumlah produk awal dan seberapa sering stok berubah?
2. Apakah sudah ada sistem kasir/stok di toko fisik yang perlu diintegrasikan?
3. Apakah menjual laptop bekas dan menyediakan layanan servis atau trade-in?
4. Kurir dan metode pembayaran apa yang wajib tersedia (termasuk cicilan)?
5. Apakah sudah memiliki identitas visual (logo, warna), nama domain, dan akun marketplace yang ingin ditautkan?
6. Siapa yang akan mengelola konten dan pesanan harian, dan berapa orang?
7. Apakah target peluncuran memiliki tenggat tertentu?

## 15. Kriteria Penerimaan MVP

- Pengguna dapat menemukan laptop lewat pencarian dan filter spesifikasi, lalu menyelesaikan pembelian sampai pembayaran berhasil di perangkat seluler dan desktop.
- Stok berkurang dan pesanan tercatat otomatis setelah pembayaran terkonfirmasi, tanpa pesanan ganda atau stok minus.
- Admin dapat mengelola produk, stok, pesanan, dan konten tanpa bantuan developer.
- Seluruh halaman company profile tersedia dan terindeks oleh mesin pencari.
- Lolos uji keamanan dasar, uji beban sederhana, dan uji alur pembayaran di lingkungan sandbox sebelum produksi.
