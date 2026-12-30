<?php

namespace App\Support;

/** Redes sociales de la empresa: una sola fuente para header, footer y panel. config/social.php manda sobre config/mayo.php. */
class Redes
{
    /** Dominios válidos de cada red (para detectar un enlace mal puesto). */
    private const DOMINIOS = [
        'facebook' => ['facebook.com', 'fb.com', 'fb.me'],
        'instagram' => ['instagram.com'],
        'tiktok' => ['tiktok.com'],
        'youtube' => ['youtube.com', 'youtu.be'],
        'tripadvisor' => ['tripadvisor.com', 'tripadvisor.pe', 'tripadvisor.com.pe'],
    ];

    /** @return array<string,string> red => enlace (solo las que tienen enlace) */
    public static function todas(): array
    {
        return array_filter(array_merge(array_filter((array) config('mayo.social')), array_filter((array) config('social', []))));
    }

    /** Cada red con su enlace y si parece correcto (https y del dominio de esa red). */
    public static function revisar(): array
    {
        $out = [];
        foreach (self::todas() as $red => $url) {
            $host = preg_replace('/^www\./', '', strtolower((string) parse_url((string) $url, PHP_URL_HOST)));
            $ok = false;
            foreach (self::DOMINIOS[$red] ?? [] as $d) {
                if ($host === $d || str_ends_with($host, '.'.$d)) {
                    $ok = true;
                }
            }
            $out[] = ['red' => $red, 'url' => (string) $url, 'ok' => $ok && str_starts_with((string) $url, 'https://')];
        }

        return $out;
    }
}
