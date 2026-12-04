# NEXORA - Event Management System

Aplikasi web manajemen event berbasis **PHP Native** dan **MySQL** (Laragon). NEXORA mengelola event beserta **registrasi dan tiket**, **jadwal acara**, **pemesanan booth**, serta **kompetisi** lengkap dengan pengumpulan karya dan penilaian juri.

---

1. [Fitur](#fitur)
2. [Teknologi](#teknologi)
3. [ERD dan Struktur Database](#erd-dan-struktur-database)
4. [Cara Instalasi](#cara-instalasi)
5. [Akun Demo](#akun-demo)
6. [Screenshot dan Penjelasan](#screenshot-dan-penjelasan)
7. [Struktur Folder](#struktur-folder)
8. [Keamanan](#keamanan)

---

## Fitur

Sistem memiliki tiga peran (role): **peserta**, **juri**, dan **admin**.

**Pengunjung dan peserta**
- Melihat daftar event (pencarian dan filter kategori), jadwal, booth, dan kompetisi
- Registrasi akun dan login
- Mendaftar ke event dan otomatis mendapat **tiket** dengan kode unik
- Membatalkan pendaftaran dan memesan atau membatalkan booth
- Mengirim **karya** untuk kompetisi (upload file, sebelum deadline)
- Melihat tiket, booth, karya, dan nilai rata-rata di halaman **Tiket Saya**

**Juri**
- Melihat kompetisi yang ditugaskan kepadanya
- Menilai setiap karya dengan skor 0-100

**Admin**
- Dashboard statistik
- CRUD event (status `draft`, `published`, `closed`)
- Mengelola jadwal, booth, dan kompetisi pada tiap event
- Melihat registrasi tiap event dan melakukan **check-in** tiket
- Menugaskan juri ke kompetisi dan melihat peringkat karya
- Mengelola kategori dan role pengguna

## Teknologi
| Komponen | Keterangan |
|---|---|
| Bahasa | PHP 8 (native, tanpa framework) |
| Database | MySQL (via Laragon), akses memakai PDO |
| Frontend | HTML dan CSS (tema merah marun) |
| Server lokal | Laragon (Apache + MySQL) |

## ERD dan Struktur Database

![ERD NEXORA](screenshots/erd-nexora.png)

ERD memakai notasi Chen. Database terdiri dari 11 tabel:

| Tabel | Fungsi |
|---|---|
| `peserta` | Akun pengguna (role `admin`, `peserta`, `juri`) |
| `kategori` | Kategori event |
| `events` | Data event (waktu, lokasi, kuota, status) |
| `registrasi` | Pendaftaran peserta ke event (kombinasi `user_id` + `event_id` unik) |
| `tiket` | Tiket hasil registrasi (relasi 1:1 dengan `registrasi`) |
| `booth` | Booth pada event, dipesan oleh peserta |
| `jadwal` | Susunan acara pada event |
| `kompetisi` | Kompetisi dalam event (deadline, hadiah) |
| `tugas_juri` | Penugasan juri ke kompetisi |
| `pengumpulan_karya` | Karya yang dikirim peserta untuk kompetisi |
| `score` | Nilai dari juri untuk karya |

**Relasi utama:** `peserta` 1-N `registrasi`, `registrasi` 1-1 `tiket`, `kategori` 1-N `events`, `events` 1-N `registrasi` / `booth` / `jadwal` / `kompetisi`, `peserta` 1-N `booth` (pemesan), `kompetisi` 1-N `tugas_juri` / `pengumpulan_karya`, `tugas_juri` 1-N `score`.

**Penyesuaian saat implementasi:**
- Atribut kunci bernama `user_id` pada tiap entitas di ERD diterapkan sebagai primary key masing-masing tabel (`id_kategori`, `event_id`, `id_booth`, `id_jadwal`, `id_kompetisi`, `id_tugas`, `id_karya`, `id_score`), sedangkan `user_id` tetap menjadi primary key `peserta`.
- Entitas juri tidak digambar terpisah, sehingga juri adalah akun `peserta` dengan role `juri`.
- `booth.user_id` dipakai sebagai pemesan booth (kosong jika masih tersedia).
- Tabel `score` ditambah `id_tugas` dan `id_karya` agar satu juri dapat menilai banyak karya.

## Instalasi

1. Jalankan **Laragon** lalu klik **Start All** (Apache dan MySQL aktif).
2. Clone repository ke folder `C:\laragon\www\`:
   ```bash
   cd C:\laragon\www
   git clone https://github.com/AnggaDestara/Tubes-Basis-Data.git event_management
   ```
3. Buka **phpMyAdmin**, lalu import `database.sql` 
4. Buka `http://localhost/event_management/` di browser.

> Upload karya dibatasi 2 MB.

## Akun Demo
Semua akun memakai password `password`.

| Role | Email |
|---|---|
| Admin | `admin@nexora.test` |
| Juri | `juri@nexora.test` |
| Peserta | `peserta@nexora.test` |

---

## Screenshot dan Penjelasan

### 1. Beranda
![Beranda](screenshots/01-beranda.png)

Menampilkan banner, pencarian judul, filter kategori, dan kartu event berstatus *published*. Setiap kartu memuat kategori, waktu, lokasi, dan sisa kuota yang dihitung dari kuota dikurangi registrasi aktif.
*File: `index.php`*

### 2. Registrasi dan Login
![Registrasi](screenshots/02-register.png)
![Login](screenshots/03-login.png)

Pengunjung membuat akun peserta dengan validasi nama, email, panjang password, dan keunikan email. Password disimpan dalam bentuk hash. Setelah login, pengguna diarahkan sesuai rolenya: admin ke dashboard, juri ke halaman penilaian, peserta ke beranda.
*File: `register.php`, `login.php`*

### 3. Detail Event dan Tiket
![Detail event](screenshots/04-detail-event.png)
![Tiket terbit](screenshots/05-tiket-terbit.png)

Halaman detail memuat informasi event, jadwal acara, daftar booth, dan kompetisi. Saat peserta menekan **Daftar**, sistem mengecek kuota dalam satu transaksi database, membuat data `registrasi`, lalu memunculkan `tiket` dengan kode unik.
*File: `event_detail.php`*

### 4. Pemesanan Booth
![Pesan booth](screenshots/06-pesan-booth.png)

Peserta dapat memesan booth yang berstatus *tersedia*. Peserta juga dapat membatalkan booth miliknya.
*File: `event_detail.php`*

### 5. Kirim Karya Kompetisi
![Kirim karya](screenshots/07-kirim-karya.png)

Peserta yang terdaftar di event dapat mengunggah karya (pdf, zip, gambar, dokumen; maksimal 2 MB) sebelum deadline. File disimpan dengan nama acak di folder `uploads/`, dan karya dapat diperbarui selama deadline belum lewat.
*File: `karya.php`*

### 6. Tiket Saya
![Tiket saya](screenshots/08-tiket-saya.png)

Merangkum registrasi dan kode tiket, booth yang dipesan, serta karya yang dikirim beserta nilai rata-ratanya.
*File: `tiket_saya.php`*

### 7. Penilaian Juri
![Daftar tugas juri](screenshots/09-juri-tugas.png)
![Form penilaian](screenshots/10-juri-nilai.png)

Juri melihat kompetisi yang ditugaskan, lalu memberi nilai 0-100 untuk setiap karya. Nilai dapat diubah kembali, dan hanya juri yang ditugaskan yang dapat menilai kompetisi tersebut.
*File: `juri/index.php`, `juri/nilai.php`*

### 8. Dashboard Admin
![Dashboard admin](screenshots/11-admin-dashboard.png)

Menampilkan statistik (total event, peserta, registrasi aktif, tiket terpakai, booth dipesan, karya masuk) dan registrasi terbaru. Seluruh halaman admin dilindungi `require_role('admin')`.
*File: `admin/index.php`*

### 9. Kelola Event
![Kelola event](screenshots/12-admin-kelola-event.png)
![Form event](screenshots/13-admin-form-event.png)

Admin menambah, mengubah, dan menghapus event. Tombol **Kelola** membuka pengaturan jadwal, booth, dan kompetisi milik event tersebut.
*File: `admin/events.php`, `admin/event_form.php`*

### 10. Kelola Jadwal, Booth, dan Kompetisi
![Kelola isi event](screenshots/14-admin-kelola-isi-event.png)

Dalam satu halaman, admin menambah atau menghapus jadwal acara, booth (lengkap dengan nama pemesannya), dan kompetisi.
*File: `admin/event_manage.php`*

### 11. Registrasi dan Check-in Tiket
![Registrasi event](screenshots/15-admin-registrasi.png)

Admin melihat seluruh peserta yang mendaftar di sebuah event beserta kode tiketnya, lalu menandai tiket sebagai terpakai saat peserta hadir (check-in).
*File: `admin/registrasi.php`*

### 12. Juri dan Peringkat Kompetisi
![Juri dan hasil](screenshots/16-admin-juri-hasil.png)

Admin menugaskan akun juri ke kompetisi, kemudian melihat peringkat karya berdasarkan nilai rata-rata dari semua juri.
*File: `admin/kompetisi.php`*

### 13. Kategori dan Pengguna
![Kategori](screenshots/17-admin-kategori.png)
![Pengguna](screenshots/18-admin-pengguna.png)

Admin mengelola kategori event dan mengubah role pengguna (misalnya menjadikan akun sebagai juri).
*File: `admin/kategori.php`, `admin/users.php`*
