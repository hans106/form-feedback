# Form Feedback

Website untuk mengirim masukan, dengan dashboard yang menampilkan masukan baru secara realtime.

**Website:** https://form.hvere.my.id

## Fitur

- **Form feedback:** siapa pun bisa mengirim masukan tanpa akun.
- **Supabase Authentication:** daftar, verifikasi email, masuk, dan keluar.
- **Dashboard realtime:** masukan baru langsung muncul tanpa refresh. Hanya untuk pengguna yang sudah masuk.

## Teknologi

Laravel 13, Blade, Vite, Supabase (Auth, Postgres, Realtime), dan GitHub Actions untuk deploy ke CloudPanel.

## Cara kerja

1. Pengunjung mengisi form, lalu Laravel memvalidasi dan menyimpannya ke tabel `feedback` di Supabase.
2. Pengguna masuk lewat Supabase Auth untuk membuka dashboard.
3. Dashboard berlangganan perubahan tabel `feedback` lewat Supabase Realtime, lalu memperbarui daftarnya.

| Halaman | Fungsi | Perlu masuk |
| --- | --- | --- |
| `/` | Form feedback | Tidak |
| `/register` | Daftar akun | Tidak |
| `/login` | Masuk | Tidak |
| `/dashboard` | Daftar feedback realtime | Ya |

## Keamanan

Tabel `feedback` memakai Row Level Security dan izin per kolom:

- Pengunjung hanya bisa mengirim, tidak bisa membaca.
- Pengguna yang sudah masuk hanya bisa membaca.
- Email pengirim tidak bisa dibaca lewat dashboard maupun API publik.

## Menjalankan di lokal

Butuh PHP 8.4, Composer, Node.js 22, dan sebuah project Supabase.

1. Jalankan isi [`database/supabase-feedback.sql`](database/supabase-feedback.sql) sekali di SQL Editor Supabase.
2. Di Supabase, tambahkan `http://localhost:8000/login` ke **Authentication > URL Configuration > Redirect URLs**.
3. Pasang project:

   ```bash
   composer setup
   ```

4. Isi `.env` dengan URL dan publishable key project Supabase:

   ```env
   SUPABASE_URL=
   SUPABASE_KEY=
   ```

5. Jalankan, lalu buka http://localhost:8000:

   ```bash
   php artisan serve
   ```

## Test

```bash
php artisan test
```
