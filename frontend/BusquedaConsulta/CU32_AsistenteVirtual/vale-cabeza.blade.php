{{-- Cabeza de Vale (cabello, rostro, ojos, boca). Se usa en el cuerpo completo y en el rostro pequeño de los mensajes. Coordenadas de 120x120 reubicadas con transform. --}}
<g class="v-cabeza">
    <g transform="translate(110 40) scale(.9) translate(-60 -54)">
        <path class="v-cabello" d="M29 58 C26 24 47 11 62 11 C85 11 96 30 91 58 C93 74 97 87 88 98 C80 90 80 80 80 68 L40 68 C40 80 40 90 32 98 C23 87 29 72 29 58 Z"/>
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
        <g class="v-boca">
            <path class="v-boca-linea v-boca-sonrisa" d="M51 67.5 Q60 76 69 67.5"/>
            <path class="v-boca-linea v-boca-triste" d="M52 72.5 Q60 66.5 68 72.5"/>
            <g class="v-boca-abierta"><ellipse class="v-boca-hueco" cx="60" cy="71" rx="5.8" ry="4.8"/><ellipse class="v-lengua" cx="60" cy="73" rx="3.2" ry="1.8"/></g>
        </g>
    </g>
</g>
