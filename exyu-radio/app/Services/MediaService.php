<?php

namespace App\Services;

use App\Models\Media;
use App\Support\SecurityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Secure uploads: extension + real MIME (finfo) whitelist, size limit, random file names,
 * images are re-encoded with GD (strips EXIF/embedded payloads) and resized into variants.
 */
class MediaService
{
    public const VARIANTS = ['thumb' => 320, 'small' => 480, 'medium' => 960, 'large' => 1600];

    public function store(UploadedFile $file, ?string $folder = null, ?int $userId = null): Media
    {
        $cfg = config('exyu.upload');
        $ext = Str::lower($file->getClientOriginalExtension());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) ?: '';
        $allowedMimes = array_merge($cfg['image_mimes'], $cfg['document_mimes']);

        if (! in_array($ext, $cfg['extensions'], true) || ! in_array($mime, $allowedMimes, true)) {
            SecurityLogger::log('upload_rejected', 'warning', $userId, meta: ['name' => $file->getClientOriginalName(), 'mime' => $mime]);
            throw ValidationException::withMessages(['file' => 'Tip fajla nije dozvoljen ('.$mime.').']);
        }
        if ($file->getSize() > $cfg['max_kb'] * 1024) {
            throw ValidationException::withMessages(['file' => 'Fajl je veći od '.$cfg['max_kb'].' KB.']);
        }

        $dir = 'media/'.date('Y/m');
        $base = Str::lower(Str::random(8)).'-'.Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 60, '');
        $disk = Storage::disk('uploads');
        $width = $height = null;
        $variants = [];

        if (str_starts_with($mime, 'image/')) {
            $info = @getimagesize($file->getRealPath());
            if (! $info) {
                SecurityLogger::log('upload_rejected', 'warning', $userId, meta: ['name' => $file->getClientOriginalName(), 'reason' => 'not an image']);
                throw ValidationException::withMessages(['file' => 'Fajl nije ispravna slika.']);
            }
            [$width, $height] = $info;
            $outExt = $mime === 'image/gif' ? 'gif' : ($mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg'));
            $path = "$dir/$base.$outExt";

            if ($mime === 'image/gif' || ! function_exists('imagecreatetruecolor')) {
                $disk->putFileAs($dir, $file, "$base.$outExt");
            } else {
                $img = $this->load($file->getRealPath(), $mime);
                $img = $this->resize($img, $cfg['max_dimension']);
                $width = imagesx($img);
                $height = imagesy($img);
                $disk->put($path, $this->encode($img, $outExt));
                foreach (self::VARIANTS as $name => $max) {
                    if ($width > $max || $name === 'thumb') {
                        $v = $this->resize($img, $max, true);
                        $vExt = function_exists('imagewebp') ? 'webp' : 'jpg';
                        $vPath = "$dir/$base-$name.$vExt";
                        $disk->put($vPath, $this->encode($v, $vExt));
                        $variants[$name] = $vPath;
                        if ($v !== $img) {
                            imagedestroy($v);
                        }
                    }
                }
                imagedestroy($img);
            }
        } else {
            $outExt = $ext;
            $path = "$dir/$base.$outExt";
            $disk->putFileAs($dir, $file, "$base.$outExt");
        }

        try {
            return Media::create([
            'disk' => 'uploads',
            'path' => $path,
            'filename' => basename($path),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $mime,
            'extension' => $outExt,
            'size' => $disk->size($path),
            'width' => $width,
            'height' => $height,
            'folder' => $folder ? Str::limit(Str::slug($folder), 100, '') : null,
            'variants' => $variants ?: null,
            'uploaded_by' => $userId,
            ]);
        } catch (\Throwable $e) {
            // 2.5.0: never leave orphan files on disk when the database record cannot be saved.
            $disk->delete(array_merge([$path], array_values($variants)));
            throw $e;
        }
    }

    /**
     * Stores downloaded image bytes (2.6.0, AI photos) through the same checks as an upload:
     * real MIME check, size limit, GD re-encode and WebP variants.
     */
    public function storeFromString(string $bytes, string $name, ?string $folder = null, ?int $userId = null): Media
    {
        $tmp = tempnam(sys_get_temp_dir(), 'exyu-img');
        file_put_contents($tmp, $bytes);
        try {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
            if (! $ext) {
                throw ValidationException::withMessages(['file' => 'Tip fajla nije dozvoljen ('.$mime.').']);
            }

            return $this->store(new UploadedFile($tmp, Str::limit(Str::slug($name) ?: 'foto', 60, '').'.'.$ext, $mime, null, true), $folder, $userId);
        } finally {
            @unlink($tmp);
        }
    }

    public function delete(Media $media): void
    {
        $disk = Storage::disk($media->disk);
        $disk->delete(array_merge([$media->path], array_values($media->variants ?? [])));
        $media->delete();
    }

    private function load(string $path, string $mime): \GdImage
    {
        $img = match ($mime) {
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => @imagecreatefromjpeg($path),
        };
        if (! $img) {
            throw ValidationException::withMessages(['file' => 'Slika ne može da se obradi.']);
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $angle = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
            if ($angle) {
                $img = imagerotate($img, $angle, 0);
            }
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);

        return $img;
    }

    private function resize(\GdImage $img, int $max, bool $copy = false): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w <= $max && $h <= $max) {
            if (! $copy) {
                return $img;
            }
            $max = max($w, $h);
        }
        $ratio = min($max / $w, $max / $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        if (! $copy) {
            imagedestroy($img);
        }

        return $dst;
    }

    private function encode(\GdImage $img, string $ext): string
    {
        ob_start();
        match ($ext) {
            'png' => imagepng($img, null, 7),
            'webp' => imagewebp($img, null, 82),
            default => imagejpeg($img, null, 85),
        };

        return (string) ob_get_clean();
    }
}
