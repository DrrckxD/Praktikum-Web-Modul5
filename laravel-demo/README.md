# FlipPlay REST API (Demo Modul 5)

Lanjutan API FlipPlay Modul 4 dengan autentikasi JWT, role `user`/`creator`, Creator Studio, dan unggah thumbnail. Laravel 12.

## Menjalankan

1. Nyalakan MySQL (Laragon: **Start All**), lalu buat database `flipplay_modul5`.
2. Di folder `laravel-demo`:

```bash
composer install
cp .env.example .env          # lewati bila .env sudah ada
php artisan key:generate      # lewati bila .env sudah ada
php artisan jwt:secret        # lewati bila JWT_SECRET sudah terisi
php artisan storage:link      # lewati bila public/storage sudah ada
php artisan migrate --seed
php artisan serve
```

Untuk mengulang dari data bersih: `php artisan migrate:fresh --seed`.

## Akun creator (dari seeder, hanya untuk demo lokal)

`creator@example.com` / `password`

Akun dari `/api/auth/register` selalu ber-role `user`.

## Endpoint

Token dikirim lewat header `Authorization: Bearer <token>`.

| Method | Endpoint | Akses | Keterangan |
|--------|----------|-------|------------|
| POST | `/api/auth/register` | publik | `name`, `email`, `password` |
| POST | `/api/auth/login` | publik | mengembalikan `access_token` |
| GET | `/api/auth/me` | login | profil sendiri |
| POST | `/api/auth/logout` | login | token tidak bisa dipakai lagi |
| GET | `/api/media?search=&type=` | publik | katalog |
| GET | `/api/media/{id}` | publik | detail |
| GET | `/api/creator/media` | creator | daftar konten |
| POST | `/api/creator/media` | creator | tambah konten, `thumbnail` opsional |
| GET | `/api/creator/media/{id}` | creator | detail beserta pengoleksi |
| PATCH | `/api/creator/media/{id}` | creator | ubah sebagian |
| DELETE | `/api/creator/media/{id}` | creator | hapus konten dan thumbnailnya |
| GET | `/api/users` | creator | daftar pengguna |
| GET | `/api/users/{id}` | pemilik akun | detail beserta koleksi |
| GET | `/api/users/{id}/collection` | pemilik akun | koleksi |
| POST | `/api/users/{id}/collection` | pemilik akun | `media_id` |
| DELETE | `/api/users/{id}/collection/{media_id}` | pemilik akun | hapus dari koleksi |

Status gagal: 401 belum login, 403 tidak berhak, 404 tidak ditemukan, 409 sudah ada di koleksi, 422 validasi gagal.

## Upload thumbnail

- Body `form-data`, key `thumbnail` bertipe **File**: jpg, jpeg, png, atau webp, maksimal 2 MB.
- Disimpan di `storage/app/public/thumbnails`; respons berisi `thumbnail_url`.
- Untuk mengganti file, kirim **PATCH** dengan body `form-data` (PHP 8.4 ke atas). Di PHP lama, pakai **POST** dengan field `_method=PATCH`.

## Pengujian

**Postman:** import `postman/FlipPlay.postman_collection.json`, jalankan folder 1 sampai 6 berurutan. Token tersimpan otomatis.

Pada request yang punya file, pilih ulang filenya dari `postman/sample/` di tab Body bila Postman menandainya tidak ditemukan:

| Request | File |
|---------|------|
| Tambah media + thumbnail | `thumbnail.png` |
| Ganti thumbnail | `thumbnail-baru.png` |
| File bukan gambar | `bukan-gambar.txt` |
| File lebih dari 2 MB | `terlalu-besar.png` |

**Otomatis:** `php artisan test` (SQLite in-memory, data MySQL tidak tersentuh).
