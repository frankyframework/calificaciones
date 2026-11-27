(function ($) {
    function cargarSiguienteLote(elemento) {
        var $carga = $(elemento);
        if ($carga.data('cargando')) return;

        $carga.data('cargando', true).addClass('is-loading').text('Cargando más opiniones…');
        var varsAjax = [
            $carga.data('seccion'),
            $carga.data('tabla'),
            $carga.data('id'),
            $carga.data('pagina')
        ];
        var consulta = { 'function': 'ajax_calificaciones_getComentarios', vars_ajax: varsAjax };
        pasarelaAjax('GET', consulta, 'calificaciones_agregarComentariosHTML', varsAjax, null);
    }

    window.calificaciones_agregarComentariosHTML = function (respuesta, seccion, tabla, id, pagina) {
        var datos;
        try {
            datos = typeof respuesta === 'string' ? JSON.parse(respuesta) : respuesta;
        } catch (error) {
            datos = null;
        }

        var $carga = $('[data-calificaciones-carga]').filter(function () {
            return String($(this).data('seccion')) === String(seccion)
                && String($(this).data('tabla')) === String(tabla)
                && String($(this).data('id')) === String(id)
                && String($(this).data('pagina')) === String(pagina);
        }).first();
        if (!$carga.length) return;

        if (!datos || !datos.html) {
            $carga.removeClass('is-loading').text('No se pudieron cargar más opiniones. Desplázate para intentar de nuevo.');
            $carga.data('cargando', false);
            return;
        }

        $carga.siblings('.calificaciones-comentarios__lista').append(datos.html);
        if (datos.hay_mas) {
            $carga.data('pagina', parseInt(pagina, 10) + 1)
                .removeClass('is-loading')
                .text('Desplázate para ver más opiniones');
            $carga.data('cargando', false);
        } else {
            $carga.remove();
        }
    };

    $(function () {
        if (!('IntersectionObserver' in window)) {
            $(window).on('scroll.calificaciones', function () {
                $('[data-calificaciones-carga]').each(function () {
                    if (this.getBoundingClientRect().top < window.innerHeight + 250) {
                        cargarSiguienteLote(this);
                    }
                });
            });
            $(window).triggerHandler('scroll.calificaciones');
            return;
        }
        var observador = new IntersectionObserver(function (entradas) {
            entradas.forEach(function (entrada) {
                if (entrada.isIntersecting) cargarSiguienteLote(entrada.target);
            });
        }, { rootMargin: '250px 0px' });

        $('[data-calificaciones-carga]').each(function () { observador.observe(this); });
    });
})(jQuery);
