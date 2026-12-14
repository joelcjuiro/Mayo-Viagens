<?php

namespace App\Support;

/**
 * Protege lo que NO debe traducirse (nombres de lugares como Machu Picchu, Pisac, Moray…) antes de enviar un texto
 * a un traductor automático, y lo devuelve intacto después. También aplica un glosario con la forma correcta en cada
 * idioma (Valle Sagrado → Vale Sagrado / Sacred Valley).
 *
 * Funciona con marcas del tipo ZQ12Z que los traductores dejan tal cual. La lista se edita en config/traductor.php.
 */
class NombresPropios
{
    /** Nombres que nunca se traducen. */
    public static function fijos(): array
    {
        $lista = array_merge(self::BASE, (array) config('traductor.nombres_propios', []));
        $lista = array_values(array_unique(array_filter(array_map('trim', $lista))));
        usort($lista, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));   // primero los más largos

        return $lista;
    }

    /** Nombres con traducción establecida: [['es' => ..., 'pt' => ..., 'en' => ...], ...] */
    public static function glosario(): array
    {
        return array_merge(self::GLOSARIO, (array) config('traductor.glosario', []));
    }

    /**
     * @return array{0:string,1:array<string,string>}  [texto con marcas, mapa marca => texto final]
     */
    public static function proteger(string $texto, string $origen, string $destino, bool $heuristica = false, int &$n = 0): array
    {
        $mapa = [];
        $marca = function (string $valor) use (&$mapa, &$n) {
            $k = 'ZQ'.($n++).'Z';
            $mapa[$k] = $valor;

            return $k;
        };

        // 1) Glosario: se cambia por la forma del idioma destino
        $glos = array_filter(self::glosario(), fn ($g) => isset($g[$origen], $g[$destino]));
        usort($glos, fn ($a, $b) => mb_strlen($b[$origen]) <=> mb_strlen($a[$origen]));
        foreach ($glos as $g) {
            $texto = preg_replace_callback('/(?<![\p{L}\p{N}])'.preg_quote($g[$origen], '/').'(?![\p{L}\p{N}])/u', fn () => $marca($g[$destino]), $texto);
        }

        // 2) Nombres que no se traducen
        foreach (self::fijos() as $nombre) {
            $texto = preg_replace_callback('/(?<![\p{L}\p{N}])'.preg_quote($nombre, '/').'(?![\p{L}\p{N}])/iu', fn ($m) => $marca($m[0]), $texto);
        }

        // 3) Otras palabras con mayúscula en medio de una frase (solo en textos largos, no en títulos)
        if ($heuristica && $origen !== 'en') {
            $palabras = preg_split('/\s+/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $mayus = 0;
            foreach ($palabras as $p) {
                if (preg_match('/^\p{Lu}/u', $p)) {
                    $mayus++;
                }
            }
            if (count($palabras) >= 4 && $mayus / count($palabras) <= 0.4) {
                $texto = preg_replace_callback("/(?<=\\p{Ll} )(?!ZQ\\d)(\\p{Lu}[\\p{L}'’]{2,})/u", fn ($m) => $marca($m[1]), $texto);
            }
        }

        return [$texto, $mapa];
    }

    /** Devuelve las marcas a su texto, aunque el traductor las haya puesto en minúscula o con espacios. */
    public static function restaurar(string $texto, array $mapa): string
    {
        $texto = preg_replace_callback('/Z\s*Q\s*(\d+)\s*Z/i', fn ($m) => $mapa['ZQ'.$m[1].'Z'] ?? $m[0], $texto);

        return self::limpiarEspacios($texto);
    }

    /** ¿Quedaron todas las marcas en la traducción? */
    public static function completo(string $traducido, array $mapa): bool
    {
        foreach (array_keys($mapa) as $k) {
            $num = substr($k, 2, -1);
            if (! preg_match('/Z\s*Q\s*'.$num.'\s*Z/i', $traducido)) {
                return false;
            }
        }

        return true;
    }

    public static function limpiarEspacios(string $t): string
    {
        $t = preg_replace('/[ \t]{2,}/u', ' ', $t);
        $t = preg_replace('/\s+([,.;:!?%)])/u', '$1', $t);

        return trim($t);
    }

    private const BASE = [
        'Machu Picchu', 'Machupicchu', 'Huayna Picchu', 'Wayna Picchu', 'Cusco', 'Cuzco', 'Qosqo', 'Qorikancha', 'Koricancha', 'Coricancha',
        'Sacsayhuamán', 'Sacsayhuaman', 'Saqsaywaman', 'Ollantaytambo', 'Pisac', 'Písac', 'Moray', 'Maras', 'Chinchero', 'Chinchaypujio',
        'Tambomachay', 'Puca Pucara', 'Puka Pukara', "Q'enqo", 'Qenqo', 'Urubamba', 'Calca', 'Yucay', 'Lamay', 'Aguas Calientes', 'Machu Picchu Pueblo',
        'Salkantay', 'Humantay', 'Vinicunca', 'Ausangate', 'Tipón', 'Pikillacta', 'Raqchi', 'Andahuaylillas', 'Huchuy Qosqo', 'Ccorao',
        'Plaza de Armas', 'Plaza Regocijo', 'San Blas', 'San Pedro', 'Hatun Rumiyoc', 'Hatunrumiyoc', 'Inti Raymi', 'Pachacútec', 'Pachacuti',
        'Salineras de Maras', 'Mayo Viagens', 'Hiram Bingham', 'PeruRail', 'Inca Rail', 'IncaRail', 'Vistadome',
    ];

    private const GLOSARIO = [
        ['es' => 'Valle Sagrado de los Incas', 'pt' => 'Vale Sagrado dos Incas', 'en' => 'Sacred Valley of the Incas'],
        ['es' => 'Valle Sagrado', 'pt' => 'Vale Sagrado', 'en' => 'Sacred Valley'],
        ['es' => 'Montaña de Colores', 'pt' => 'Montanha das Cores', 'en' => 'Rainbow Mountain'],
        ['es' => 'Montaña de 7 Colores', 'pt' => 'Montanha de 7 Cores', 'en' => 'Rainbow Mountain'],
        ['es' => 'Camino Inca', 'pt' => 'Trilha Inca', 'en' => 'Inca Trail'],
        ['es' => 'Ciudadela Inca', 'pt' => 'Cidadela Inca', 'en' => 'Inca Citadel'],
        ['es' => 'Perú', 'pt' => 'Peru', 'en' => 'Peru'],
    ];
}
