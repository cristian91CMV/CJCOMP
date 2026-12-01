<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ComprobanteService
{
    public function store(UploadedFile $file): string
    {
        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new \RuntimeException('No se pudo leer el archivo del comprobante.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $path = 'comprobantes/'.Str::uuid().'.'.$extension.'.enc';
        $stored = Storage::disk('local')->put($path, Crypt::encryptString($contents));

        if (!$stored) {
            throw new \RuntimeException('No se pudo guardar el comprobante cifrado.');
        }

        return $path;
    }

    public function decrypt(string $path): string
    {
        return Crypt::decryptString(Storage::disk('local')->get($path));
    }

    public function delete(string $path): void
    {
        Storage::disk('local')->delete($path);
    }
}
