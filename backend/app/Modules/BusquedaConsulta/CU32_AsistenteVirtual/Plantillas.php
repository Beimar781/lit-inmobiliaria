<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

/** CU32: mensajes fijos del asistente y botones de sugerencia. */
final class Plantillas
{
    public const VACIO = 'Escribe tu consulta para que pueda ayudarte.';
    public const LARGO = 'Tu mensaje es demasiado largo (máximo 300 caracteres).';
    public const SALUDO = '¡Hola! Soy Vale, tu asesora virtual de LIT Inmobiliaria. Cuéntame qué buscas: zona, tipo de propiedad y presupuesto, o pídeme las novedades.';
    public const AYUDA = 'Puedo recomendarte propiedades disponibles según la zona, el tipo, el presupuesto y los dormitorios. También puedo mostrarte las novedades y las que bajaron de precio.';
    public const AGRADECIMIENTO = '¡Con gusto! Si quieres ver otra opción, dime qué te gustaría cambiar.';
    public const RESULTADOS = 'Encontré {n} propiedad(es) que se ajustan a lo que buscas:';
    public const ALTERNATIVAS = 'No encontré propiedades con exactamente esos criterios, pero estas se acercan:';
    public const SIN_NINGUNA = 'Por ahora no tengo propiedades disponibles con esos criterios. Prueba con otra zona o con un presupuesto mayor.';
    public const NOVEDADES = 'Estas son las propiedades nuevas de los últimos {dias} días:';
    public const SIN_NOVEDADES = 'No hay propiedades nuevas en los últimos {dias} días. Estas son las más recientes:';
    public const REBAJAS = 'Estas propiedades bajaron de precio:';
    public const SIN_REBAJAS = 'Por ahora no hay propiedades con rebaja de precio.';
    public const NO_ENTENDIDO = 'No entendí tu consulta. Puedes decirme la zona, el tipo de propiedad y tu presupuesto, por ejemplo: «casa en Equipetrol hasta 150000».';
    public const SOLO_PROPIEDADES = 'Solo puedo ayudarte con las propiedades disponibles de LIT Inmobiliaria. No tengo acceso a datos de propietarios ni de clientes.';
    public const REINICIO = 'Listo, empecemos de nuevo. ¿Qué estás buscando?';
    public const MUY_RAPIDO = 'Estás enviando mensajes muy rápido. Espera unos segundos.';

    public const INICIALES = ['Ver novedades', 'Casas en venta', 'Departamentos en alquiler', 'Propiedades más baratas'];
    public const CON_RESULTADOS = ['Más barata', 'En otra zona', 'Ver novedades', 'Empezar de nuevo'];
    public const SIN_RESULTADOS = ['En otra zona', 'Ver novedades', 'Propiedades más baratas', 'Empezar de nuevo'];
}
