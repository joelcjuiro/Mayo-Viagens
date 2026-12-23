{{-- Botones de redes sociales (footer). Los enlaces salen de config/social.php --}}
@php
    $redes = \App\Support\Redes::todas();
    $variante = $variante ?? 'footer';   // footer | bar (header)
    $iconos = [
        'facebook' => ['Facebook', 'soc-fb', 'fill', '<path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z"/>'],
        'instagram' => ['Instagram', 'soc-ig', 'stroke', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>'],
        'tiktok' => ['TikTok', 'soc-tt', 'fill', '<path d="M16.6 3c.3 2.3 1.6 3.7 3.9 3.9v3a7 7 0 0 1-3.8-1.2v6.2a5.9 5.9 0 1 1-5.1-5.9v3.1a2.9 2.9 0 1 0 2.1 2.8V3h2.9z"/>'],
        'youtube' => ['YouTube', 'soc-yt', 'fill', '<path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2C.5 9 .5 12 .5 12s0 3 .5 4.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1c.5-1.8.5-4.8.5-4.8s0-3-.5-4.8zM9.8 15.3V8.7l5.7 3.3-5.7 3.3z"/>'],
    ];
@endphp
@if($redes)
    <div class="{{ $variante === 'bar' ? 'bar-social' : 'f2-social' }}" role="group" aria-label="Redes sociales">
        @foreach($iconos as $clave => [$nombre, $clase, $tipo, $trazo])
            @if(! empty($redes[$clave]))
                <a href="{{ $redes[$clave] }}" class="{{ $clase }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $nombre }}" title="{{ $nombre }}">
                    <svg viewBox="0 0 24 24" @if($tipo === 'fill') fill="currentColor" @else fill="none" stroke="currentColor" stroke-width="2" @endif aria-hidden="true">{!! $trazo !!}</svg>
                </a>
            @endif
        @endforeach
    </div>
@endif
