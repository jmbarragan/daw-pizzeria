<?php

/** Preparación y almacenamiento de fotografías de productos. */

namespace App\Servicios;

use App\Models\Producto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Genera las dos copias WebP de cada fotografía del catálogo. */
class Fotografias
{
    /**
     * Asocia al producto una fotografía con su crédito, conservándola si solo se edita el precio.
     *
     * @param  Producto  $producto  Producto de la carta.
     * @param  UploadedFile|null  $archivo  Fotografía nueva si se ha seleccionado.
     * @param  string|null  $credito  Autoría y licencia.
     * @return void
     *
     * @throws ValidationException si el archivo no contiene una imagen legible
     * @throws RuntimeException si no se puede guardar en WebP
     */
    public static function asociar(Producto $producto, ?UploadedFile $archivo, ?string $credito): void
    {
        if (! $archivo) {
            if ($producto->fotografia && $credito) {
                $producto->credito_fotografia = $credito;
                $producto->save();
            }

            return;
        }
        $contenido = $archivo->get();
        $original = imagecreatefromstring($contenido);
        if ($original === false) {
            throw ValidationException::withMessages(['fotografia' => 'La imagen no se puede abrir.']);
        }
        $huella = hash('sha256', $contenido);
        foreach ([320, 640] as $ancho) {
            $copia = imagescale($original, min($ancho, imagesx($original)));
            if (! $copia) {
                throw new RuntimeException('No se ha podido reducir la fotografía.');
            }
            ob_start();
            try {
                $convertida = imagewebp($copia, null, 82);
                $datos = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if (! $convertida || ! $datos || ! Storage::disk('local')->put("fotos/{$huella}-{$ancho}.webp", $datos)) {
                throw new RuntimeException('No se ha podido guardar la fotografía.');
            }
        }
        $producto->fotografia = $huella;
        $producto->credito_fotografia = $credito;
        $producto->save();
    }
}
