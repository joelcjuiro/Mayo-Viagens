<?php

namespace App\Http\Controllers;

use App\Support\Traductor;
use Illuminate\Http\Request;

class TraduccionController extends Controller
{
    public function traducir(Request $request)
    {
        $datos = $request->validate([
            'source' => ['required', 'in:pt,es,en'],
            'targets' => ['nullable', 'array', 'max:3'],          // idiomas a los que traducir (si no se envía: todos los que faltan)
            'targets.*' => ['in:pt,es,en'],
            'items' => ['required', 'array', 'min:1', 'max:300'],
            'items.*.id' => ['required', 'string', 'max:80'],
            'items.*.text' => ['required', 'string', 'max:10000'],
        ]);

        $textos = [];
        foreach ($datos['items'] as $it) {
            $textos[$it['id']] = $it['text'];
        }

        try {
            @set_time_limit(180);
            $pedidos = $datos['targets'] ?? Traductor::IDIOMAS;
            $destinos = array_values(array_diff(array_unique($pedidos), [$datos['source']]));
            if (! $destinos) {
                return response()->json(['ok' => false, 'message' => 'Elige un idioma distinto al idioma en que escribiste el tour.'], 422);
            }

            return response()->json(['ok' => true, 'traducciones' => Traductor::traducir($textos, $datos['source'], $destinos)]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
