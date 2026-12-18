{{-- Cabeza de Vale: rostro suave y expresivo (óvalo redondeado, ojos grandes con iris brillante, labios rosados pequeños, rubor y pecas sutiles) con melena castaña larga, ondulada y voluminosa, raya al costado y un mechón que enmarca el rostro.
     Variantes por clase en el <svg>: v-pelo-recogido (moño bajo lateral) y v-con-lentes (lentes finos). Por defecto: melena suelta y sin lentes.
     Se usa en el cuerpo completo y en el rostro pequeño de los mensajes. Todo se mueve junto con la cabeza (inclinar, asentir). --}}
<g class="v-cabeza">
    <g class="v-cabello-atras">
        <g class="v-suelto">
            <path class="v-melena" d="M89 34 C84 20 94 5 110 5 C126 5 136 20 131 34 C138 46 141 60 137 72 C134 82 141 92 138 104 C140 112 132 118 126 114 C124 112 123 110 123 108 C121 100 120 92 118.4 84 C117.8 78 117.4 72 117 66 L103 66 C102.6 72 102.2 78 101.6 84 C100 92 99 100 97 108 C97 110 96 112 94 114 C88 118 80 112 82 104 C79 92 86 82 83 72 C79 60 82 46 89 34 Z"/>
            <path class="v-capa" d="M131 40 C136 52 135 66 132 76 C129 88 133 98 129 106 C126 98 128 90 127 82 C126 70 130 60 128 48 Z M89 40 C84 52 85 66 88 76 C91 88 87 98 91 106 C94 98 92 90 93 82 C94 70 90 60 92 48 Z"/>
            <path class="v-onda" d="M134 48 C138 58 134 70 136 82 C137 90 135 96 134 102 M126 72 C124 82 127 90 125 100 M86 48 C82 58 86 70 84 82 C83 90 85 96 86 102 M94 72 C96 82 93 90 95 100"/>
        </g>
        <g class="v-recogido">
            <path class="v-melena" d="M89.5 36 C82 20 92 5 110 5 C128 5 138 20 130.5 36 L124 48 L96 48 Z"/>
            <path class="v-melena" d="M123 44 L130.4 44 C131.6 52 130.8 58 128.6 63 L120 63 C122 56 123 50 123 44 Z"/>
            <g class="v-mono" transform="translate(-8.5 7)">
                <ellipse class="v-melena" cx="133.5" cy="62" rx="10.5" ry="8.4"/>
                <path class="v-onda" d="M126 59 C131 54.6 138 56 141 61 M127.6 65 C132 60.6 138.6 62.4 140.6 66.6 M131 69.4 C134 66.8 137.4 67.4 139 69"/>
                <path class="v-liga" d="M126.4 55.6 C128 58 128.8 60.2 128.4 62.6"/>
            </g>
        </g>
    </g>

    <path class="v-sombra-cuello" d="M101 62 C104 69 116 69 119 62 C116 65.6 104 65.6 101 62 Z"/>
    <g class="v-orejas">
        <ellipse class="v-oreja" cx="89.2" cy="43" rx="2.6" ry="4.6"/>
        <ellipse class="v-oreja" cx="130.8" cy="43" rx="2.6" ry="4.6"/>
        <circle class="v-perla" cx="89.4" cy="49" r="1.8"/>
        <circle class="v-perla" cx="130.6" cy="49" r="1.8"/>
    </g>
    <path class="v-cara" d="M110 14 C97 14 89.5 24 89.5 37 C89.5 49 95 58 102 62.4 C105 64.2 107.6 65 110 65 C112.4 65 115 64.2 118 62.4 C125 58 130.5 49 130.5 37 C130.5 24 123 14 110 14 Z"/>
    <path class="v-contorno" d="M89.5 37 C89.5 49 95 58 102 62.4 C105 64.2 107.6 65 110 65 C106 63 99 58 95.6 51 C93 46 92 41 91.8 37 Z M130.5 37 C130.5 49 125 58 118 62.4 C115 64.2 112.4 65 110 65 C114 63 121 58 124.4 51 C127 46 128 41 128.2 37 Z"/>
    <ellipse class="v-rubor" cx="95.6" cy="48.6" rx="6" ry="3.6"/>
    <ellipse class="v-rubor" cx="124.4" cy="48.6" rx="6" ry="3.6"/>
    <g class="v-pecas">
        <circle cx="94" cy="47" r=".45"/><circle cx="96.6" cy="46.2" r=".45"/><circle cx="98" cy="48.6" r=".45"/><circle cx="95.4" cy="49.6" r=".45"/>
        <circle cx="126" cy="47" r=".45"/><circle cx="123.4" cy="46.2" r=".45"/><circle cx="122" cy="48.6" r=".45"/><circle cx="124.6" cy="49.6" r=".45"/>
        <circle cx="108.4" cy="45.2" r=".4"/><circle cx="111.6" cy="45.2" r=".4"/><circle cx="110" cy="44" r=".4"/>
    </g>
    <ellipse class="v-luz" cx="110" cy="62" rx="3.4" ry="1.3"/>

    <g class="v-cabello">
        <path class="v-frente" d="M99 11.5 C110 8.5 126 13 131 30 C132.4 38 132 46 130 54 C128.6 44 126 36 122.6 30 C119 26.4 114 24.6 110 23.6 C104.6 22 100.4 18 99 11.5 Z"/>
        <path class="v-frente" d="M99 11.5 C93 14 89.5 22 89.5 33 C89.5 43 90.4 50 92 57 C92.4 48 92.4 40 93 33.6 C94 27 98 18 99 11.5 Z"/>
        <path class="v-brillo-pelo" d="M102 14 C110 12.6 121 16 127 26 M126.6 33 C129 40 129.6 46 129 51 M94.6 30 C93.6 38 93.8 46 93.4 52"/>
        <g class="v-suelto">
            <path class="v-brillo-pelo" d="M91 60 C88 70 92 78 89 90 M129 60 C132 70 128 78 131 90"/>
        </g>
    </g>

    <g class="v-cejas">
        <path d="M94.6 29.6 C97 26.2 102 25.6 105.8 27.6"/>
        <path d="M125.4 29.6 C123 26.2 118 25.6 114.2 27.6"/>
    </g>
    <g class="v-ojos">
        <g class="v-ojo">
            <path class="v-esclera" d="M94.6 38.4 C94.6 35 97 33.4 100 33.4 C103 33.4 105.4 35 105.4 38.4 C105.4 41.2 103 42.6 100 42.6 C97 42.6 94.6 41.2 94.6 38.4 Z"/>
            <circle class="v-iris" cx="100" cy="39" r="3.6"/>
            <circle class="v-iris-aro" cx="100" cy="39" r="3.6"/>
            <circle class="v-pupila" cx="100" cy="39" r="1.75"/>
            <circle class="v-brillo" cx="98.7" cy="37.4" r="1.1"/>
            <circle class="v-brillo" cx="101.4" cy="40.6" r=".55"/>
            <path class="v-parpado" d="M94.2 38 C94.6 34.4 97 32.8 100 32.8 C103 32.8 105.4 34.4 105.8 38"/>
            <path class="v-pestanas" d="M94.6 36 L92.8 34.8 M95.7 34.2 L94.3 32.6"/>
        </g>
        <g class="v-ojo">
            <path class="v-esclera" d="M125.4 38.4 C125.4 35 123 33.4 120 33.4 C117 33.4 114.6 35 114.6 38.4 C114.6 41.2 117 42.6 120 42.6 C123 42.6 125.4 41.2 125.4 38.4 Z"/>
            <circle class="v-iris" cx="120" cy="39" r="3.6"/>
            <circle class="v-iris-aro" cx="120" cy="39" r="3.6"/>
            <circle class="v-pupila" cx="120" cy="39" r="1.75"/>
            <circle class="v-brillo" cx="118.7" cy="37.4" r="1.1"/>
            <circle class="v-brillo" cx="121.4" cy="40.6" r=".55"/>
            <path class="v-parpado" d="M125.8 38 C125.4 34.4 123 32.8 120 32.8 C117 32.8 114.6 34.4 114.2 38"/>
            <path class="v-pestanas" d="M125.4 36 L127.2 34.8 M124.3 34.2 L125.7 32.6"/>
        </g>
    </g>
    <g class="v-lentes">
        <rect class="v-lente" x="91.2" y="29.8" width="17.6" height="15.2" rx="6"/>
        <rect class="v-lente" x="111.2" y="29.8" width="17.6" height="15.2" rx="6"/>
        <path class="v-montura" d="M108.8 35 Q110 33.8 111.2 35 M91.2 33 L88.6 32 M128.8 33 L131.4 32"/>
        <path class="v-reflejo" d="M94.4 32.6 L97.8 32.2 M114.2 32.2 L117.6 32.6"/>
    </g>
    <path class="v-nariz" d="M108.6 47.4 C109.4 48.8 110.6 48.8 111.4 47.4"/>

    <g class="v-boca">
        <g class="v-boca-sonrisa">
            <path class="v-labio v-labio-sup" d="M105 54.2 C106.8 52.8 108.8 52.8 110 53.8 C111.2 52.8 113.2 52.8 115 54.2 C113.4 55.4 111.6 55.8 110 55.8 C108.4 55.8 106.6 55.4 105 54.2 Z"/>
            <path class="v-labio v-labio-inf" d="M105.4 54.6 C107.6 56 112.4 56 114.6 54.6 C113.8 58.2 112 59.2 110 59.2 C108 59.2 106.2 58.2 105.4 54.6 Z"/>
            <path class="v-boca-linea" d="M104.6 53.6 C106.6 56 113.4 56 115.4 53.6"/>
            <path class="v-brillo-labio" d="M107.8 57.4 Q110 58.2 112.2 57.4"/>
        </g>
        <g class="v-boca-triste">
            <path class="v-labio v-labio-sup" d="M105.4 55.6 C107 54.4 108.8 54.4 110 55.2 C111.2 54.4 113 54.4 114.6 55.6 C113 56.4 111.6 56.6 110 56.6 C108.4 56.6 107 56.4 105.4 55.6 Z"/>
            <path class="v-labio v-labio-inf" d="M105.8 55.9 C108 56.6 112 56.6 114.2 55.9 C113.4 58.8 112 59.4 110 59.4 C108 59.4 106.6 58.8 105.8 55.9 Z"/>
            <path class="v-boca-linea" d="M105.4 55.8 C107.6 55.4 112.4 55.4 114.6 55.8"/>
        </g>
        <g class="v-boca-abierta">
            <path class="v-boca-hueco" d="M105 54 C106.8 52.8 108.8 52.8 110 53.6 C111.2 52.8 113.2 52.8 115 54 C114.6 58.6 112.6 60.2 110 60.2 C107.4 60.2 105.4 58.6 105 54 Z"/>
            <path class="v-dientes" d="M106.4 54.4 C108.4 53.6 111.6 53.6 113.6 54.4 C112 56 108 56 106.4 54.4 Z"/>
            <path class="v-labio-contorno" d="M104.8 54 C106.6 52.6 108.8 52.6 110 53.6 C111.2 52.6 113.4 52.6 115.2 54 M105.4 54.4 C106 58.4 108 60.4 110 60.4 C112 60.4 114 58.4 114.6 54.4"/>
        </g>
    </g>
</g>
