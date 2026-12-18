{{-- Cabeza de Vale: rostro adulto y atractivo (óvalo suave, ojos almendrados con pestañas, labios rojo vino con brillo, sombreado suave) con melena castaña en ondas y raya al costado.
     Variantes por clase en el <svg>: v-pelo-recogido (moño bajo suelto lateral) y v-con-lentes (lentes finos). Por defecto: melena suelta y sin lentes.
     Se usa en el cuerpo completo y en el rostro pequeño de los mensajes. Todo se mueve junto con la cabeza (inclinar, asentir). --}}
<g class="v-cabeza">
    <g class="v-cabello-atras">
        <g class="v-suelto">
            <path class="v-melena" d="M89 38 C84.6 18 96 6 110 6 C124 6 135.4 18 131 38 C134 50 129 58 133 68 C136 76 133 82 140 89 C136 95 127 93 122 86 C119 78 119 70 117 62 L103 62 C101 70 101 78 98 86 C93 93 84 95 80 89 C87 82 84 76 87 68 C91 58 86 50 89 38 Z"/>
            <path class="v-onda" d="M92 54 C88.5 62 93.5 70 89.5 80 M128 54 C131.5 62 126.5 70 130.5 80 M96 70 C95 76 96 80 95 86 M124 70 C125 76 124 80 125 86"/>
        </g>
        <g class="v-recogido">
            <path class="v-melena" d="M89 38 C84.6 18 96 6 110 6 C124 6 135.4 18 131 38 L124 46 L96 46 Z"/>
            <path class="v-melena" d="M123 44 L130.4 44 C131.6 52 130.8 58 128.6 63 L120 63 C122 56 123 50 123 44 Z"/>
            <g class="v-mono" transform="translate(-8.5 7)">
                <ellipse class="v-melena" cx="133.5" cy="62" rx="10.5" ry="8.4"/>
                <path class="v-onda" d="M126 59 C131 54.6 138 56 141 61 M127.6 65 C132 60.6 138.6 62.4 140.6 66.6 M131 69.4 C134 66.8 137.4 67.4 139 69"/>
                <path class="v-liga" d="M126.4 55.6 C128 58 128.8 60.2 128.4 62.6"/>
            </g>
        </g>
    </g>

    <path class="v-sombra-cuello" d="M102 62 C105 68 115 68 118 62 C115 65 105 65 102 62 Z"/>
    <g class="v-orejas">
        <ellipse class="v-oreja" cx="90" cy="41" rx="2.7" ry="5"/>
        <ellipse class="v-oreja" cx="130" cy="41" rx="2.7" ry="5"/>
        <circle class="v-perla" cx="90.2" cy="47.6" r="1.8"/>
        <circle class="v-perla" cx="129.8" cy="47.6" r="1.8"/>
    </g>
    <path class="v-cara" d="M110 14 C97 14 90 23 90 36 C90 47 94.5 56 100.5 61.5 C104 64.8 107 66 110 66 C113 66 116 64.8 119.5 61.5 C125.5 56 130 47 130 36 C130 23 123 14 110 14 Z"/>
    <path class="v-contorno" d="M90 36 C90 47 94.5 56 100.5 61.5 C104 64.8 107 66 110 66 C106.5 64 100 60 96.5 53 C93.6 47.5 92 42 91.8 36 Z M130 36 C130 47 125.5 56 119.5 61.5 C116 64.8 113 66 110 66 C113.5 64 120 60 123.5 53 C126.4 47.5 128 42 128.2 36 Z"/>
    <path class="v-pomulo" d="M94 43 C96 50 100 55 105 58 M126 43 C124 50 120 55 115 58"/>
    <ellipse class="v-rubor" cx="97" cy="47.6" rx="5.6" ry="3.4"/>
    <ellipse class="v-rubor" cx="123" cy="47.6" rx="5.6" ry="3.4"/>
    <ellipse class="v-luz" cx="110" cy="42.5" rx="1.6" ry="5"/>
    <ellipse class="v-luz" cx="110" cy="62.2" rx="3.6" ry="1.4"/>

    <g class="v-cabello">
        <path class="v-frente" d="M100 12.6 C109 11 123 14 129.4 28 C130.6 34 130.4 41 129.4 46 C128 36 122.6 28 114.6 25.4 C108 23.4 102.6 19.4 100 12.6 Z"/>
        <path class="v-frente" d="M100 12.6 C94.5 14 89.6 22 89.8 32 C90 40 91 46 92 50 C93.4 43 94.2 36 96.4 29.6 C98 25 99.6 18.6 100 12.6 Z"/>
        <path class="v-brillo-pelo" d="M103 15.4 C110 14.4 119 17 124.6 25"/>
        <g class="v-suelto">
            <path class="v-frente" d="M89.8 32 C90 44 90.6 52 92.6 60 C88 56 86.4 44 89.8 32 Z M130 34 C132 46 131.6 56 129 62 C127.4 52 128.4 42 130 34 Z"/>
            <path class="v-brillo-pelo" d="M91 60 C89 68 93 74 90 84 M129 60 C131 68 127 74 130 84"/>
        </g>
    </g>

    <g class="v-cejas">
        <path d="M94.2 31.6 C97.6 27 104 26.2 107.6 29.4 C103.8 28.2 98.2 29.4 94.2 31.6 Z"/>
        <path d="M125.8 31.6 C122.4 27 116 26.2 112.4 29.4 C116.2 28.2 121.8 29.4 125.8 31.6 Z"/>
    </g>
    <g class="v-ojos">
        <g class="v-ojo">
            <path class="v-esclera" d="M94.6 36.6 C97.5 33.4 103 33 106.6 37.2 C103.5 40 98 40 94.6 36.6 Z"/>
            <circle class="v-iris" cx="100.9" cy="36.5" r="2.9"/>
            <circle class="v-pupila" cx="100.9" cy="36.5" r="1.25"/>
            <circle class="v-brillo" cx="101.9" cy="35.6" r=".85"/>
            <path class="v-parpado" d="M93.6 37.2 C96.8 32.6 103 32.2 107 37 M94.6 36.4 L92.8 35.2"/>
            <path class="v-pliegue" d="M95.6 33.6 C98.6 30.8 103.4 30.8 106.2 34"/>
            <path class="v-pestana-baja" d="M96.8 38.8 C99.6 40.2 103.2 39.8 105.6 38"/>
        </g>
        <g class="v-ojo">
            <path class="v-esclera" d="M125.4 36.6 C122.5 33.4 117 33 113.4 37.2 C116.5 40 122 40 125.4 36.6 Z"/>
            <circle class="v-iris" cx="119.1" cy="36.5" r="2.9"/>
            <circle class="v-pupila" cx="119.1" cy="36.5" r="1.25"/>
            <circle class="v-brillo" cx="120.1" cy="35.6" r=".85"/>
            <path class="v-parpado" d="M126.4 37.2 C123.2 32.6 117 32.2 113 37 M125.4 36.4 L127.2 35.2"/>
            <path class="v-pliegue" d="M124.4 33.6 C121.4 30.8 116.6 30.8 113.8 34"/>
            <path class="v-pestana-baja" d="M123.2 38.8 C120.4 40.2 116.8 39.8 114.4 38"/>
        </g>
    </g>
    <g class="v-lentes">
        <rect class="v-lente" x="92.4" y="30.2" width="16.4" height="12" rx="3.8"/>
        <rect class="v-lente" x="111.2" y="30.2" width="16.4" height="12" rx="3.8"/>
        <path class="v-montura" d="M108.8 34 Q110 32.8 111.2 34 M92.4 32.6 L89.6 31.8 M127.6 32.6 L130.4 31.8"/>
        <path class="v-reflejo" d="M95.4 32.4 L98.6 32.4 M114.2 32.4 L117.4 32.4"/>
    </g>
    <path class="v-nariz-sombra" d="M108.6 40 C107.2 44 106.6 47 106.8 49.2 C107.8 47.6 108.6 45 109.2 41 Z M111.4 40 C112.8 44 113.4 47 113.2 49.2 C112.4 47.6 111.4 45 110.8 41 Z"/>
    <path class="v-nariz" d="M107.6 49.6 C109 51 111 51 112.4 49.6"/>
    <ellipse class="v-fosa" cx="108" cy="49.7" rx=".85" ry=".5"/>
    <ellipse class="v-fosa" cx="112" cy="49.7" rx=".85" ry=".5"/>

    <g class="v-boca">
        <g class="v-boca-sonrisa">
            <path class="v-labio v-labio-sup" d="M102.6 55.4 C104.8 53.4 107.8 53 110 54.2 C112.2 53 115.2 53.4 117.6 54.8 C114.6 56.2 112.4 56.8 110 56.8 C107.6 56.8 105 56.6 102.6 55.4 Z"/>
            <path class="v-labio v-labio-inf" d="M103.2 55.8 C106.4 57 113.6 57 117.2 55.2 C115.8 60.6 113 62 110 62 C107 62 104.4 60.6 103.2 55.8 Z"/>
            <path class="v-boca-linea" d="M102.4 55.4 C105.4 57.4 114.6 57.4 118 54.6"/>
            <path class="v-brillo-labio" d="M106 59.4 Q110 60.8 114 59.2"/>
        </g>
        <g class="v-boca-triste">
            <path class="v-labio v-labio-sup" d="M102.6 57 C105 55.2 107.8 54.8 110 56 C112.2 54.8 115 55.2 117.4 57 C114.6 57.8 112.4 58 110 58 C107.6 58 105.4 57.8 102.6 57 Z"/>
            <path class="v-labio v-labio-inf" d="M103 57.4 C106.6 58.2 113.4 58.2 117 57.4 C115.6 61.4 113 62.2 110 62.2 C107 62.2 104.4 61.4 103 57.4 Z"/>
            <path class="v-boca-linea" d="M102.8 57.2 C106 56.8 114 56.8 117.2 57.2"/>
        </g>
        <g class="v-boca-abierta">
            <path class="v-boca-hueco" d="M102.4 55.4 C105 53.8 107.6 53.6 110 54.4 C112.4 53.6 115 53.8 117.6 55.4 C116.6 61.8 113.6 63.2 110 63.2 C106.4 63.2 103.4 61.8 102.4 55.4 Z"/>
            <path class="v-dientes" d="M104.4 55.8 C107 54.8 113 54.8 115.6 55.8 C113 57.6 107 57.6 104.4 55.8 Z"/>
            <path class="v-labio-contorno" d="M101.8 55.4 C104.4 53.2 107.6 52.8 110 54.2 C112.4 52.8 115.6 53.2 118.2 55.4 M102.6 55.8 C104 62 107 63.6 110 63.6 C113 63.6 116 62 117.4 55.8"/>
        </g>
    </g>
</g>
