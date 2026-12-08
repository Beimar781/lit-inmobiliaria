<?php

namespace App\Support\DatosDemo;

use Carbon\CarbonImmutable;

/**
 * Datos ficticios del Ciclo 5, para que el asistente (CU32) y el panel de indicadores (CU33) se vean llenos.
 * Solo agrega filas nuevas y todo cuelga de marcas propias (ver MarcasDemo), así se puede quitar sin tocar lo demás.
 * Fechas relativas al día en que se genera y semilla fija: el mismo día da siempre lo mismo.
 */
final class PlanDeDatosCiclo5
{
    private const PROPIETARIO = MarcasDemo::PREFIJO_CICLO5 . 'Constructora Piraí';

    /** Zonas de las consultas al asistente con su peso: Equipetrol y otras tres aparecen más. */
    private const ZONAS = ['Equipetrol' => 30, 'Sirari' => 18, 'Urbarí' => 16, 'Las Palmas' => 14, 'Centro' => 8, 'Zona Norte' => 7, 'Hamacas' => 7];

    private Azar $azar;
    private CarbonImmutable $hoy;
    /** @var array<int, array> */
    private array $ops = [];
    /** @var array<int, array> */
    private array $props = [];
    /** @var array<int, string> correos de los clientes */
    private array $clientes = [];

    public function __construct(CarbonImmutable $hoy, private readonly int $semilla = 5)
    {
        $this->hoy = $hoy->startOfDay();
    }

    /** @return array<int, array{tabla: string, fila: array, clave: ?array, visita: ?array}> */
    public function construir(): array
    {
        $this->azar = new Azar($this->semilla);
        $this->ops = [];
        $this->props = [];
        $this->clientes = [];

        $this->propiedades();
        $this->clientes();
        $this->contratosPagosYResenas();
        $this->intereses();
        $this->visitas();
        $this->conversaciones();

        return $this->ops;
    }

    private function agregar(string $tabla, array $fila, ?array $clave = null, ?array $visita = null): void
    {
        $this->ops[] = compact('tabla', 'fila', 'clave', 'visita');
    }

    private function fecha(int $atras): string
    {
        return $this->hoy->subDays($atras)->format('Y-m-d');
    }

    private function momento(int $atras, ?int $hora = null): string
    {
        return $this->hoy->subDays($atras)->setTime($hora ?? $this->azar->entero(8, 18), $this->azar->entero(0, 59), $this->azar->entero(0, 59))
            ->format('Y-m-d H:i:s');
    }

    private function propiedad(int $n): Ref
    {
        return Ref::fila('propiedad', ['titulo' => $this->props[$n]['titulo']]);
    }

    private function cliente(int $i): Ref
    {
        return Ref::fila('cliente', ['email' => $this->clientes[$i]]);
    }

    private function json(array $datos): string
    {
        return json_encode($datos, JSON_UNESCAPED_UNICODE);
    }

    private function propiedades(): void
    {
        $this->agregar('propietario', [
            'nombre' => self::PROPIETARIO, 'telefono' => '33112233', 'email' => 'pirai@demo.lit.test',
            'direccion' => 'Av. San Martín 2500, Santa Cruz de la Sierra',
        ], ['nombre' => self::PROPIETARIO]);

        // n => [título, categoría, operación, sector, lat, lng, precio, precio anterior (rebaja), superficie, hab., baños, agente, días desde el registro, estado]
        $catalogo = [
            1 => ['Departamento de estreno con balcón en Equipetrol', 'Departamento', 'Venta', 'Equipetrol', -17.7630, -63.1980, 112000, 120000, 95, 2, 2, 1, 4, 'DISPONIBLE'],
            2 => ['Casa nueva con piscina en Sirari', 'Casa', 'Venta', 'Sirari', -17.7680, -63.1860, 189000, 198000, 340, 4, 4, 2, 7, 'DISPONIBLE'],
            3 => ['Departamento nuevo en alquiler en Urbarí', 'Departamento', 'Alquiler', 'Urbarí', -17.7976, -63.1973, 480, 550, 70, 2, 1, 3, 11, 'DISPONIBLE'],
            4 => ['Oficina recién terminada en Las Palmas', 'Oficina', 'Alquiler', 'Las Palmas', -17.8009, -63.1962, 650, null, 80, null, 2, 4, 14, 'DISPONIBLE'],
            5 => ['Casa remodelada de 3 dormitorios en el Centro', 'Casa', 'Venta', 'Centro', -17.7850, -63.1790, 138000, null, 260, 3, 2, 5, 18, 'DISPONIBLE'],
            6 => ['Departamento alquilado frente al parque en Hamacas', 'Departamento', 'Alquiler', 'Hamacas', -17.8100, -63.1900, 450, null, 75, 2, 1, 1, 360, 'ALQUILADO'],
            7 => ['Local alquilado sobre avenida en Zona Oeste', 'Local Comercial', 'Alquiler', 'Zona Oeste', -17.7850, -63.2150, 700, null, 90, null, 1, 2, 200, 'ALQUILADO'],
            8 => ['Casa vendida con garaje doble en Barrio Lindo', 'Casa', 'Venta', 'Barrio Lindo', -17.7790, -63.1650, 96000, null, 220, 3, 2, 3, 90, 'VENDIDO'],
        ];

        foreach ($catalogo as $n => [$titulo, $categoria, $tipo, $sector, $lat, $lng, $precio, $anterior, $superficie, $hab, $banos, $agente, $dias, $estado]) {
            $direccion = "Calle Piraí #{$n}00 (referencial)";
            $registro = $this->momento($dias);
            $this->props[$n] = compact('titulo', 'tipo', 'precio', 'agente', 'estado');

            $this->agregar('ubicacion', [
                'ciudad' => config('santacruz.ciudad'), 'zona' => $sector, 'direccion' => $direccion,
                'latitud' => number_format($lat, 7, '.', ''), 'longitud' => number_format($lng, 7, '.', ''),
            ], ['direccion' => $direccion]);

            $this->agregar('propiedad', [
                'idpropietario' => Ref::fila('propietario', ['nombre' => self::PROPIETARIO]),
                'idcategoria' => Ref::categoria($categoria),
                'idubicacion' => Ref::fila('ubicacion', ['direccion' => $direccion]),
                'idusuario' => Ref::agente($agente),
                'titulo' => $titulo,
                'descripcion' => 'Inmueble con buenos acabados, bien iluminado y con acceso rápido a las avenidas principales.',
                'precio' => $precio,
                'tipopropiedad' => $tipo,
                'estadopropiedad' => $estado,
                'superficie' => $superficie,
                'areaconstruida' => $superficie,
                'habitaciones' => $hab,
                'banos' => $banos,
                'antiguedad' => 1,
                'sector' => $sector,
                'fecharegistro' => $registro,
            ], ['titulo' => $titulo]);

            $this->agregar('historial', [
                'tipo' => 'REGISTRO', 'valoranterior' => null,
                'valoractual' => $this->json(['titulo' => $titulo, 'precio' => number_format($anterior ?? $precio, 2, '.', ''), 'tipo' => $tipo, 'estado' => 'DISPONIBLE', 'zona' => $sector]),
                'motivo' => null, 'fecha' => $registro, 'idusuario' => Ref::agente($agente), 'idpropiedad' => $this->propiedad($n),
            ]);

            // Rebajas: con el mismo formato que usa HistorialService (CU6), para el asistente y el CU31.
            if ($anterior !== null) {
                $this->agregar('historial', [
                    'tipo' => 'MODIFICACION',
                    'valoranterior' => $this->json(['precio' => number_format($anterior, 2, '.', '')]),
                    'valoractual' => $this->json(['precio' => number_format($precio, 2, '.', '')]),
                    'motivo' => null, 'fecha' => $this->momento(max(1, $dias - 3)), 'idusuario' => Ref::agente($agente), 'idpropiedad' => $this->propiedad($n),
                ]);
            }
        }
    }

    private function clientes(): void
    {
        $nombres = [
            ['Joaquín', 'Melgar'], ['Mariela', 'Ortiz'], ['Boris', 'Landívar'], ['Ximena', 'Aguilera'], ['Rubén', 'Serrate'], ['Noelia', 'Pedraza'],
            ['Diego', 'Callaú'], ['Rocío', 'Manrique'], ['Franz', 'Urenda'], ['Elisa', 'Montero'], ['Kevin', 'Vaca'], ['Jimena', 'Ardaya'],
            ['Samuel', 'Pinto'], ['Lorena', 'Áñez'], ['Adrián', 'Cronenbold'], ['Susana', 'Limpias'],
        ];
        // Los 3 primeros tienen contrato; el resto recorre todas las etapas del embudo.
        $etapas = ['CERRADO', 'CERRADO', 'CERRADO', 'NUEVO', 'NUEVO', 'NUEVO', 'NUEVO', 'CONTACTADO', 'CONTACTADO', 'CONTACTADO',
            'EN_NEGOCIACION', 'EN_NEGOCIACION', 'CERRADO', 'DESCARTADO', 'NUEVO', 'CONTACTADO'];
        $registros = [340, 175, 25, 14, 15, 16, 17, 18, 20, 22, 24, 26, 27, 29, 45, 70];

        foreach ($nombres as $i => [$nombre, $apellido]) {
            $correo = strtolower(strtr("{$nombre}.{$apellido}", ['í' => 'i', 'é' => 'e', 'á' => 'a', 'ó' => 'o', 'ú' => 'u', 'Á' => 'a'])) . MarcasDemo::DOMINIO_CICLO5;
            $this->clientes[$i] = $correo;

            $this->agregar('cliente', [
                'nombre' => "{$nombre} {$apellido}",
                'email' => $correo,
                'telefono' => '7' . $this->azar->entero(1000000, 9999999),
                'tipocliente' => $i === 2 ? 'Comprador' : ($i < 2 ? 'Inquilino' : $this->azar->elegir(['Comprador', 'Inversionista', 'Inquilino'])),
                'estadoseguimiento' => $etapas[$i],
                'idusuario' => Ref::agente($i < 3 ? $this->props[6 + $i]['agente'] : ($i % 5) + 1),
                'fecharegistro' => $this->momento($registros[$i]),
                'estado' => 'activo',
            ], ['email' => $correo]);
        }
    }

    private function contratosPagosYResenas(): void
    {
        // [propiedad, cliente, días desde el inicio, tipo, monto, días hasta el fin (null = sin fin), pagos [días atrás, monto]]
        $cuotas = fn (int $primero, int $cantidad, int $monto) => array_map(fn (int $k) => [max(1, $primero - 30 * $k), $monto], range(0, $cantidad - 1));
        $contratos = [
            [6, 0, 335, 'Alquiler', 5400, 11, $cuotas(333, 12, 450)],
            [7, 1, 170, 'Alquiler', 4200, 23, $cuotas(168, 6, 700)],
            [8, 2, 12, 'Venta', 94000, null, [[11, 15000], [3, 9000]]],
        ];

        $pagos = [];
        foreach ($contratos as [$n, $i, $inicio, $tipo, $monto, $fin, $lista]) {
            $clave = ['cliente' => $this->clientes[$i], 'propiedad' => $this->props[$n]['titulo']];

            $this->agregar('contrato', [
                'idpropiedad' => $this->propiedad($n), 'idcliente' => $this->cliente($i), 'idusuario' => Ref::agente($this->props[$n]['agente']),
                'idreserva' => null, 'tipocontrato' => $tipo, 'monto' => $monto, 'fechainicio' => $this->fecha($inicio),
                'fechafin' => $fin === null ? null : $this->fecha(-$fin), 'estado' => 'VIGENTE',
            ], $clave);

            $this->agregar('historial', [
                'tipo' => 'CAMBIO_ESTADO', 'valoranterior' => $this->json(['estado' => 'DISPONIBLE']),
                'valoractual' => $this->json(['estado' => $this->props[$n]['estado']]), 'motivo' => 'Contrato registrado',
                'fecha' => $this->momento($inicio, 17), 'idusuario' => Ref::agente($this->props[$n]['agente']), 'idpropiedad' => $this->propiedad($n),
            ]);

            foreach ($lista as [$dia, $cuota]) {
                $fecha = $this->momento($dia);
                $pagos[] = [
                    'tabla' => 'pago', 'visita' => null, 'clave' => $clave + ['fechapago' => $fecha],
                    'fila' => [
                        'idcontrato' => Ref::fila('contrato', $clave), 'monto' => $cuota, 'moneda' => 'USD', 'tipocambio' => null, 'fechapago' => $fecha,
                        'comprobante' => Ref::comprobante('CP', 'pago'), 'estado' => 'PAGADO', 'montousd' => $cuota, 'metodo' => 'EFECTIVO',
                        'idusuario' => Ref::asistente(),
                    ],
                ];
            }
        }

        // En orden de fecha, para que los comprobantes crezcan con el tiempo.
        usort($pagos, fn ($a, $b) => strcmp($a['fila']['fechapago'], $b['fila']['fechapago']));
        array_push($this->ops, ...$pagos);

        foreach ([[6, 0, 5, 'Excelente ubicación y trato muy amable.'], [7, 1, 3, 'Buen local, aunque falta estacionamiento.'], [8, 2, 4, null]] as [$n, $i, $puntos, $comentario]) {
            $this->agregar('resena', [
                'idpropiedad' => $this->propiedad($n), 'idcliente' => $this->cliente($i), 'puntuacion' => $puntos,
                'comentario' => $comentario, 'fecha' => $this->momento($this->azar->entero(1, 9)),
            ]);
        }
    }

    private function intereses(): void
    {
        // Equipetrol (1), Sirari (2) y Urbarí (3) reciben más "Me interesa".
        $reparto = [1, 1, 1, 1, 2, 2, 2, 3, 3, 4, 5, 1, 2];

        foreach ($reparto as $k => $n) {
            $i = 3 + $k; // un cliente distinto por cada "Me interesa"
            $this->agregar('interes', [
                'idpropiedad' => $this->propiedad($n), 'idcliente' => $this->cliente($i),
                'mensaje' => 'Me interesa conocer más detalles de esta propiedad.', 'fecha' => $this->fecha($this->azar->entero(0, 3)),
            ]);
        }
    }

    private function visitas(): void
    {
        // [propiedad, cliente, días atrás (negativo = futura), hora, estado]
        $visitas = [
            [1, 3, 1, 9, 'REALIZADA'], [1, 4, 3, 10, 'REALIZADA'], [1, 5, -3, 11, 'PROGRAMADA'], [2, 6, 2, 15, 'REALIZADA'],
            [2, 7, 5, 16, 'CANCELADA'], [2, 8, -5, 10, 'PROGRAMADA'], [3, 9, 4, 9, 'REALIZADA'], [3, 10, 8, 11, 'REALIZADA'],
            [3, 11, -2, 14, 'PROGRAMADA'], [4, 12, 6, 15, 'CANCELADA'], [4, 13, 9, 17, 'REALIZADA'], [5, 14, 10, 8, 'REALIZADA'],
            [5, 15, -8, 9, 'PROGRAMADA'], [5, 3, 13, 12, 'REALIZADA'],
            [1, 6, 0, 17, 'PROGRAMADA'], [3, 8, 0, 18, 'PROGRAMADA'], // de hoy: el gráfico de visitas llega hasta hoy
        ];

        foreach ($visitas as [$n, $i, $dia, $hora, $estado]) {
            $fecha = $this->fecha($dia);
            $horaTexto = sprintf('%02d:30:00', $hora);

            $this->agregar('visita', [
                'idpropiedad' => $this->propiedad($n), 'idcliente' => $this->cliente($i), 'fecha' => $fecha, 'hora' => $horaTexto, 'estado' => $estado,
                'observacion' => null, 'motivo' => $estado === 'CANCELADA' ? 'El cliente no pudo asistir.' : null,
            ], null, ['agente' => Ref::agente($this->props[$n]['agente']), 'fecha' => $fecha, 'hora' => $horaTexto]);
        }
    }

    private function conversaciones(): void
    {
        // Más consultas los fines de semana.
        $dias = [];
        for ($d = 1; $d <= 29; $d++) {
            $dias[$d] = $this->hoy->subDays($d)->isWeekend() ? 3 : 1;
        }

        $frases = [
            ['buscar', 'Busco departamento en %s', 'Departamento', 'Venta'],
            ['buscar', 'Casa en venta en %s', 'Casa', 'Venta'],
            ['buscar', 'Departamento en alquiler por %s', 'Departamento', 'Alquiler'],
            ['buscar', 'Oficina en alquiler en %s', 'Oficina', 'Alquiler'],
        ];

        for ($c = 1; $c <= 60; $c++) {
            $token = MarcasDemo::PREFIJO_TOKEN . str_pad((string) $c, 3, '0', STR_PAD_LEFT);
            $zona = (string) $this->azar->ponderado(self::ZONAS);
            [, $frase, $tipo, $operacion] = $this->azar->elegir($frases);
            $dia = (int) $this->azar->ponderado($dias);
            $inicio = $this->hoy->subDays($dia)->setTime($this->azar->entero(8, 22), $this->azar->entero(0, 50), $this->azar->entero(0, 59));
            $intercambios = $c % 2 === 0 ? 2 : 1; // 30 con 2 mensajes y 30 con 4: 180 en total
            $fin = $inicio->addMinutes($intercambios * 2);

            $this->agregar('conversacion', [
                'token' => $token,
                'preferencias' => $this->json(['operacion' => $operacion, 'tipo' => $tipo, 'zona' => $zona]),
                'zona' => $zona,
                'fechainicio' => $inicio->format('Y-m-d H:i:s'),
                'fechaultima' => $fin->format('Y-m-d H:i:s'),
            ], ['token' => $token]);

            for ($k = 0; $k < $intercambios; $k++) {
                $momento = $inicio->addMinutes($k * 2);
                $this->mensaje($token, 'USUARIO', $k === 0 ? sprintf($frase, $zona) : $this->azar->elegir(['Más barata', 'Ver novedades', 'En otra zona']), null, $momento);
                $this->mensaje($token, 'ASISTENTE', 'Estas opciones se ajustan a lo que buscas:', $this->azar->probabilidad(80) ? 'IA' : 'BASICO', $momento->addSeconds(4));
            }
        }
    }

    private function mensaje(string $token, string $emisor, string $texto, ?string $origen, CarbonImmutable $fecha): void
    {
        $this->agregar('mensajeasistente', [
            'idconversacion' => Ref::fila('conversacion', ['token' => $token]), 'emisor' => $emisor, 'texto' => $texto,
            'propiedades' => null, 'origen' => $origen, 'fecha' => $fecha->format('Y-m-d H:i:s'),
        ]);
    }
}
