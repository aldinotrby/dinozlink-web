# Login Google DinozLink

Tombol **Masuk dengan Google** di halaman login dan daftar memakai Google
Identity Services. Yang dibutuhkan bukan "API key" biasa dan bukan client
secret, melainkan **OAuth Client ID tipe Web application**. Client ID ini
aman ditampilkan di frontend; yang menjaga keamanan adalah backend, yang
memverifikasi ID token ke Google dan mewajibkan audience token sama dengan
Client ID DinozLink.

## Langkah membuat Client ID (sekali saja)

1. Buka [Google Cloud Console](https://console.cloud.google.com/) dan login
   dengan akun Google pemilik DinozLink.
2. Di pemilih proyek (kiri atas), buat proyek baru, misalnya `DinozLink`,
   lalu pastikan proyek itu yang terpilih.
3. Menu **APIs & Services → OAuth consent screen**:
   - User type: **External**, klik **Create**.
   - App name: `DinozLink`, user support email dan developer contact email
     isi email Anda.
   - Simpan sampai selesai. Selama status masih **Testing**, hanya email
     yang didaftarkan sebagai **Test users** yang bisa login Google —
     tambahkan email Anda di sana untuk pengujian. Untuk publik, klik
     **Publish app** (tidak perlu verifikasi Google selama scope hanya
     email/profile dasar).
4. Menu **APIs & Services → Credentials → Create credentials →
   OAuth client ID**:
   - Application type: **Web application**.
   - Name: `DinozLink Web`.
   - **Authorized JavaScript origins** — isi semua alamat frontend:
     - `http://127.0.0.1:5173` (lokal VS Code)
     - `http://localhost:5173` (lokal alternatif)
     - domain produksi frontend, misalnya `https://app.dinozlink.com`
       (tambahkan nanti setelah domain ada; origin harus persis sama
       dengan alamat di browser, tanpa path di belakangnya)
   - **Authorized redirect URIs**: kosongkan. Login DinozLink memakai ID
     token langsung dari tombol Google, bukan alur redirect.
   - Klik **Create**, lalu salin **Client ID** yang berakhiran
     `.apps.googleusercontent.com`. Client secret yang ikut ditampilkan
     **tidak dipakai** DinozLink — jangan disebar, tidak perlu disimpan
     di `.env`.
5. Tempel Client ID yang sama di dua tempat:

   `backend/.env`:

   ```dotenv
   GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
   ```

   `frontend/.env`:

   ```dotenv
   VITE_GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
   ```

6. Restart backend (`php artisan serve`) dan frontend (`npm run dev`),
   lalu buka halaman login — tombol Google muncul di bawah formulir.

Catatan:

- Client ID proyek lain (misalnya Forafa) hanya bisa dipakai ulang bila
  origin DinozLink ditambahkan ke client tersebut; lebih rapi membuat
  client khusus DinozLink seperti langkah di atas.
- Error `origin_mismatch` / `idpiframe_initialization_failed` hampir
  selalu berarti alamat frontend yang sedang dibuka belum terdaftar di
  Authorized JavaScript origins, atau beda `127.0.0.1` vs `localhost`.
- Akun baru dari Google dibuat otomatis sebagai member, email dianggap
  terverifikasi, dan tidak punya kata sandi lokal. Asal domisili/kota
  ikut tersimpan bila pengguna mendaftar dari halaman daftar dan mengisi
  kolom kota sebelum menekan tombol Google; bila kosong, dapat diisi
  kemudian di Pengaturan. Akun lama dengan email yang sama otomatis
  terhubung ke akun Google tersebut.
- Admin yang sudah mengaktifkan 2FA tetap diminta kode autentikator
  setelah login Google.
