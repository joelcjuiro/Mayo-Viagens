<?php

namespace App\Models\Concerns;

/** Campos traducibles guardados en la columna JSON "traducciones" ({"es": {...}, "en": {...}}). */
trait Traducible
{
    /** Idioma en el que se escribió el registro (si el modelo lo guarda). Sus textos son los de las columnas originales. */
    public function idiomaBase(): ?string
    {
        return $this->getAttribute('idioma_base') ?: null;
    }

    /** Devuelve el texto en el idioma actual; si no hay traducción (o es el idioma base) usa el texto base. */
    public function t(string $campo): ?string
    {
        $locale = app()->getLocale();

        // En el idioma en que se escribió el contenido manda el texto base. Si el base está vacío, se usa la traducción guardada.
        if ($this->idiomaBase() === $locale && filled($this->getAttribute($campo))) {
            return $this->getAttribute($campo);
        }

        $valor = $this->traducciones[$locale][$campo] ?? null;

        return filled($valor) ? $valor : $this->getAttribute($campo);
    }

    /** Limpia lo que llega del formulario: {"es": {"campo": "texto"}} sin vacíos. */
    public static function limpiarTraducciones($entrada, array $campos): ?array
    {
        $salida = [];
        foreach (['pt', 'es', 'en'] as $lang) {
            foreach ($campos as $campo) {
                $v = trim((string) ($entrada[$lang][$campo] ?? ''));
                if ($v !== '') {
                    $salida[$lang][$campo] = $v;
                }
            }
        }

        return $salida ?: null;
    }
}
