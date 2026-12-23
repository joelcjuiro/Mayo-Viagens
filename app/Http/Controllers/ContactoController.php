<?php

namespace App\Http\Controllers;

use App\Models\Contacto;
use App\Support\AvisoCorreo;
use Illuminate\Http\Request;

class ContactoController extends Controller
{
    public function create()
    {
        return view('contacto');
    }

    public function store(Request $request)
    {
        // Una sola validación con TODOS los campos (antes una segunda validación reemplazaba los datos y el mensaje fallaba con error 500)
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'asunto' => ['required', 'string', 'max:150'],
            'mensaje' => ['required', 'string', 'max:3000'],
            'acepta_terminos' => ['accepted'],
        ], [
            'acepta_terminos.accepted' => __('contactpage.accept_error'),
        ]);

        unset($datos['acepta_terminos']);
        $datos['leido'] = false;
        $datos['terminos_aceptados_at'] = now();

        $contacto = Contacto::create($datos);

        AvisoCorreo::enviar('Nuevo mensaje web: '.$contacto->asunto, [
            'Llegó un nuevo mensaje desde el formulario de contacto.',
            '',
            'Nombre: '.$contacto->nombre,
            'Correo: '.$contacto->email,
            'Teléfono: '.($contacto->telefono ?: '—'),
            'Asunto: '.$contacto->asunto,
            '',
            $contacto->mensaje,
            '',
            'Responde desde el panel: '.url('/admin'),
        ], $contacto->email);

        return redirect()
            ->route('contacto')
            ->with(
                'success',
                'Gracias por escribirnos. Hemos recibido tu mensaje.'
            );
    }
}
