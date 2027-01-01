<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sampul artikel: upload file gambar asli atau URL file gambar langsung.
 * File upload disimpan di disk publik "article-covers" dengan nama acak;
 * cover_url artikel menyimpan path relatif /storage/article-covers/...
 * agar mudah dikenali saat diganti/dihapus.
 */
class ArticleCoverService
{
    public const DIRECTORY = 'article-covers';

    /** @var array<string, string> mime => ekstensi */
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public const MAX_KILOBYTES = 5120;

    /**
     * Validasi URL sampul eksternal: harus file gambar langsung
     * (.jpg/.jpeg/.png/.webp), bukan halaman pencarian seperti
     * google.com/imgres yang menyebabkan gambar rusak.
     */
    public static function validateCoverUrl(?string $value): void
    {
        if ($value === null || trim($value) === '') {
            return;
        }
        $value = trim($value);

        // Sampul hasil upload sendiri (path relatif atau URL storage sendiri).
        if (self::uploadedPath($value) !== null) {
            return;
        }

        $parts = parse_url($value);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw ValidationException::withMessages([
                'cover_url' => 'URL sampul harus alamat https file gambar langsung, contoh https://contoh.com/sampul.jpg.',
            ]);
        }

        if (str_contains($host, 'google.') && str_contains($path, 'imgres')) {
            throw ValidationException::withMessages([
                'cover_url' => 'Itu alamat halaman pencarian gambar Google, bukan file gambarnya, jadi sampul akan rusak. Klik kanan gambarnya, pilih "Salin alamat gambar", atau pakai opsi Upload gambar.',
            ]);
        }

        if (! preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
            throw ValidationException::withMessages([
                'cover_url' => 'URL sampul harus berakhiran .jpg, .jpeg, .png, atau .webp (file gambar langsung, bukan halaman web). Atau pakai opsi Upload gambar.',
            ]);
        }
    }

    /** Path relatif file upload dari cover_url, atau null bila eksternal. */
    public static function uploadedPath(?string $coverUrl): ?string
    {
        if ($coverUrl === null || $coverUrl === '') {
            return null;
        }
        if (preg_match('~(?:^|/)storage/('.self::DIRECTORY.'/[^/?#]+)$~', $coverUrl, $m)) {
            return $m[1];
        }

        return null;
    }

    /** URL absolut untuk ditampilkan (upload dibuat absolut dari APP_URL). */
    public static function displayUrl(?string $coverUrl): ?string
    {
        if ($coverUrl === null || $coverUrl === '') {
            return null;
        }
        $path = self::uploadedPath($coverUrl);
        if ($path !== null) {
            return url('/storage/'.$path);
        }

        return $coverUrl;
    }

    /**
     * Simpan file upload setelah memastikan isinya gambar asli
     * jpg/png/webp. Mengembalikan cover_url relatif yang disimpan.
     */
    public function store(UploadedFile $file): string
    {
        $info = @getimagesize($file->getRealPath());
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
        if (! isset(self::ALLOWED[$mime])) {
            throw ValidationException::withMessages([
                'cover' => 'File harus gambar asli JPG, PNG, atau WebP. SVG dan file lain tidak diterima.',
            ]);
        }
        [$width, $height] = [(int) $info[0], (int) $info[1]];
        if ($width < 200 || $height < 100 || $width > 6000 || $height > 6000) {
            throw ValidationException::withMessages([
                'cover' => 'Ukuran gambar sampul harus antara 200×100 dan 6000×6000 piksel.',
            ]);
        }

        $name = Str::random(40).'.'.self::ALLOWED[$mime];
        $file->storeAs(self::DIRECTORY, $name, 'public');

        return '/storage/'.self::DIRECTORY.'/'.$name;
    }

    /** Hapus file upload lama bila cover_url menunjuk file upload sendiri. */
    public function deleteUploaded(?string $coverUrl): void
    {
        $path = self::uploadedPath($coverUrl);
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
