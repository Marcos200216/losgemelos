@extends('layouts.modulo')
@section('modulo', 'Reportes')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .cuadros { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .cuadro { display: flex; flex-direction: column; justify-content: center; min-height: 100px; padding: 14px; border-radius: 16px; background: #fff; color: #1B2A38; text-decoration: none; border-top: 5px solid #0B4F8A; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: transform .2s; }
    .cuadro:hover { transform: translateY(-3px); }
    .cuadro strong { color: #0B4F8A; font-size: 1.05rem; }
</style>
@endpush

@section('contenido')
<div class="prod">
    <div class="cuadros">
        @foreach ($reportes as $clave => [$titulo, $detalle])
            <a class="cuadro" href="{{ route('reports.show', $clave) }}">
                <strong>{{ $titulo }}</strong>
                <small>{{ $detalle }}</small>
            </a>
        @endforeach
    </div>
</div>
@endsection