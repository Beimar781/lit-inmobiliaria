// Voz del navegador, compartida por los reportes (CU20) y el asistente virtual (CU32).
(function () {
    window.LitVoz = {
        Reconocimiento: window.SpeechRecognition || window.webkitSpeechRecognition,
        sintesis: 'speechSynthesis' in window,

        // La mejor voz en español que tenga el navegador.
        elegirVoz: function () {
            var voces = window.speechSynthesis.getVoices().filter(function (v) { return /^es/i.test(v.lang); });
            var orden = ['es-BO', 'es-MX', 'es-US', 'es-419', 'es-AR', 'es-ES'];
            for (var i = 0; i < orden.length; i++) {
                var v = voces.filter(function (x) { return x.lang.replace('_', '-') === orden[i]; })[0];
                if (v) { return v; }
            }
            return voces[0] || null;
        },

        // Una voz de mujer en español (CU32, Vale): primero es-419, es-MX y es-US, luego es-ES y el resto. Si ninguna se reconoce
        // como femenina, la mejor voz en español; si no hay ninguna en español, null (el navegador usa la suya).
        elegirVozFemenina: function () {
            var voces = window.speechSynthesis.getVoices().filter(function (v) { return /^es/i.test(v.lang); });
            if (!voces.length) { return null; }
            var mujer = /female|mujer|femenin|sabina|dalia|helena|laura|paulina|m[oó]nica|salome|paola|elena|luc[ií]a|paloma|marisol|camila|valentina|elvira|mar[ií]a|carmen|jimena|ximena|catalina|andrea|sofia|sof[ií]a|isabella|elsa|abril|renata|lola|nuria|gabriela|marina|esperanza|zira|soledad|ines/i;
            var hombre = /\bmale\b|hombre|masculin|raul|raúl|jorge|pablo|alvaro|álvaro|alonso|diego|juan|carlos|gonzalo|tomas|tomás|emilio|lorenzo|enrique|miguel|guillermo|andres|andrés|ricardo|sergio|santiago|mateo|daniel|javier|david/i;
            var orden = ['es-419', 'es-MX', 'es-US', 'es-ES', 'es-BO', 'es-CO', 'es-AR', 'es-CL', 'es-PE', 'es-VE'];
            var rango = function (v) {
                var i = orden.indexOf(v.lang.replace('_', '-'));
                return i < 0 ? orden.length : i;
            };
            var femeninas = voces.filter(function (v) { return mujer.test(v.name) && !hombre.test(v.name); });
            var candidatas = femeninas.length ? femeninas : voces.filter(function (v) { return !hombre.test(v.name); });
            if (!candidatas.length) { candidatas = voces; }
            candidatas.sort(function (a, b) { return rango(a) - rango(b); });
            return candidatas[0];
        }
    };
})();
