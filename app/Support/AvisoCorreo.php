<?php

namespace App\Support;

use Illuminate\Support\Facades\Mail;

/** Avisa por correo a la empresa cuando llega una reserva o un mensaje. Nunca interrumpe el formulario si el correo falla. */
class AvisoCorreo
{
    public static function enviar(string $asunto, array $lineas, ?string $responderA = null): void
    {
        $para = Contacto::principal();
        if (! $para) {
            return;
        }

        rescue(function () use ($para, $asunto, $lineas, $responderA) {
            Mail::raw(implode("\n", $lineas), function ($m) use ($para, $asunto, $responderA) {
                $m->to($para)->subject($asunto);
                if ($responderA && filter_var($responderA, FILTER_VALIDATE_EMAIL)) {
                    $m->replyTo($responderA);
                }
            });
        }, null, true);
    }
}
