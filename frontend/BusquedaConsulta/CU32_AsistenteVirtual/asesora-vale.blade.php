@props(['cara' => false])
{{-- CU32: Vale, la asesora virtual (dibujo propio en SVG, sin imágenes ni librerías). Sus gestos se cambian con CSS según data-estado de #asistente.
     Cuerpo completo: v-cuerpo > v-piernas + v-torso (blazer, gafete, v-brazo-izq con la tablet, v-brazo-der y v-cabeza). Con :cara="true" solo el rostro (mensajes). --}}
@if ($cara)
<svg {{ $attributes->merge(['class' => 'vale vale-cara']) }} viewBox="68 -10 84 84" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Vale, asesora virtual de LIT Inmobiliaria" focusable="false">
    <title>Vale, asesora virtual de LIT Inmobiliaria</title>
    <circle class="v-fondo" cx="110" cy="32" r="52"/>
    <g class="v-torso"><rect class="v-cuello" x="102" y="56" width="16" height="20" rx="6"/><path class="v-saco" d="M60 86 C66 68 88 66 110 66 C132 66 154 68 160 86 Z"/><path class="v-blusa" d="M101 67 L110 84 L119 67 Z"/></g>
    @include('busquedaconsulta::CU32_AsistenteVirtual.vale-cabeza')
</svg>
@else
<svg {{ $attributes->merge(['class' => 'vale']) }} viewBox="0 0 220 440" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Vale, asesora virtual de LIT Inmobiliaria" focusable="false">
    <title>Vale, asesora virtual de LIT Inmobiliaria</title>
    <ellipse class="v-sombra" cx="110" cy="425" rx="52" ry="5"/>

    <g class="v-cuerpo">
        <g class="v-piernas">
            <path class="v-pantalon" d="M72 196 C70 250 76 330 84 404 L104 404 C106 330 108 250 109 196 Z"/>
            <path class="v-pantalon" d="M148 196 C150 250 144 330 136 404 L116 404 C114 330 112 250 111 196 Z"/>
            <path class="v-pantalon-pliegue" d="M90 230 L93 404 M130 230 L127 404"/>
            <path class="v-zapato" d="M105 405 L85 405 C73 407 63 413 62 418 C62 422 66 422 70 422 L104 422 Z"/>
            <path class="v-zapato" d="M115 405 L135 405 C147 407 157 413 158 418 C158 422 154 422 150 422 L116 422 Z"/>
            <rect class="v-tacon" x="94" y="422" width="10" height="5" rx="1"/>
            <rect class="v-tacon" x="116" y="422" width="10" height="5" rx="1"/>
        </g>

        <g class="v-torso">
            <rect class="v-cuello" x="102" y="52" width="16" height="32" rx="6"/>
            <path class="v-saco" d="M78 84 C88 79 100 78 110 78 C120 78 132 79 142 84 C148 88 149 98 148 112 L137 150 C138 168 146 185 150 200 L70 200 C74 185 82 168 83 150 L72 112 C71 98 72 88 78 84 Z"/>
            <path class="v-blusa" d="M100 79 L110 128 L120 79 Z"/>
            <path class="v-solapa" d="M97 79 L110 134 L100 148 L81 104 L88 88 Z"/>
            <path class="v-solapa" d="M123 79 L110 134 L120 148 L139 104 L132 88 Z"/>
            <path class="v-costura" d="M110 134 L110 200"/>
            <circle class="v-boton" cx="110" cy="166" r="2.3"/>
            <circle class="v-boton" cx="110" cy="184" r="2.3"/>
            <path class="v-cinta-gafete" d="M103 80 L108 148 M117 80 L112 148"/>
            <g class="v-gafete">
                <rect class="v-gafete-fondo" x="97" y="148" width="26" height="32" rx="3"/>
                <path class="v-gafete-cabeza" d="M97 151 a3 3 0 0 1 3 -3 h20 a3 3 0 0 1 3 3 v10 h-26 Z"/>
                <text class="v-gafete-texto" x="110" y="159" text-anchor="middle">LIT</text>
                <path class="v-gafete-linea" d="M101 168 H119 M101 173 H113"/>
            </g>

            <g class="v-brazo-izq">
                <path class="v-manga" d="M78 90 L70 158"/>
                <g class="v-antebrazo-izq">
                    <path class="v-manga" d="M70 158 L90 213"/>
                    <path class="v-puno" d="M87 207 L91 217"/>
                    <g class="v-tablet" transform="rotate(-7 100 214)">
                        <rect class="v-tablet-cuerpo" x="86" y="192" width="30" height="44" rx="4"/>
                        <rect class="v-tablet-pantalla" x="89" y="196" width="24" height="33" rx="2"/>
                        <path class="v-tablet-icono" d="M95 210 L101 204 L107 210 V218 H95 Z"/>
                        <path class="v-tablet-linea" d="M92 223 H110"/>
                    </g>
                    <g class="v-mano-izq">
                        <ellipse class="v-piel" cx="92" cy="224" rx="6.5" ry="8"/>
                        <path class="v-dedos" d="M97 218 L103 214 M98 222 L105 220 M97 227 L103 227"/>
                    </g>
                </g>
            </g>

            <g class="v-brazo-der">
                <path class="v-manga" d="M142 90 L150 158"/>
            </g>
            @include('busquedaconsulta::CU32_AsistenteVirtual.vale-cabeza')

            {{-- El antebrazo y la mano se dibujan después de la cabeza para poder llegar a la mejilla al pensar. La mano va debajo del puño: sin hueco. --}}
            <g class="v-antebrazo-der">
                <g class="v-mano-der">
                    <path class="v-dedos" d="M147 230 L146 244 M151 231 L151 246 M155 231 L156 245 M158 228 L161 240"/>
                    <ellipse class="v-piel" cx="152" cy="225" rx="7.2" ry="10"/>
                    <path class="v-piel" d="M146 222 C142 224 141 229 144 232 C146 230 147 227 148 224 Z"/>
                </g>
                <path class="v-manga" d="M150 158 L151.8 203"/>
                <path class="v-puno" d="M151.8 209 L152 217"/>
            </g>
        </g>
    </g>
</svg>
@endif
