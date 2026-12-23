<?php

namespace App\Support;

/** Correos de contacto de la empresa (config/contacto.php + el LEGAL_EMAIL si existe). */
class Contacto
{
    /** @return string[] sin repetidos, en minúsculas; los de contacto primero */
    public static function emails(): array
    {
        $lista = array_merge((array) config('contacto.emails', []), array_filter([config('legal.email')]));
        $out = [];
        foreach ($lista as $e) {
            $e = strtolower(trim((string) $e));
            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) && ! in_array($e, $out, true)) {
                $out[] = $e;
            }
        }

        return $out;
    }

    public static function principal(): ?string
    {
        return self::emails()[0] ?? null;
    }
}
