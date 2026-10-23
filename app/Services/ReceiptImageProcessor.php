<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Guarda la foto del comprobante de forma segura:
 * - La vuelve a generar como JPEG con GD. Eso descarta metadatos (ubicación GPS,
 *   datos del celular) y cualquier contenido escondido en el archivo original.
 * - La achica a un tamaño razonable para no llenar el disco.
 * - La guarda en el disco privado (storage/app/private), fuera de la carpeta
 *   pública: solo se puede ver desde el panel con sesión iniciada.
 */
class ReceiptImageProcessor
{
    public function store(UploadedFile $file): array
    {
        $original = file_get_contents($file->getRealPath());
        $hash = hash('sha256', $original);

        $image = @imagecreatefromstring($original);
        if ($image === false) {
            throw new RuntimeException('No se pudo leer la imagen.');
        }

        $image = $this->fixOrientation($image, $file->getRealPath());
        $image = $this->resize($image, (int) config('sorteo.foto_lado_max', 2000));

        ob_start();
        imagejpeg($image, null, 82);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        $path = 'receipts/'.now()->format('Y/m').'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        return ['path' => $path, 'hash' => $hash];
    }

    private function resize(\GdImage $image, int $max): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($longest <= $max) {
            return $this->flattenOnWhite($image, $width, $height, $width, $height);
        }

        $ratio = $max / $longest;

        return $this->flattenOnWhite($image, $width, $height, (int) round($width * $ratio), (int) round($height * $ratio));
    }

    /** Copia sobre fondo blanco (los PNG con transparencia quedan bien en JPEG). */
    private function flattenOnWhite(\GdImage $src, int $w, int $h, int $newW, int $newH): \GdImage
    {
        $dst = imagecreatetruecolor($newW, $newH);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($src);

        return $dst;
    }

    /** Las fotos de celular suelen venir giradas: se corrige según el dato EXIF. */
    private function fixOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }
        imagedestroy($image);

        return $rotated;
    }
}
