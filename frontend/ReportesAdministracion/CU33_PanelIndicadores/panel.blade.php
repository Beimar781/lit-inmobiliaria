@extends('layouts.app')

@section('titulo', 'Panel de indicadores - LIT Inmobiliaria')

@section('contenido')
<h1 class="h3">Panel de indicadores <span class="cu-etiqueta">(CU33)</span></h1>
<ul>
    @foreach ($datos['tarjetas'] as $tarjeta)
        <li>{{ $tarjeta['titulo'] }}: {{ $tarjeta['valor'] }}</li>
    @endforeach
</ul>
<pre>{{ json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
@endsection
