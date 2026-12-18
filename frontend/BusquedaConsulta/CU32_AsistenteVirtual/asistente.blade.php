{{-- CU32: Vale, la asesora virtual (chat flotante, solo en las páginas públicas del catálogo). El comportamiento está en public/js/asistente.js y public/js/vale.js --}}
@php($version = fn (string $archivo) => asset($archivo) . '?v=' . (@filemtime(base_path('public/' . $archivo)) ?: '1'))

<div id="asistente" class="asistente" data-estado="reposo"
     data-url-mensaje="{{ route('asistente.mensaje') }}"
     data-url-conversacion="{{ route('asistente.conversacion') }}"
     data-url-reiniciar="{{ route('asistente.reiniciar') }}"
     data-csrf="{{ csrf_token() }}">

    <div class="vale-pestana" id="asistente-pestana" role="status" hidden>
        <span>¡Hola! ¿Buscas propiedad?</span>
        <button type="button" id="asistente-pestana-cerrar" aria-label="Cerrar el aviso">&times;</button>
    </div>

    <button type="button" class="asistente-boton" id="asistente-abrir" aria-label="Abrir chat con Vale" aria-expanded="false" aria-controls="asistente-panel">
        <x-asesora-vale class="vale-animada" />
        <span class="asistente-boton-punto" aria-hidden="true"></span>
    </button>

    <section class="asistente-panel" id="asistente-panel" role="dialog" aria-labelledby="asistente-titulo" hidden>
        <header class="asistente-cabecera">
            <div class="asistente-identidad">
                <div class="vale-marco">
                    <x-asesora-vale class="vale-animada" />
                    <span class="vale-onda" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                </div>
                <div>
                    <strong id="asistente-titulo">Vale · Asesora virtual</strong> <span class="cu-etiqueta">(CU32)</span>
                    <div class="asistente-linea"><span class="asistente-punto" aria-hidden="true"></span> <span id="asistente-linea-texto">en línea</span></div>
                </div>
            </div>
            <div class="asistente-acciones">
                <button type="button" id="asistente-nueva" title="Nueva conversación" aria-label="Nueva conversación">&#8635;</button>
                <button type="button" id="asistente-leer" title="Leer en voz alta" aria-label="Leer en voz alta" aria-pressed="false" hidden>&#128263;</button>
                <button type="button" id="asistente-detener" title="Detener la lectura" aria-label="Detener la lectura" hidden>&#9209;</button>
                <button type="button" id="asistente-cerrar" title="Cerrar" aria-label="Cerrar el chat con Vale">&times;</button>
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

    {{-- Rostro pequeño que se copia junto a cada mensaje de Vale --}}
    <template id="asistente-mini"><x-asesora-vale class="vale-mini" /></template>
</div>

@push('estilos')
    <link href="{{ $version('css/asistente.css') }}" rel="stylesheet">
@endpush
@push('scripts')
    <script src="{{ $version('js/voz.js') }}"></script>
    <script src="{{ $version('js/vale.js') }}"></script>
    <script src="{{ $version('js/asistente.js') }}"></script>
@endpush
