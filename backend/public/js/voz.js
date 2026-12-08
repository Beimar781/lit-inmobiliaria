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
        }
    };
})();
