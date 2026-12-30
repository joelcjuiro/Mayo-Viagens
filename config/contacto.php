<?php

// Correos que se muestran en el sitio (footer, contacto, menú y páginas legales). El primero es el principal.
// Para cambiarlos sin tocar código, en el .env:  MAYO_EMAILS="info@mayoviagens.com,reservas@mayoviagens.com"
return [
    'emails' => array_values(array_filter(array_map('trim', explode(',', (string) (env('MAYO_EMAILS') ?: 'info@mayoviagens.com'))))),
];
