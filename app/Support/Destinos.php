<?php

namespace App\Support;

/**
 * Imagen de cada destino (Puno, Lima, Arequipa, Cusco) para que ninguna tarjeta quede vacía.
 * Busca public/img/destinos/{destino}.jpg|jpeg|png|webp. Si subes una FOTO REAL con ese nombre
 * (puno.jpg, lima.jpg, arequipa.jpg), reemplaza automáticamente a la ilustración incluida.
 */
class Destinos
{
    private const CLAVES = ['puno', 'lima', 'arequipa', 'cusco'];

    /** 'Puno', 'Tour a Lima', 'Arequipa y Cañón del Colca'... -> 'puno' | 'lima' | 'arequipa' | 'cusco' | null */
    public static function clave(?string $texto): ?string
    {
        $t = mb_strtolower((string) $texto);
        $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        foreach (self::CLAVES as $c) {
            if ($t !== '' && preg_match('/\b'.$c.'\b/u', $t)) {
                return $c;
            }
        }

        return null;
    }

    /** URL de la imagen del destino, o null si no hay archivo. Las fotos reales (jpg/png) tienen prioridad sobre la ilustración (webp). */
    public static function imagen(?string ...$textos): ?string
    {
        foreach ($textos as $texto) {
            if ($c = self::clave($texto)) {
                return Media::img($c, 'img/destinos', ['jpg', 'jpeg', 'png', 'webp']);
            }
        }

        return null;
    }
}
