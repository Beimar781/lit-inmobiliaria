@props(['cara' => false])
{{-- CU32: Vale, la asesora virtual, de cuerpo completo: cuerpo dibujado en SVG (blazer, falda lápiz, medias, tacones, credencial "LIT" y tablet) y cabeza con la ilustración aportada (public/img/vale-cabeza.png y vale-pelo.png, recortes de vale.png).
     Sus gestos se cambian con CSS según data-estado de #asistente. Capas: v-cabeza (rostro y cabello, detrás del blazer) y v-cabeza-frente (mechones sobre los hombros, párpados y boca, delante). Con :cara="true" solo la carita circular de los mensajes. --}}
@if ($cara)
<img {{ $attributes->merge(['class' => 'vale-cara']) }} src="{{ asset('img/vale-sm.png') }}" alt="Vale, asesora virtual de LIT Inmobiliaria" width="64" height="64" decoding="async">
@else
<svg {{ $attributes->merge(['class' => 'vale']) }} viewBox="0 0 220 440" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Vale, asesora virtual de LIT Inmobiliaria" focusable="false">
    <title>Vale, asesora virtual de LIT Inmobiliaria</title>
    <defs><radialGradient id="v-piel-boca"><stop offset="0" stop-color="#fecf9e"/><stop offset=".86" stop-color="#fecf9e"/><stop offset="1" stop-color="#fecf9e" stop-opacity="0"/></radialGradient><radialGradient id="v-rubor-grad"><stop offset="0" stop-color="#f08a80" stop-opacity=".32"/><stop offset="1" stop-color="#f08a80" stop-opacity="0"/></radialGradient></defs>
    <ellipse class="v-sombra" cx="110" cy="425" rx="52" ry="5"/>

    <g class="v-cuerpo">
        <g class="v-piernas">
            <g class="v-pierna">
                <path class="v-media" d="M87 296 C86 326 90 356 92 382 L93 404 L104 404 L105 382 C108 356 109 326 108 296 Z"/>
                <path class="v-brillo-media" d="M96 312 C95 336 97 360 98.5 384"/>
                <path class="v-zapato" d="M91 401 L104.5 401 C104.5 407 102 412 98 415 C92 419 84 421 79 421 C77 421 77 418 80 417 C86 413 90 409 91 401 Z"/>
                <path class="v-tacon" d="M98.6 412 L101.8 412 L100.8 426 L98.8 426 Z"/>
            </g>
            <g class="v-pierna" transform="rotate(-3.5 120 300)">
                <path class="v-media" d="M112 296 C111 326 112 356 115 382 L116 404 L127 404 L128 382 C131 356 134 326 133 296 Z"/>
                <path class="v-brillo-media" d="M121 312 C120 336 121 360 123 384"/>
                <path class="v-zapato" d="M116 401 L129.5 401 C129 409 133 413 140 417 C143 418 143 421 141 421 C136 421 128 419 122 415 C118 412 116 407 116 401 Z"/>
                <path class="v-tacon" d="M118.2 412 L121.4 412 L121.2 426 L119.2 426 Z"/>
            </g>
            <path class="v-falda" d="M76 194 C73 212 74 226 78 240 C82 262 84 284 86 306 C98 309 122 309 134 306 C136 284 138 262 142 240 C146 226 147 212 144 194 Z"/>
            <path class="v-falda-pliegue" d="M96 216 C94 248 92 280 91 304 M124 216 C126 248 128 280 129 304"/>
            <path class="v-falda-luz" d="M104 214 C103 246 102 276 101 304"/>
        </g>

        <g class="v-torso">
            <rect class="v-cuello" x="103" y="52" width="14" height="32" rx="6"/>
            <g class="v-cab v-cabeza">
                <image class="v-rostro" href="{{ asset('img/vale-cabeza.png') }}" x="70.9" y="2.9" width="84.2" height="114.7" preserveAspectRatio="none"/>
            </g>
            <path class="v-saco" d="M78 84 C88 79 100 78 110 78 C120 78 132 79 142 84 C148 88 149 98 147 112 C144 126 136 140 133 152 C133 168 144 186 147 204 C130 209 90 209 73 204 C76 186 87 168 87 152 C84 140 76 126 73 112 C71 98 72 88 78 84 Z"/>
            <path class="v-blusa" d="M100 79 L110 120 L120 79 Z"/>
            <path class="v-solapa" d="M97 79 L110 134 L100 148 L81 104 L88 88 Z"/>
            <path class="v-solapa" d="M123 79 L110 134 L120 148 L139 104 L132 88 Z"/>
            <path class="v-costura" d="M110 134 L110 207"/>
            <circle class="v-boton" cx="110" cy="190" r="2.3"/>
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
            <g class="v-cab v-cabeza-frente">
                <image class="v-pelo-frente" href="{{ asset('img/vale-pelo.png') }}" x="70.9" y="2.9" width="84.2" height="114.7" preserveAspectRatio="none"/>
                <g class="v-parpado-ojo"><ellipse cx="100.4" cy="45.3" rx="4.9" ry="3.4"/><path d="M95.6 45.8 Q100.4 47.6 105.2 45.8"/></g>
                <g class="v-parpado-ojo"><ellipse cx="119.7" cy="45.3" rx="4.9" ry="3.4"/><path d="M114.9 45.8 Q119.7 47.6 124.5 45.8"/></g>
                <g class="v-sonrisa" transform="translate(0 1.7)">
                    <ellipse class="v-parche-boca" cx="110" cy="58" rx="7.6" ry="5.6" fill="url(#v-piel-boca)"/>
                    <ellipse class="v-rubor-sonrisa" cx="101.4" cy="55.4" rx="4.4" ry="3.4" fill="url(#v-rubor-grad)"/>
                    <ellipse class="v-rubor-sonrisa" cx="118.6" cy="55.4" rx="4.4" ry="3.4" fill="url(#v-rubor-grad)"/>
                    <path class="v-labio-inf" d="M104.6 56.8 C106.6 57.8 113.4 57.8 115.4 56.8 C114.2 59.6 112 60.3 110 60.3 C108 60.3 105.8 59.6 104.6 56.8 Z"/>
                    <path class="v-labio-sup" d="M103.8 56.6 C105.4 55.4 107.8 54.8 110 55.7 C112.2 54.8 114.6 55.4 116.2 56.6 C114 58.2 106 58.2 103.8 56.6 Z"/>
                    <path class="v-labio-linea" d="M103.8 56.6 C106 58.2 114 58.2 116.2 56.6"/>
                </g>
                <ellipse class="v-boca-abierta" cx="110" cy="59.7" rx="3.4" ry="1.8"/>
            </g>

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
