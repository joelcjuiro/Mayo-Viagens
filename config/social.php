<?php

// Redes sociales de Mayo Viagens (footer). Para cambiarlas sin tocar código, pon MAYO_FACEBOOK, MAYO_INSTAGRAM,
// MAYO_TIKTOK o MAYO_YOUTUBE en el .env. Si una queda vacía, su botón no aparece.
return [
    'facebook' => env('MAYO_FACEBOOK') ?: 'https://www.facebook.com/share/1KmXFTnMAZ/',
    'instagram' => env('MAYO_INSTAGRAM') ?: 'https://www.instagram.com/raulmayosurco/',
    'tiktok' => env('MAYO_TIKTOK') ?: 'https://www.tiktok.com/@raul.mayosurco',
    'youtube' => env('MAYO_YOUTUBE'),
];
