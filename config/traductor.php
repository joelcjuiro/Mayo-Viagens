<?php

// Traducción automática del panel (botón verde «Traducir a los idiomas que faltan»).
// La forma más simple: poner OPENAI_API_KEY en el .env (ChatGPT). Ver TRADUCTOR-CHATGPT.md
return [
    // Clave de la API de OpenAI (empieza con sk-). Si está puesta, se usa ChatGPT.
    'openai_key' => env('OPENAI_API_KEY'),
    // Modelo de ChatGPT. gpt-4o-mini es muy barato y traduce bien; para máxima calidad: gpt-4o
    'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),

    // Alternativas (opcionales): deepl o google, con TRADUCTOR_KEY.
    'provider' => env('TRADUCTOR_PROVIDER', 'deepl'),
    'key' => env('TRADUCTOR_KEY'),

    // Nombres que NUNCA se traducen (se suman a los que ya trae el sistema: Machu Picchu, Cusco, Pisac, Moray, Maras…).
    // Agrega aquí los tuyos: 'nombres_propios' => ['Mi Hotel Favorito', 'Restaurante X'],
    'nombres_propios' => [],

    // Nombres con traducción fija en cada idioma. Ejemplo:
    // 'glosario' => [['es' => 'Lago Titicaca', 'pt' => 'Lago Titicaca', 'en' => 'Lake Titicaca']],
    'glosario' => [],
];
