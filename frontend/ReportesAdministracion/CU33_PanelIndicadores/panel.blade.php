@extends('layouts.app')

@section('titulo', 'Panel de indicadores - LIT Inmobiliaria')

@php
    $version = fn (string $archivo) => asset($archivo) . '?v=' . (@filemtime(base_path('public/' . $archivo)) ?: '1');
    $iconos = ['ingresos' => '💵', 'contratos' => '📝', 'prospectos' => '🧲', 'visitas' => '📅', 'disponibles' => '🏠', 'calificacion' => '⭐'];
    $titulos = [
        'G1' => ['Propiedades por estado', 'Situación actual del inventario'],
        'G2' => ['Ingresos por mes', 'Pagos confirmados, en dólares'],
        'G3' => ['Embudo de prospectos', 'En qué etapa está cada prospecto hoy'],
        'G4' => ['Visitas por agente', 'Según su estado, en el periodo'],
        'G5' => ['Zonas con más interés', '"Me interesa" y consultas del periodo'],
        'G6' => ['Consultas al asistente', 'Mensajes de visitantes por día'],
    ];
@endphp

@section('contenido')
<div id="indicadores"
     data-datos="{{ json_encode($datos, JSON_UNESCAPED_UNICODE) }}"
     data-url="{{ route('indicadores.datos', array_filter(['periodo' => $periodo->clave, 'agente' => $agente])) }}"
     data-url-contrato="{{ $verContratos ? url('contratos') : '' }}"
     data-url-contratos="{{ route('reportes.generar', ['tipo' => 'contratos', 'estado' => 'VIGENTE']) }}"
     data-url-propiedad="{{ $verContratos ? url('propiedades') : '' }}"
     data-agente="{{ $agente }}"
     @if ($tiempoReal) data-tiempo-real="{{ json_encode($tiempoReal) }}" @endif>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1">Panel de indicadores <span class="cu-etiqueta">(CU33)</span></h1>
            <div class="text-muted small">
                Del {{ $periodo->desde->format('d/m/Y') }} al {{ $periodo->hasta->format('d/m/Y') }} ·
                Actualizado a las <span id="ind-hora">{{ $datos['actualizado'] }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('indicadores.index') }}" class="d-flex flex-wrap gap-2 ind-filtros">
                <select name="periodo" class="form-select form-select-sm w-auto" aria-label="Periodo" onchange="this.form.submit()">
                    @foreach (\App\Modules\ReportesAdministracion\CU33_PanelIndicadores\PeriodoDeIndicadores::OPCIONES as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($periodo->clave === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
                @if ($agentes !== null)
                    <select name="agente" class="form-select form-select-sm w-auto" aria-label="Agente" onchange="this.form.submit()">
                        <option value="">Todos los agentes</option>
                        @foreach ($agentes as $id => $nombre)
                            <option value="{{ $id }}" @selected($agente === $id)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                @endif
                <noscript><button type="submit" class="btn btn-sm btn-secondary">Aplicar</button></noscript>
            </form>
            @if ($tiempoReal)
                <span class="ind-envivo conectando" id="ind-envivo" role="status" aria-live="polite"><span class="ind-punto" aria-hidden="true"></span><span id="ind-envivo-texto">Reconectando…</span></span>
            @endif
            <button type="button" class="btn btn-sm btn-outline-primary ind-filtros" id="ind-actualizar">Actualizar</button>
            <button type="button" class="btn btn-sm btn-dark" id="ind-presentar">Modo presentación</button>
        </div>
    </div>

    <div class="alert alert-warning py-2 d-none" id="ind-error" role="alert">No se pudo actualizar. Intenta de nuevo.</div>

    <div class="ind-tarjetas mb-3">
        @foreach ($datos['tarjetas'] as $t)
            @php($url = $enlaces[$t['clave']] ?? null)
            <{{ $url ? 'a' : 'div' }} class="card shadow-sm ind-tarjeta" data-clave="{{ $t['clave'] }}" @if ($url) href="{{ $url }}" title="Ver el reporte detallado" @endif>
                <div class="ind-icono" aria-hidden="true">{{ $iconos[$t['clave']] }}</div>
                <div class="ind-valor">{{ $t['formato'] === 'usd' ? 'USD ' . number_format($t['valor']) : ($t['formato'] === 'decimal' ? number_format($t['valor'], 1) : number_format($t['valor'])) }}</div>
                <div class="ind-nombre">{{ $t['titulo'] }}</div>
                <div class="ind-variacion">&nbsp;</div>
            </{{ $url ? 'a' : 'div' }}>
        @endforeach
    </div>

    <div class="ind-graficos">
        @foreach (array_keys($datos['graficos']) as $codigo)
            <section class="card shadow-sm ind-grafico" data-grafico="{{ $codigo }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h2 class="h6 mb-0">{{ $titulos[$codigo][0] }}</h2>
                            <div class="small text-muted">{{ $titulos[$codigo][1] }}</div>
                        </div>
                        @isset($enlaces[$codigo])
                            <a href="{{ $enlaces[$codigo] }}" class="small text-nowrap ind-filtros">Ver reporte &rarr;</a>
                        @endisset
                    </div>
                    <div class="ind-lienzo">
                        <canvas id="ind-{{ $codigo }}" role="img" aria-label="{{ $titulos[$codigo][0] }}"></canvas>
                        <div class="ind-vacio d-none"><span aria-hidden="true">📭</span> Sin datos en este periodo</div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <div class="row g-3 mt-0">
        @foreach (['contratos_por_vencer' => 'Contratos por vencer (próximos 30 días)', 'ultimas_propiedades' => 'Últimas propiedades registradas'] as $lista => $titulo)
            @if (array_key_exists($lista, $datos['listas']))
                <div class="col-lg">
                    <section class="card shadow-sm h-100">
                        <div class="card-header bg-white fw-semibold">{{ $titulo }}</div>
                        <ul class="list-group list-group-flush" id="ind-{{ $lista }}"></ul>
                    </section>
                </div>
            @endif
        @endforeach
    </div>

    <div class="ind-aviso" id="ind-aviso" role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-dark ind-salir d-none" id="ind-salir">Salir de la presentación (Esc)</button>
</div>
@endsection

@push('estilos')
    <link href="{{ $version('css/indicadores.css') }}" rel="stylesheet">
@endpush
@push('scripts')
    <script src="{{ $version('vendor/chartjs/chart.umd.min.js') }}"></script>
    @if ($tiempoReal)
        <script src="{{ $version('vendor/echo/echo.min.js') }}"></script>
    @endif
    <script src="{{ $version('js/indicadores.js') }}"></script>
@endpush
