<?php

namespace App\Support;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Traducción automática. Funciona SIN configurar nada (traductor gratuito) y mejora si pones una clave:
 *   1) OPENAI_API_KEY=sk-...                         → ChatGPT (la mejor calidad; ver TRADUCTOR-CHATGPT.md)
 *   2) TRADUCTOR_PROVIDER=deepl|google + TRADUCTOR_KEY → DeepL o Google Cloud
 *   3) nada                                          → gratuito (Google gratuito, con respaldo en MyMemory)
 * En todos los casos los nombres propios (Machu Picchu, Pisac, Moray…) se conservan: ver NombresPropios.
 */
class Traductor
{
    public const IDIOMAS = ['pt', 'es', 'en'];

    /** 'openai' si hay clave de OpenAI; 'deepl'/'google' si hay TRADUCTOR_KEY; si no, 'gratis'. */
    public static function proveedor(): string
    {
        if (filled(config('traductor.openai_key'))) {
            return 'openai';
        }
        if (filled(self::clave())) {
            return (string) (config('traductor.provider') ?: config('services.traductor.provider') ?: 'deepl');
        }

        return 'gratis';
    }

    private static function clave(): string
    {
        return (string) (config('traductor.key') ?: config('services.traductor.key'));
    }

    /** Siempre hay traductor: sin claves se usa el gratuito. */
    public static function disponible(): bool
    {
        return true;
    }

    public static function nombreProveedor(): string
    {
        return ['openai' => 'ChatGPT', 'deepl' => 'DeepL', 'google' => 'Google Translate', 'gratis' => 'traductor gratuito'][self::proveedor()] ?? 'traductor';
    }

    /**
     * @param  array<string,string>  $textos  [id => texto]
     * @param  string[]  $destinos  ej: ['pt','en']
     * @return array<string,array<string,string>>  [id => [idioma => traducción]]
     */
    public static function traducir(array $textos, string $origen, array $destinos): array
    {
        $destinos = array_values(array_filter(array_unique($destinos), fn ($d) => $d !== $origen && in_array($d, self::IDIOMAS, true)));
        $proveedor = self::proveedor();
        if ($proveedor === 'openai') {
            return self::openai($textos, $origen, $destinos);
        }
        if ($proveedor === 'gratis') {
            return self::gratis($textos, $origen, $destinos);
        }

        $ids = array_keys($textos);
        $resultado = array_fill_keys($ids, []);

        foreach ($destinos as $destino) {
            foreach (array_chunk($ids, 40) as $grupo) {
                // Los nombres propios se esconden antes de enviar y se devuelven intactos
                $lote = [];
                $mapas = [];
                foreach ($grupo as $i => $id) {
                    [$lote[$i], $mapas[$i]] = NombresPropios::proteger((string) $textos[$id], $origen, $destino, false);
                }
                $traducidos = $proveedor === 'google'
                    ? self::google($lote, $origen, $destino)
                    : self::deepl($lote, $origen, $destino);

                foreach ($grupo as $i => $id) {
                    $t = (string) ($traducidos[$i] ?? '');
                    $resultado[$id][$destino] = $t === '' ? '' : NombresPropios::restaurar($t, $mapas[$i]);
                }
            }
        }

        return $resultado;
    }

    private static function deepl(array $lote, string $origen, string $destino): array
    {
        $key = self::clave();
        $base = str_ends_with($key, ':fx') ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
        $codigos = ['es' => 'ES', 'en' => 'EN-US', 'pt' => 'PT-BR'];

        $resp = Http::timeout(40)
            ->withHeaders(['Authorization' => 'DeepL-Auth-Key '.$key])
            ->asJson()
            ->post($base.'/v2/translate', [
                'text' => array_values($lote),
                'source_lang' => strtoupper($origen),
                'target_lang' => $codigos[$destino],
                'preserve_formatting' => true,
            ]);

        if ($resp->failed()) {
            throw new \RuntimeException('DeepL respondió con error '.$resp->status().($resp->status() === 403 ? ' (revisa tu clave TRADUCTOR_KEY)' : '').'.');
        }

        return array_map(fn ($t) => $t['text'] ?? '', $resp->json('translations', []));
    }

    private static function google(array $lote, string $origen, string $destino): array
    {
        $resp = Http::timeout(40)->asJson()->post(
            'https://translation.googleapis.com/language/translate/v2?key='.urlencode(self::clave()),
            ['q' => array_values($lote), 'source' => $origen, 'target' => $destino, 'format' => 'text']
        );

        if ($resp->failed()) {
            throw new \RuntimeException('Google Translate respondió con error '.$resp->status().' (revisa tu clave TRADUCTOR_KEY).');
        }

        return array_map(fn ($t) => html_entity_decode($t['translatedText'] ?? '', ENT_QUOTES | ENT_HTML5), $resp->json('data.translations', []));
    }

    // ------------------------------------------------------------------ Traductor gratuito (sin clave)

    private static function esTitulo(string $id): bool
    {
        return (bool) preg_match('/^(nombre|duracion)$|^(inc|noinc):|:(titulo|etiqueta)$/', $id);
    }

    /** Parte una línea en trozos de texto (se traducen) y marcadores de formato/enlaces (no se tocan). */
    private static function piezas(string $c): array
    {
        $out = [];
        $pos = 0;
        if (preg_match_all('/\[([^\]]*)\]\(([^)]*)\)|https?:\/\/[^\s)]+|\*\*|\*|__/u', $c, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($mm as $m) {
                [$txt, $off] = $m[0];
                if ($off > $pos) {
                    $out[] = ['t', substr($c, $pos, $off - $pos)];
                }
                if (isset($m[1]) && $txt[0] === '[') {
                    $out[] = ['m', '['];
                    $out[] = ['t', $m[1][0]];
                    $out[] = ['m', '](' . $m[2][0] . ')'];
                } else {
                    $out[] = ['m', $txt];
                }
                $pos = $off + strlen($txt);
            }
        }
        if ($pos < strlen($c)) {
            $out[] = ['t', substr($c, $pos)];
        }

        return $out;
    }

    /**
     * Traduce sin clave: Google gratuito y, si falla, MyMemory. Conserva el formato (**negritas**, listas, títulos, enlaces)
     * y los nombres propios. Ojo: son servicios gratuitos y no oficiales; para uso intensivo conviene ChatGPT o DeepL.
     *
     * @param  array<string,string>  $textos
     * @param  string[]  $destinos
     * @return array<string,array<string,string>>
     */
    /** Momento límite de esta petición (así nunca se espera minutos: el hosting corta a los ~60 s). */
    private static float $limite = 0.0;
    /** Fallos seguidos de cada servicio gratuito; con 2 se deja de insistir en esa petición. */
    private static array $caidos = ['google' => 0, 'mymemory' => 0];

    /** Antes de cada consulta externa: ¿queda tiempo y el servicio no está caído? */
    private static function permitir(string $servicio): void
    {
        if (self::$limite > 0 && microtime(true) > self::$limite) {
            throw new \RuntimeException('se agotó el tiempo de esta parte');
        }
        if ((self::$caidos[$servicio] ?? 0) >= 2) {
            throw new \RuntimeException($servicio === 'google' ? 'Google gratuito no responde desde este servidor' : 'MyMemory no responde');
        }
    }

    private static function gratis(array $textos, string $origen, array $destinos): array
    {
        @set_time_limit(60);
        self::$limite = microtime(true) + 24;
        self::$caidos = ['google' => 0, 'mymemory' => 0];
        $resultado = array_fill_keys(array_keys($textos), []);
        $ultimoError = null;
        $conTexto = 0;

        foreach ($destinos as $destino) {
            $n = 0;
            $unidades = [];
            $plan = [];

            foreach ($textos as $id => $texto) {
                $titulo = self::esTitulo((string) $id);
                $lineas = [];
                foreach (preg_split('/\R/u', (string) $texto) ?: [] as $linea) {
                    preg_match('/^(\s*(?:>\s?)*(?:#{1,6}\s+|[-*+•]\s+|\d+[.)]\s+)?)/u', $linea, $pm);
                    $prefijo = $pm[1] ?? '';
                    $cuerpo = (string) mb_substr($linea, mb_strlen($prefijo));
                    $partes = [];
                    foreach (self::piezas($cuerpo) as [$tipo, $v]) {
                        if ($tipo === 'm' || ! preg_match('/\p{L}/u', $v)) {
                            $partes[] = ['raw' => $v];

                            continue;
                        }
                        preg_match('/^\s*/u', $v, $a);
                        preg_match('/\s*$/u', $v, $z);
                        $core = trim($v);
                        [$prot, $mapa] = NombresPropios::proteger($core, $origen, $destino, ! $titulo, $n);
                        $unidades[] = ['prot' => $prot, 'mapa' => $mapa, 'orig' => $core, 'salida' => null];
                        $partes[] = ['u' => count($unidades) - 1, 'lead' => $a[0], 'trail' => $z[0]];
                    }
                    $lineas[] = ['prefijo' => $prefijo, 'partes' => $partes];
                }
                $plan[$id] = $lineas;
            }

            try {
                self::traducirUnidades($unidades, $origen, $destino);
            } catch (\Throwable $e) {
                $ultimoError = $e->getMessage();

                continue;   // este idioma no se pudo; se sigue con el otro
            }

            foreach ($plan as $id => $lineas) {
                $out = [];
                $completo = true;
                foreach ($lineas as $l) {
                    $txt = $l['prefijo'];
                    foreach ($l['partes'] as $p) {
                        if (isset($p['raw'])) {
                            $txt .= $p['raw'];
                        } else {
                            $u = $unidades[$p['u']];
                            if ($u['salida'] === null) {
                                $completo = false;
                            }
                            $txt .= $p['lead'].($u['salida'] ?? $u['orig']).$p['trail'];
                        }
                    }
                    $out[] = $txt;
                }
                if ($completo) {
                    $resultado[$id][$destino] = implode("\n", $out);
                    $conTexto++;
                }
            }
        }

        if ($conTexto === 0) {
            throw new \RuntimeException('Los traductores gratuitos no respondieron'.($ultimoError ? ' ('.$ultimoError.')' : '').'. Inténtalo en un minuto, o conecta ChatGPT con OPENAI_API_KEY (ver TRADUCTOR-CHATGPT.md).');
        }

        return $resultado;
    }

    /** Traduce las unidades por lotes (una línea por unidad) y repara las que vuelvan incompletas. */
    private static function traducirUnidades(array &$unidades, string $origen, string $destino): void
    {
        $lote = [];
        $peso = 0;
        $vaciar = function () use (&$lote, &$peso, &$unidades, $origen, $destino) {
            if (! $lote) {
                return;
            }
            $q = implode("\n", array_map(fn ($i) => $unidades[$i]['prot'], $lote));
            $porLinea = false;
            try {
                $salida = explode("\n", rtrim(self::gtx($q, $origen, $destino), "\n"));
                $porLinea = count($salida) !== count($lote);
            } catch (\Throwable $e) {
                $porLinea = true;
            }
            foreach ($lote as $k => $i) {
                $t = $porLinea ? null : $salida[$k];
                if ($t === null || ! NombresPropios::completo($t, $unidades[$i]['mapa'])) {
                    // repetir esta línea sola (Google, o MyMemory si Google falla)
                    try {
                        $t = self::lineaGratis($unidades[$i]['prot'], $origen, $destino);
                    } catch (\Throwable $e) {
                        $t = null;
                    }
                }
                if ($t !== null && NombresPropios::completo($t, $unidades[$i]['mapa'])) {
                    $unidades[$i]['salida'] = NombresPropios::restaurar($t, $unidades[$i]['mapa']);
                }
            }
            $lote = [];
            $peso = 0;
        };

        foreach ($unidades as $i => $u) {
            $len = mb_strlen($u['prot']);
            if ($lote && ($peso + $len > 1400 || count($lote) >= 40)) {
                $vaciar();
            }
            $lote[] = $i;
            $peso += $len;
        }
        $vaciar();

        $alguna = false;
        foreach ($unidades as $u) {
            if ($u['salida'] !== null) {
                $alguna = true;
                break;
            }
        }
        if ($unidades && ! $alguna) {
            throw new \RuntimeException('sin respuesta de Google ni de MyMemory');
        }
    }

    private static function lineaGratis(string $q, string $origen, string $destino): string
    {
        try {
            return self::gtx($q, $origen, $destino);
        } catch (\Throwable $e) {
            return self::mymemory($q, $origen, $destino);
        }
    }

    /** Google Translate (punto de acceso gratuito). */
    private static function gtx(string $q, string $sl, string $tl): string
    {
        self::permitir('google');
        try {
            $r = Http::connectTimeout(4)->timeout(9)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; MayoViagens/1.0)'])
                ->get('https://translate.googleapis.com/translate_a/single', ['client' => 'gtx', 'sl' => $sl, 'tl' => $tl, 'dt' => 't', 'q' => $q]);
        } catch (\Throwable $e) {
            self::$caidos['google']++;
            throw new \RuntimeException('Google gratuito no respondió a tiempo');
        }
        if ($r->failed()) {
            self::$caidos['google']++;
            throw new \RuntimeException('Google gratuito respondió '.$r->status());
        }
        $j = $r->json();
        if (! is_array($j) || ! isset($j[0]) || ! is_array($j[0])) {
            self::$caidos['google']++;
            throw new \RuntimeException('Google gratuito respondió en un formato inesperado');
        }
        self::$caidos['google'] = 0;
        $out = '';
        foreach ($j[0] as $seg) {
            if (is_array($seg) && isset($seg[0]) && is_string($seg[0])) {
                $out .= $seg[0];
            }
        }
        if (trim($out) === '') {
            throw new \RuntimeException('Google gratuito devolvió un texto vacío');
        }

        return $out;
    }

    /** MyMemory (respaldo gratuito; límite de ~450 caracteres por consulta). */
    private static function mymemory(string $q, string $sl, string $tl): string
    {
        $partes = [];
        $actual = '';
        foreach (preg_split('/(?<=[.!?])\s+/u', $q) ?: [$q] as $frase) {
            while (mb_strlen($frase) > 450) {
                $partes[] = mb_substr($frase, 0, 450);
                $frase = mb_substr($frase, 450);
            }
            if ($actual !== '' && mb_strlen($actual) + mb_strlen($frase) + 1 > 450) {
                $partes[] = $actual;
                $actual = '';
            }
            $actual = $actual === '' ? $frase : $actual.' '.$frase;
        }
        if ($actual !== '') {
            $partes[] = $actual;
        }

        $out = [];
        foreach ($partes as $p) {
            self::permitir('mymemory');
            try {
                $r = Http::connectTimeout(4)->timeout(9)->get('https://api.mymemory.translated.net/get', ['q' => $p, 'langpair' => $sl.'|'.$tl]);
            } catch (\Throwable $e) {
                self::$caidos['mymemory']++;
                throw new \RuntimeException('MyMemory no respondió a tiempo');
            }
            $t = $r->json('responseData.translatedText');
            if ($r->failed() || ! is_string($t) || (int) $r->json('responseStatus') !== 200 || str_contains($t, 'MYMEMORY WARNING')) {
                self::$caidos['mymemory']++;
                throw new \RuntimeException('MyMemory no pudo traducir (límite diario o sin conexión)');
            }
            self::$caidos['mymemory'] = 0;
            $out[] = html_entity_decode($t, ENT_QUOTES | ENT_HTML5);
        }

        return implode(' ', $out);
    }

    // ------------------------------------------------------------------ ChatGPT (OpenAI)

    private const NOMBRES = ['es' => 'Spanish (neutral Latin American)', 'pt' => 'Portuguese (Brazil)', 'en' => 'English (US)'];

    /**
     * Traduce con ChatGPT SOLO a los idiomas pedidos. Una petición por idioma y grupo de textos, en paralelo.
     *
     * @param  array<string,string>  $textos
     * @param  string[]  $destinos
     * @return array<string,array<string,string>>
     */
    private static function openai(array $textos, string $origen, array $destinos): array
    {
        $resultado = array_fill_keys(array_keys($textos), []);
        if (! $textos || ! $destinos) {
            return $resultado;
        }

        // Grupos de unos 6000 caracteres para que la respuesta quepa y sea rápida
        $grupos = [];
        $actual = [];
        $peso = 0;
        foreach ($textos as $id => $texto) {
            $len = mb_strlen($texto);
            if ($actual && ($peso + $len > 6000 || count($actual) >= 30)) {
                $grupos[] = $actual;
                $actual = [];
                $peso = 0;
            }
            $actual[$id] = $texto;
            $peso += $len;
        }
        if ($actual) {
            $grupos[] = $actual;
        }

        $peticiones = [];
        foreach ($destinos as $destino) {
            foreach ($grupos as $g => $grupo) {
                $peticiones["$destino|$g"] = [
                    'model' => (string) config('traductor.openai_model', 'gpt-4o-mini'),
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => self::instrucciones($origen, $destino)],
                        ['role' => 'user', 'content' => json_encode(['items' => $grupo], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
                    ],
                ];
            }
        }

        $key = (string) config('traductor.openai_key');
        $respuestas = Http::pool(function (Pool $pool) use ($peticiones, $key) {
            foreach ($peticiones as $clave => $cuerpo) {
                $pool->as((string) $clave)->withToken($key)->acceptJson()->timeout(110)
                    ->post('https://api.openai.com/v1/chat/completions', $cuerpo);
            }
        });

        $fallos = 0;
        foreach ($peticiones as $clave => $_) {
            [$destino, $g] = explode('|', (string) $clave);
            $resp = $respuestas[$clave] ?? null;

            if (! $resp instanceof Response) {
                throw new \RuntimeException('No se pudo conectar con OpenAI. Revisa la conexión del servidor e inténtalo de nuevo.');
            }
            if ($resp->failed()) {
                throw new \RuntimeException(self::errorOpenai($resp));
            }

            $json = json_decode((string) $resp->json('choices.0.message.content'), true);
            if (! is_array($json)) {
                $fallos++;

                continue;
            }
            // El modelo a veces devuelve {"items": {...}}; se acepta de ambas formas
            $mapa = isset($json['items']) && is_array($json['items']) ? $json['items'] : $json;
            foreach (array_keys($grupos[(int) $g]) as $id) {
                $t = $mapa[$id] ?? null;
                if (is_string($t) && trim($t) !== '') {
                    $resultado[$id][$destino] = $t;
                }
            }
        }

        $hay = false;
        foreach ($resultado as $r) {
            if ($r) {
                $hay = true;
                break;
            }
        }
        if (! $hay) {
            throw new \RuntimeException('ChatGPT no devolvió traducciones'.($fallos ? ' en el formato esperado' : '').'. Inténtalo otra vez.');
        }

        return $resultado;
    }

    private static function instrucciones(string $origen, string $destino): string
    {
        $de = self::NOMBRES[$origen] ?? $origen;
        $a = self::NOMBRES[$destino] ?? $destino;

        return "You are a professional travel-industry translator for a local tour agency in Cusco, Peru (Machu Picchu, Sacred Valley).\n"
            ."Translate from {$de} into {$a} — ONLY into {$a}, never into any other language.\n"
            ."The user message is a JSON object {\"items\": {\"<id>\": \"<text>\", ...}}.\n"
            ."Rules:\n"
            ."1. Keep the Markdown formatting exactly: **bold**, *italic*, ## headings, - and 1. lists, > quotes, [text](url) links, and every line break.\n"
            ."2. Do not translate proper names of places, archaeological sites, brands or people (Machu Picchu, Qorikancha, Sacsayhuamán, Ollantaytambo, Pisac, Moray...) unless the target language has an established form.\n"
            ."3. Keep numbers, prices, times, currencies and URLs unchanged.\n"
            ."4. Do not add, remove, summarize or explain anything. Warm, natural, professional tone for travelers.\n"
            ."5. Reply ONLY with one JSON object {\"<id>\": \"<translated text>\"} using exactly the same ids you received.\n"
            ."6. NEVER translate or alter these names (copy them exactly): ".implode(', ', NombresPropios::fijos()).".\n"
            .self::glosarioPrompt($origen, $destino);
    }

    private static function glosarioPrompt(string $origen, string $destino): string
    {
        $pares = [];
        foreach (NombresPropios::glosario() as $g) {
            if (isset($g[$origen], $g[$destino])) {
                $pares[] = '"'.$g[$origen].'" => "'.$g[$destino].'"';
            }
        }

        return $pares ? '7. Use these fixed translations: '.implode('; ', $pares).'.' : '';
    }

    private static function errorOpenai(Response $r): string
    {
        $msg = (string) $r->json('error.message');

        return match ($r->status()) {
            401 => 'OpenAI rechazó la clave. Revisa OPENAI_API_KEY en el .env (debe empezar con sk-).',
            429 => 'OpenAI dice que no hay saldo o llegaste al límite. Revisa tu saldo en platform.openai.com → Billing, o espera un minuto.',
            404 => 'OpenAI no encontró el modelo "'.config('traductor.openai_model').'". Revisa OPENAI_MODEL en el .env.',
            default => 'OpenAI respondió con error '.$r->status().($msg !== '' ? ': '.$msg : '').'.',
        };
    }
}
