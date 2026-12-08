{{-- CU32: asistente virtual flotante (solo en las páginas públicas del catálogo). El comportamiento está en public/js/asistente.js --}}
@php($version = fn (string $archivo) => asset($archivo) . '?v=' . (@filemtime(base_path('public/' . $archivo)) ?: '1'))

<div id="asistente" class="asistente"
     data-url-mensaje="{{ route('asistente.mensaje') }}"
     data-url-conversacion="{{ route('asistente.conversacion') }}"
     data-url-reiniciar="{{ route('asistente.reiniciar') }}"
     data-csrf="{{ csrf_token() }}">

    <button type="button" class="asistente-boton" id="asistente-abrir" aria-label="Abrir el asistente virtual" aria-expanded="false" aria-controls="asistente-panel">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/></svg>
        <span>Asistente</span>
    </button>

    <section class="asistente-panel" id="asistente-panel" role="dialog" aria-labelledby="asistente-titulo" hidden>
        <header class="asistente-cabecera">
            <div>
                <strong id="asistente-titulo">Asistente LIT</strong> <span class="cu-etiqueta">(CU32)</span>
                <div class="asistente-linea"><span class="asistente-punto" aria-hidden="true"></span> en línea</div>
            </div>
            <div class="asistente-acciones">
                <button type="button" id="asistente-nueva" title="Nueva conversación" aria-label="Nueva conversación">&#8635;</button>
                <button type="button" id="asistente-leer" title="Leer en voz alta" aria-label="Leer en voz alta" aria-pressed="false" hidden>&#128263;</button>
                <button type="button" id="asistente-detener" title="Detener la lectura" aria-label="Detener la lectura" hidden>&#9209;</button>
                <button type="button" id="asistente-cerrar" title="Cerrar" aria-label="Cerrar el asistente">&times;</button>
            </div>
        </header>

        <div class="asistente-mensajes" id="asistente-mensajes" aria-live="polite"></div>
        <div class="asistente-chips" id="asistente-chips"></div>

        <div class="asistente-estado" id="asistente-estado" role="status"></div>
        <div class="asistente-nota" id="asistente-sin-voz" hidden>Tu navegador no permite dictado por voz. Usa Google Chrome o Microsoft Edge.</div>

        <form class="asistente-entrada" id="asistente-formulario" novalidate>
            <button type="button" id="asistente-microfono" class="asistente-mic" title="Dictar por voz" aria-label="Dictar por voz" hidden>&#127908;</button>
            <input type="text" id="asistente-texto" maxlength="300" autocomplete="off" placeholder="Escribe lo que buscas…" aria-label="Escribe tu consulta">
            <button type="submit" id="asistente-enviar" aria-label="Enviar">&#10148;</button>
        </form>
        <div class="asistente-contador"><span id="asistente-contador">0</span>/300</div>
    </section>
</div>

@push('estilos')
    <link href="{{ $version('css/asistente.css') }}" rel="stylesheet">
@endpush
@push('scripts')
    <script src="{{ $version('js/voz.js') }}"></script>
    <script src="{{ $version('js/asistente.js') }}"></script>
@endpush
