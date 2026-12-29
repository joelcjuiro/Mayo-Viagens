@extends('layouts.admin')
@section('title', 'Mensajes')
@section('heading', 'Mensajes')
@section('subheading', 'Consultas enviadas desde el formulario de contacto de la web')
@push('styles')<link rel="stylesheet" href="{{ asset('css/admin-mensajes.css') }}">@endpush

@section('content')
@php
    $tabs = ['' => ['Todos', $conteo['todos']], 'nuevos' => ['Sin leer', $conteo['nuevos']], 'leidos' => ['Leídos', $conteo['leidos']]];
    $wa = function ($tel, $nombre) {
        $n = preg_replace('/\D/', '', (string) $tel);
        if ($n === '') return null;
        if (strlen($n) === 9) $n = '51'.$n;           // celular de Perú sin código de país
        return 'https://wa.me/'.$n.'?text='.rawurlencode('Hola '.$nombre.', gracias por escribir a Mayo Viagens. Recibimos tu mensaje y con gusto te ayudamos.');
    };
@endphp
<article class="panel">
    <header>
        <h2>Bandeja de mensajes</h2>
        @if($conteo['nuevos'] > 0)
            <form method="POST" action="{{ route('admin.contactos.leer-todos') }}">@csrf<button type="submit" class="btn-ghost">✓ Marcar todos como leídos</button></form>
        @endif
    </header>

    <div class="list-tools">
        <nav class="range" aria-label="Filtro">
            @foreach($tabs as $k => [$label, $n])<a href="{{ route('admin.contactos', array_filter(['estado' => $k, 'q' => $q])) }}" @class(['on' => ($estado ?? '') === $k])>{{ $label }} <small>{{ $n }}</small></a>@endforeach
        </nav>
        <form method="GET" class="filters-row">
            @if($estado)<input type="hidden" name="estado" value="{{ $estado }}">@endif
            <input type="search" name="q" value="{{ $q }}" placeholder="Buscar nombre, correo o texto…" aria-label="Buscar">
            <button class="btn-ghost" type="submit">Buscar</button>
        </form>
    </div>

    @forelse($contactos as $c)
        <div @class(['msg-card', 'unread' => ! $c->leido])>
            <div class="msg-head">
                <h3>{{ $c->asunto ?: 'Sin asunto' }} @unless($c->leido)<span class="tag warn">Nuevo</span>@endunless</h3>
                <time class="msg-date" datetime="{{ $c->created_at->toIso8601String() }}">{{ $c->created_at->format('d/m/Y H:i') }} · {{ $c->created_at->diffForHumans() }}</time>
            </div>
            <p class="meta">
                <b>{{ $c->nombre }}</b> · <a href="mailto:{{ $c->email }}">{{ $c->email }}</a>
                @if($c->telefono) · {{ $c->telefono }}@endif
            </p>
            <p class="msg-body">{!! nl2br(e($c->mensaje)) !!}</p>
            <div class="msg-actions">
                <a class="btn-admin" href="mailto:{{ $c->email }}?subject={{ rawurlencode('Re: '.($c->asunto ?: 'Tu consulta a Mayo Viagens')) }}">✉ Responder por correo</a>
                @if($link = $wa($c->telefono, $c->nombre))<a class="btn-wa" href="{{ $link }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                <form method="POST" action="{{ route('admin.contactos.update', $c->id) }}">
                    @csrf @method('PATCH')
                    <button class="link-btn" type="submit">{{ $c->leido ? 'Marcar como no leído' : '✓ Marcar como leído' }}</button>
                </form>
                @if(auth()->user()->esAdmin())
                    <form method="POST" action="{{ route('admin.contactos.delete', $c->id) }}" onsubmit="return confirm('¿Eliminar este mensaje? No se puede deshacer.')">
                        @csrf @method('DELETE')
                        <button class="link-btn link-danger" type="submit">Eliminar</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <p class="empty">{{ ($q || $estado) ? 'No hay mensajes con ese filtro.' : 'Todavía no hay mensajes. Cuando alguien escriba desde la página de Contacto, aparecerá aquí y te llegará un aviso por correo.' }}</p>
    @endforelse

    {{ $contactos->links('partials.pagination', ['lang' => 'es']) }}
</article>
@endsection
