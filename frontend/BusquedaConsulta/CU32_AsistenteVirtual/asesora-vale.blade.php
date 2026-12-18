{{-- CU32: rostro de Vale, la asesora virtual (dibujo propio en SVG, sin imágenes ni librerías). Sus gestos se cambian con CSS según data-estado de #asistente. --}}
<svg {{ $attributes->merge(['class' => 'vale']) }} viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Vale, asesora virtual de LIT" focusable="false">
    <circle class="v-fondo" cx="60" cy="60" r="60"/>

    <g class="v-torso">
        <path class="v-saco" d="M8 122 C10 99 32 90 60 90 C88 90 110 99 112 122 Z"/>
        <path class="v-blusa" d="M47 91 L60 111 L73 91 Z"/>
        <path class="v-solapa" d="M44 91 L60 113 L50 122 L34 101 Z"/>
        <path class="v-solapa" d="M76 91 L60 113 L70 122 L86 101 Z"/>
    </g>

    <g class="v-cabeza">
        <path class="v-cabello" d="M29 58 C26 24 47 11 62 11 C85 11 96 30 91 58 C93 74 97 87 88 98 C80 90 80 80 80 68 L40 68 C40 80 40 90 32 98 C23 87 29 72 29 58 Z"/>
        <rect class="v-cuello" x="52" y="74" width="16" height="20" rx="6"/>
        <ellipse class="v-cara" cx="60" cy="54" rx="24" ry="28"/>
        <path class="v-flequillo" d="M34 53 C31 27 48 19 63 20 C81 21 89 34 86 53 C83 42 75 33 62 33 C50 34 42 42 34 53 Z"/>

        <g class="v-cejas">
            <path d="M44 45 Q50 41.5 56 44.5"/>
            <path d="M64 44.5 Q70 41.5 76 45"/>
        </g>
        <g class="v-ojos">
            <g class="v-ojo"><ellipse cx="50" cy="53" rx="3.3" ry="4.2"/><circle class="v-brillo" cx="51.2" cy="51.4" r="1.1"/></g>
            <g class="v-ojo"><ellipse cx="70" cy="53" rx="3.3" ry="4.2"/><circle class="v-brillo" cx="71.2" cy="51.4" r="1.1"/></g>
        </g>
        <path class="v-nariz" d="M60 56 Q57.5 62 61 63.2"/>
        <circle class="v-mejilla" cx="43" cy="63" r="4.6"/>
        <circle class="v-mejilla" cx="77" cy="63" r="4.6"/>

        <path class="v-boca v-boca-sonrisa" d="M51 67.5 Q60 76 69 67.5"/>
        <path class="v-boca v-boca-triste" d="M52 72.5 Q60 66.5 68 72.5"/>
        <g class="v-boca-abierta"><ellipse class="v-boca-hueco" cx="60" cy="71" rx="5.8" ry="4.8"/><ellipse class="v-lengua" cx="60" cy="73" rx="3.2" ry="1.8"/></g>
    </g>

    <g class="v-mano">
        <rect class="v-piel" x="87.5" y="66" width="3.4" height="11" rx="1.7"/>
        <rect class="v-piel" x="91.6" y="63" width="3.4" height="13" rx="1.7"/>
        <rect class="v-piel" x="95.7" y="63.5" width="3.4" height="12.5" rx="1.7"/>
        <rect class="v-piel" x="99.8" y="66.5" width="3.2" height="10.5" rx="1.6"/>
        <rect class="v-piel" x="84.5" y="76" width="3.2" height="8" rx="1.6" transform="rotate(-35 86 80)"/>
        <rect class="v-piel" x="86" y="73" width="17" height="14" rx="6"/>
        <rect class="v-saco" x="88" y="86" width="13" height="14" rx="3"/>
    </g>
</svg>
