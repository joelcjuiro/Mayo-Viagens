<?php

// Redes sociales de Mayo Viagens (header y footer).
// Los enlaces están AQUÍ, fijos, a propósito: un valor viejo de MAYO_FACEBOOK / MAYO_INSTAGRAM / MAYO_TIKTOK en el .env
// (por ejemplo el de ejemplo «tuagencia» de PASOS.md) ya NO puede pisarlos. Para cambiar una red, edita esta línea.
// Si una queda vacía, su botón no aparece. YouTube es opcional (MAYO_YOUTUBE en el .env).
return [
    'facebook' => 'https://www.facebook.com/share/1D6RSKgaXV/',
    'instagram' => 'https://www.instagram.com/mayoviagens_',
    'tiktok' => 'https://www.tiktok.com/@mayoviagens',
    'youtube' => env('MAYO_YOUTUBE'),
];
