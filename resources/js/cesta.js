/**
 * Añadido desde la carta sin abandonar el producto (RF-03). El formulario
 * conserva su envío normal cuando no se carga este módulo.
 */
/** @type {HTMLElement|null} Aviso visible con enlace a la cesta. */
const avisos = document.querySelector('.avisos-cesta');
/** @type {Promise<void>} Envíos en orden para conservar las unidades de la sesión. */
let pendiente = Promise.resolve();
/** @type {HTMLButtonElement|undefined} Destino del foco al cerrar el aviso. */
let ultimoBoton;

/**
 * Muestra el resultado sin mover el foco y lo anuncia en la región accesible,
 * que permanece en el documento incluso cuando el aviso visible está cerrado.
 * @param {string} mensaje Texto del servidor o de un fallo de conexión.
 * @returns {void}
 */
function mostrarAviso(mensaje) {
    const aviso = avisos.querySelector('[data-plantilla-aviso]').content.firstElementChild.cloneNode(true);
    aviso.querySelector('[data-mensaje-cesta]').textContent = mensaje;
    avisos.append(aviso);
    const anuncio = document.querySelector('[data-anuncio-cesta]');
    anuncio.textContent = '';
    requestAnimationFrame(() => { anuncio.textContent = mensaje; });
    let cierre;
    const cerrar = () => {
        clearTimeout(cierre);
        if (aviso.contains(document.activeElement)) ultimoBoton?.focus({ preventScroll: true });
        aviso.classList.add('desapareciendo');
        setTimeout(() => aviso.remove(), 400);
    };
    aviso.querySelector('[data-cerrar-aviso]').addEventListener('click', cerrar);
    cierre = setTimeout(() => {
        if (!aviso.contains(document.activeElement)) cerrar();
    }, 5000);
}

/**
 * Envía una unidad y espera como máximo quince segundos. Los errores HTTP,
 * de conexión o de lectura de la respuesta se traducen en un aviso; no se
 * reintenta porque el servidor podría haber guardado ya el cambio.
 * @param {HTMLFormElement} formulario Incluye el producto y el campo CSRF.
 * @param {HTMLButtonElement} boton Contiene el texto marcado con data-texto-boton.
 * @returns {Promise<void>} Se resuelve después de devolver el botón a su estado disponible.
 */
async function anadir(formulario, boton) {
    const texto = boton.querySelector('[data-texto-boton]');
    if (texto) texto.textContent = 'Añadiendo…';
    const cancelacion = new AbortController();
    const plazo = setTimeout(() => cancelacion.abort(), 15000);

    try {
        const respuesta = await fetch(formulario.action, {
            method: 'POST',
            body: new FormData(formulario),
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: cancelacion.signal,
        });
        if (respuesta.status === 419) {
            mostrarAviso('La sesión ha caducado. Recarga la página antes de seguir añadiendo productos.');
            return;
        }
        const resultado = await respuesta.json();
        if (respuesta.ok && Number.isInteger(resultado.cantidad)) {
            document.querySelectorAll('[data-contador-cesta]').forEach((contador) => {
                contador.textContent = resultado.cantidad;
            });
            const controles = formulario.closest('[data-controles-carta]');
            if (controles && Number.isInteger(resultado.unidades)) {
                const unidades = resultado.unidades;
                const anadir = controles.querySelector('[data-anadir-cesta]');
                const grupo = controles.querySelector('[data-unidades-carta]');
                const menos = controles.querySelector('[data-unidades-menos]');
                const mas = controles.querySelector('[data-unidades-mas]');
                anadir.hidden = unidades > 0;
                grupo.hidden = unidades === 0;
                controles.querySelector('[data-cantidad-producto]').textContent = unidades;
                menos.value = Math.max(0, unidades - 1);
                mas.value = unidades + 1;
                mas.form.querySelector('button').disabled = unidades >= 20;
                if (formulario.hidden || formulario.closest('[hidden]')) {
                    (unidades ? mas.form.querySelector('button') : anadir.querySelector('button')).focus({ preventScroll: true });
                } else if (boton.disabled) {
                    (unidades >= 20 ? menos.form.querySelector('button') : mas.form.querySelector('button')).focus({ preventScroll: true });
                }
            }
            mostrarAviso(resultado.mensaje);
        } else if (respuesta.status === 422 && typeof resultado.mensaje === 'string') {
            mostrarAviso(resultado.mensaje);
        } else {
            mostrarAviso('No hemos podido confirmar el cambio. Revisa la cesta antes de volver a añadir.');
        }
    } catch {
        // La petición puede haber llegado al servidor: repetirla podría sumar dos veces.
        mostrarAviso('No hemos podido confirmar el cambio. Revisa la cesta antes de volver a añadir.');
    } finally {
        clearTimeout(plazo);
        if (texto) texto.textContent = 'Añadir';
        boton.removeAttribute('aria-disabled');
        formulario.removeAttribute('aria-busy');
    }
}

document.querySelectorAll('[data-anadir-cesta], [data-cambio-cesta]').forEach((formulario) => {
    formulario.addEventListener('submit', (evento) => {
        if (!avisos || !window.fetch) return;
        evento.preventDefault();
        const boton = formulario.querySelector('button[type="submit"]');
        if (boton.getAttribute('aria-disabled') === 'true') return;
        ultimoBoton = boton;
        boton.setAttribute('aria-disabled', 'true');
        formulario.setAttribute('aria-busy', 'true');
        // Una cola evita que dos respuestas sobrescriban la misma sesión.
        pendiente = pendiente.then(() => anadir(formulario, boton));
    });
});

window.addEventListener('pageshow', (evento) => {
    if (evento.persisted && avisos) window.location.reload();
});
