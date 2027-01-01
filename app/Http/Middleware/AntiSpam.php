<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class AntiSpam
{
    private const SEGUNDOS_MINIMOS = 3;

    public function handle(Request $request, Closure $next)
    {
        // 1) Campo trampa: las personas no lo ven; si viene lleno es un robot.
        //    Se le hace creer que se envió y no se guarda nada.
        if (filled($request->input('web'))) {
            Log::info('Spam bloqueado (campo trampa)', ['ip' => $request->ip(), 'ruta' => $request->path()]);

            return back()->with('success', 'Gracias por escribirnos. Hemos recibido tu mensaje.');
        }

        // 2) Tiempo: el formulario debe haber salido de nuestra web y tardar unos segundos en llenarse.
        try {
            $inicio = (int) Crypt::decryptString((string) $request->input('form_inicio'));
        } catch (\Throwable $e) {
            $inicio = 0;
        }
        if ($inicio === 0 || time() - $inicio < self::SEGUNDOS_MINIMOS) {
            return $this->rechazar('No pudimos enviar el formulario. Espera unos segundos e inténtalo otra vez.');
        }

        // 3) Sin enlaces: el spam casi siempre los trae.
        foreach (['nombre', 'asunto', 'mensaje', 'telefono'] as $campo) {
            $valor = $request->input($campo);
            if (is_string($valor) && preg_match('~https?://|www\.|\[url|<a\s~i', $valor)) {
                return $this->rechazar('Por seguridad no se permiten enlaces. Quítalos y vuelve a enviar.');
            }
        }

        return $next($request);
    }

    private function rechazar(string $texto)
    {
        return back()->withInput()->withErrors(['antispam' => $texto]);
    }
}
