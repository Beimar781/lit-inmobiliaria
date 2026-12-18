@props(['cara' => false])
{{-- CU32: Vale, la asesora virtual. Avatar de busto con la ilustración public/img/vale-sm.png (estática); sus gestos los dibuja CSS según data-estado de #asistente.
     Con :cara="true" solo la carita circular que acompaña a cada mensaje. Los dibujos SVG anteriores (vale-cabeza.blade.php) quedan en el historial de git y ya no se usan en pantalla. --}}
@if ($cara)
<img {{ $attributes->merge(['class' => 'vale-cara']) }} src="{{ asset('img/vale-sm.png') }}" alt="Vale, asesora virtual de LIT Inmobiliaria" width="64" height="64" decoding="async">
@else
<span {{ $attributes->merge(['class' => 'vale vale-avatar']) }}>
    <span class="vale-ec" aria-hidden="true"></span><span class="vale-ec vale-ec-2" aria-hidden="true"></span>
    <img class="vale-foto" src="{{ asset('img/vale-sm.png') }}" alt="Vale, asesora virtual de LIT Inmobiliaria" width="300" height="409" decoding="async">
    <span class="vale-puntos" aria-hidden="true"><i></i><i></i><i></i></span>
</span>
@endif
