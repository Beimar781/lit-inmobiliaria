@extends('layouts.app')

@section('titulo', 'Contrato ' . $contrato->idcontrato . ' - Mis contratos y pagos')

@php($colores = ['VIGENTE' => 'success', 'FINALIZADO' => 'secondary', 'RESCINDIDO' => 'danger'])
@php($coloresPago = ['PAGADO' => 'success', 'PENDIENTE' => 'warning', 'ANULADO' => 'secondary', 'EXPIRADO' => 'secondary'])
@php($formato = fn ($valor) => number_format((float) $valor, 2, '.', ','))

@section('contenido')
<a href="{{ route('portal.contratos') }}" class="text-decoration-none">&larr; Mis contratos y pagos</a>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 my-3">
    <div>
        <h1 class="h3 mb-1">Contrato N.º {{ $contrato->idcontrato }} &middot; {{ $contrato->tipocontrato }}</h1>
        <p class="text-muted mb-0">{{ $contrato->propiedad->codigo }} &middot; {{ $contrato->propiedad->titulo }}</p>
    </div>
    <div class="text-end">
        <span class="badge text-bg-{{ $colores[$contrato->estado] ?? 'secondary' }} fs-6">{{ $contrato->estado_etiqueta }}</span>
        @if ($contrato->estado !== 'RESCINDIDO')
            <div class="mt-2"><a href="{{ route('resenas.crear', $contrato->propiedad) }}" class="btn btn-sm btn-outline-primary">{{ $resenaPublicada ? 'Ver mi reseña' : 'Calificar propiedad' }}</a></div>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Monto del contrato</dt>
                    <dd class="col-sm-8">USD {{ $formato($contrato->monto) }}</dd>
                    <dt class="col-sm-4">Pagado</dt>
                    <dd class="col-sm-8">USD {{ $formato($pagado) }}</dd>
                    <dt class="col-sm-4">Saldo</dt>
                    <dd class="col-sm-8 fw-bold">USD {{ $formato($saldo) }}</dd>
                    <dt class="col-sm-4">Inicio</dt>
                    <dd class="col-sm-8">{{ $contrato->fechainicio->format('d/m/Y') }}</dd>
                    <dt class="col-sm-4">Fin</dt>
                    <dd class="col-sm-8 mb-0">{{ $contrato->fechafin?->format('d/m/Y') ?? '—' }}</dd>
                </dl>
            </div>
        </div>

        @include('agendavisitaspagos::Compartido.cronograma', ['cuotas' => $cuotas])

        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Mis pagos</h2>
                @php($reales = $contrato->pagos->sortByDesc('idpago')->reject(fn ($p) => $p->esIntentoSinCompletar()))
                @php($intentos = $contrato->pagos->sortByDesc('idpago')->filter(fn ($p) => $p->esIntentoSinCompletar()))
                @forelse ($reales as $pago)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">
                        <span>
                            {{ $pago->fechapago->format('d/m/Y') }} &middot; {{ $pago->moneda }} {{ $formato($pago->monto) }}
                            <span class="text-muted small">&middot; {{ $pago->metodo_etiqueta }}</span>
                            @if ($pago->pagoEnMonedaDelCliente())
                                <div class="text-muted small">Pagaste {{ $pago->moneda_cliente === 'BOB' ? 'Bs' : $pago->moneda_cliente }} {{ $formato($pago->monto_cliente) }} (tipo de cambio de Stripe: {{ $pago->tipoCambioStripeTexto() }})</div>
                            @endif
                        </span>
                        <span class="d-flex align-items-center gap-2">
                            <span class="badge text-bg-{{ $coloresPago[$pago->estado] ?? 'secondary' }}">{{ $pago->estado_etiqueta }}</span>
                            @if ($pago->estado === 'PAGADO')
                                <a href="{{ route('portal.comprobante', $pago) }}" class="btn btn-sm btn-outline-primary">Comprobante</a>
                            @endif
                        </span>
                    </div>
                @empty
                    <p class="text-muted mb-0">Todavía no tienes pagos registrados.</p>
                @endforelse

                @if ($intentos->isNotEmpty())
                    <details class="mt-3">
                        <summary class="text-muted small">Intentos sin completar ({{ $intentos->count() }})</summary>
                        <p class="text-muted small mb-1 mt-2">Son pagos con tarjeta que no se terminaron en Stripe. No se cobró nada y no son deuda.</p>
                        @foreach ($intentos as $pago)
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-1 text-muted small">
                                <span>{{ $pago->fechapago->format('d/m/Y') }} &middot; {{ $pago->moneda }} {{ $formato($pago->monto) }} &middot; {{ $pago->metodo_etiqueta }}</span>
                                <span class="badge text-bg-secondary">{{ $pago->estado === 'EXPIRADO' ? 'Expirado' : 'Cancelado' }}</span>
                            </div>
                        @endforeach
                    </details>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Pagar con tarjeta</h2>
                @if ($contrato->estado === 'VIGENTE' && $saldo > 0)
                    <p class="small text-muted">Se abre la página segura de Stripe para escribir tu tarjeta. El pago se registra en dólares; en la página de Stripe puedes pagar en dólares o en bolivianos con el tipo de cambio de Stripe.</p>
                    <p class="fw-semibold mb-2" id="pago-resumen">
                        @if ($cuota['cuota'] !== null)Cuota mensual: USD {{ number_format($cuota['cuota'], 2, '.', ',') }} &middot; @endif
                        Saldo pendiente: USD {{ number_format($cuota['saldo'], 2, '.', ',') }}
                    </p>
                    <form method="POST" action="{{ route('portal.pagar', $contrato) }}" novalidate id="pago-form">
                        @csrf
                        <x-campo name="monto" label="Monto a pagar (USD)" type="number" step="0.01" :min="$minimo" :max="$saldo" :valor="$cuota['sugerido']"
                                 ayuda="Mínimo USD {{ number_format($minimo, 2) }}. No puede superar tu saldo." />
                        @if ($cuota['cuota'] !== null && $cuota['sugerido'] < $cuota['saldo'])
                            <div class="d-grid gap-2 mb-3">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-monto="{{ number_format($cuota['sugerido'], 2, '.', '') }}">Pagar cuota del mes (USD {{ number_format($cuota['sugerido'], 2, '.', ',') }})</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-monto="{{ number_format($cuota['saldo'], 2, '.', '') }}">Pagar saldo total (USD {{ number_format($cuota['saldo'], 2, '.', ',') }})</button>
                            </div>
                        @endif
                        <button type="submit" class="btn btn-primary w-100">Pagar con tarjeta</button>
                    </form>
                @elseif ($contrato->estado === 'VIGENTE')
                    <p class="text-success mb-0">Este contrato está pagado por completo.</p>
                @else
                    <p class="text-muted mb-0">Este contrato está {{ strtolower($contrato->estado_etiqueta) }}: ya no se pueden hacer pagos.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Los atajos solo llenan el campo y envían el formulario; el servidor valida el monto igual que siempre.
    document.querySelectorAll('#pago-form [data-monto]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var form = document.getElementById('pago-form');
            form.querySelector('[name=monto]').value = boton.dataset.monto;
            form.requestSubmit();
        });
    });
</script>
@endpush
