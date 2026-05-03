# Panduan Deploy SportBook ke Railway
## File yang perlu diganti/ditambahkan di repo kamu

---

## 1. nixpacks.toml  →  taruh di ROOT project (sejajar index.php)
Memberitahu Railway bahwa ini project PHP dan cara menjalankannya.

## 2. config/db.php  →  GANTI file lama
Versi baru membaca credential dari Environment Variables Railway,
bukan hardcoded. JANGAN hapus fungsi db() dan formatRupiah() yang lama.

## 3. auth/google_callback.php  →  GANTI file lama
Fix utama untuk error 404 multi-user. Pakai BASE_URL dari env,
bukan localhost. Tambah CSRF state protection.

## 4. auth/google_redirect.php  →  GANTI file lama
Tambah CSRF state untuk keamanan.

---

## Environment Variables di Railway (Settings → Variables)

| Variable             | Nilai                                                                 |
|----------------------|-----------------------------------------------------------------------|
| DB_HOST              | (dari Railway MySQL service, contoh: containers-us-west-xx.railway.app) |
| DB_PORT              | 3306 (atau port dari Railway)                                         |
| DB_NAME              | railway                                                               |
| DB_USER              | root                                                                  |
| DB_PASS              | (password dari Railway MySQL)                                         |
| GOOGLE_CLIENT_ID     | xxxx.apps.googleusercontent.com                                       |
| GOOGLE_CLIENT_SECRET | GOCSPX-xxxx                                                           |
| GOOGLE_REDIRECT_URI  | https://DOMAIN_KAMU.up.railway.app/auth/google_callback.php           |

Catatan: RAILWAY_PUBLIC_DOMAIN diisi otomatis oleh Railway, tidak perlu diisi manual.

---

## Google Cloud Console (WAJIB diupdate!)

1. Buka https://console.cloud.google.com
2. APIs & Services → Credentials → Edit OAuth 2.0 Client kamu
3. Authorized redirect URIs:
   - HAPUS: http://localhost/sportbook/auth/google_callback.php
   - TAMBAH: https://DOMAIN_KAMU.up.railway.app/auth/google_callback.php
4. Klik Save

---

## Urutan deploy

1. Copy semua file di folder ini ke posisi yang benar di repo lokal kamu
2. git add . && git commit -m "fix: production config for Railway"
3. git push origin main
4. Railway otomatis build dan deploy
5. Buka Railway → Add Service → Database → MySQL
6. Import database.sql lewat TablePlus/DBeaver
7. Isi semua Environment Variables
8. Test login Google dari HP/device berbeda
