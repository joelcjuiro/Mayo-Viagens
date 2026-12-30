<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use App\Models\Tour;
use App\Support\AvisoCorreo;
use Illuminate\Http\Request;

class ReservaController extends Controller
{
    public function create()
    {
        $tours = Tour::publicos()->get();

        return view('reservas', compact('tours'));
    }

    public function store(Request $request)
    {
        // Una sola validación con TODOS los campos (antes una segunda validación reemplazaba los datos y la reserva fallaba con error 500)
        $datos = $request->validate([
            'tour_id' => ['nullable', 'exists:tours,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['required', 'string', 'max:30'],
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'personas' => ['required', 'integer', 'min:1', 'max:50'],
            'mensaje' => ['nullable', 'string', 'max:2000'],
            'acepta_terminos' => ['accepted'],
        ], [
            'acepta_terminos.accepted' => __('contactpage.accept_error'),
        ]);

        unset($datos['acepta_terminos']);
        $datos['terminos_aceptados_at'] = now();

        $reserva = Reserva::create($datos);

        $tour = $reserva->tour_id ? Tour::find($reserva->tour_id) : null;
        AvisoCorreo::enviar('Nueva reserva: '.$reserva->nombre, [
            'Llegó una nueva solicitud de reserva desde la web.',
            '',
            'Tour: '.($tour?->nombre ?? 'Sin tour elegido'),
            'Nombre: '.$reserva->nombre,
            'Correo: '.$reserva->email,
            'Teléfono / WhatsApp: '.$reserva->telefono,
            'Fecha deseada: '.$reserva->fecha?->format('d/m/Y'),
            'Personas: '.$reserva->personas,
            'Observaciones: '.($reserva->mensaje ?: '—'),
            '',
            'Gestiónala en el panel: '.url('/admin'),
        ], $reserva->email);

        return redirect()
            ->route('reservas')
            ->with(
                'success',
                '¡Tu solicitud fue enviada! Nos comunicaremos contigo para confirmar la reserva.'
            );
    }
}
