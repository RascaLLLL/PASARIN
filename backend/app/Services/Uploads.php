<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class Uploads
{
    private array $written = [];
    private array $obsolete = [];

    public static function transaction(callable $write): mixed
    {
        $files = new self;
        try {
            $result = DB::transaction(fn () => $write($files));
        } catch (Throwable $error) {
            Storage::disk('local')->delete($files->written);
            throw $error;
        }

        Storage::disk('local')->delete($files->obsolete);

        return $result;
    }

    public function save(string $data, string $directory, string $field, bool $allowPdf = false): array
    {
        $invalid = fn () => ValidationException::withMessages([$field => 'Berkas harus berupa JPG, PNG, WebP, atau PDF untuk dokumen identitas.']);
        if (strlen($data) > 2800000 || ! preg_match('#\Adata:(image/(?:jpeg|png|webp)|application/pdf);base64,#', $data, $match)) {
            throw $invalid();
        }
        $bytes = base64_decode(substr($data, strlen($match[0])), true);
        if ($bytes === false || $bytes === '') {
            throw $invalid();
        }

        $type = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($type === 'application/pdf' && $allowPdf && str_starts_with($bytes, '%PDF-')) {
            $extensions[$type] = 'pdf';
        }
        $limit = $type === 'application/pdf' ? 1024 * 1024 : 2 * 1024 * 1024;
        if ($type !== $match[1] || ! isset($extensions[$type]) || strlen($bytes) > $limit) {
            throw $invalid();
        }
        if ($type !== 'application/pdf') {
            $dimensions = @getimagesizefromstring($bytes);
            if (! $dimensions || $dimensions[0] * $dimensions[1] > 16000000) {
                throw $invalid();
            }
        }

        $path = $directory.'/'.Str::uuid().'.'.$extensions[$type];
        abort_unless(Storage::disk('local')->put($path, $bytes), 500, 'Berkas belum dapat disimpan.');
        $this->written[] = $path;

        return ['path' => $path, 'type' => $type];
    }

    public function retire(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            $this->obsolete[] = $path;
        }
    }
}
