/**
 * Comportamiento común: componentes de Bootstrap, confirmaciones de gestión,
 * aviso de pedidos grandes y añadido desde la carta.
 */
import { Modal, Tooltip } from 'bootstrap';
import './cesta.js';
import './correo-recordado.js';

// Una ficha abierta desde favoritos conserva el destino que trae su enlace.
const volver = document.querySelector('[data-volver-movil]');
if (volver && history.length > 1 && document.referrer) {
    const anterior = new URL(document.referrer);
    const gestion = /^\/gestion(?:\/|$)/;
    if (anterior.origin === location.origin && anterior.href !== location.href &&
        gestion.test(anterior.pathname) === gestion.test(location.pathname)) {
        volver.hidden = false;
        volver.addEventListener('click', (evento) => {
            if (evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
            evento.preventDefault();
            history.back();
        });
    }
}

document.querySelectorAll('[data-abrir-menu]').forEach((boton) => {
    const navegacion = boton.closest('nav');
    /**
     * Abre o cierra el menú del móvil; el panel se ve cuando el botón queda expandido.
     * @param {boolean} abierto
     * @returns {void}
     */
    const mostrar = (abierto) => boton.setAttribute('aria-expanded', String(abierto));

    navegacion.classList.add('menu-desplegable');
    boton.addEventListener('click', () => mostrar(boton.getAttribute('aria-expanded') === 'false'));
    navegacion.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && boton.getAttribute('aria-expanded') === 'true' && boton.offsetWidth) {
            mostrar(false);
            boton.focus();
        }
    });
    document.addEventListener('click', (evento) => {
        if (!navegacion.contains(evento.target)) mostrar(false);
    });
});

document.querySelectorAll('[data-selector-color]').forEach((selector) => {
    const color = selector.querySelector('input[type="color"]');
    const campo = selector.querySelector('[data-campo-hexadecimal]');
    const hexadecimal = campo.querySelector('input');
    const boton = selector.querySelector('.boton-color');
    const aplicar = selector.querySelector('.confirmar-color');
    const muestra = boton.querySelector('.muestra-color');
    /**
     * Anuncia si el panel del selector está abierto; el CSS lo muestra u oculta según ese atributo.
     * @param {boolean} abierto
     * @returns {void}
     */
    const mostrar = (abierto) => boton.setAttribute('aria-expanded', String(abierto));
    /**
     * Pone en la muestra del botón el color que hay elegido ahora.
     * @returns {void}
     */
    const pintar = () => muestra.style.setProperty('--color-elegido', color.value);
    /**
     * Cierra el panel y devuelve el foco al botón, para no perderlo al pulsar Escape.
     * @returns {void}
     */
    const cerrar = () => {
        mostrar(false);
        boton.focus();
    };

    selector.classList.add('selector-color');
    hexadecimal.value = color.value;
    pintar();
    hexadecimal.disabled = false;
    campo.hidden = false;
    color.addEventListener('input', () => {
        hexadecimal.value = color.value;
        pintar();
    });
    hexadecimal.addEventListener('input', () => {
        if (hexadecimal.validity.valid) {
            color.value = hexadecimal.value;
            pintar();
        }
    });
    boton.addEventListener('click', () => {
        if (boton.getAttribute('aria-expanded') === 'true') {
            hexadecimal.value = color.value;
            cerrar();
        } else {
            boton.scrollIntoView({ block: 'center' });
            mostrar(true);
            color.focus({ preventScroll: true });
        }
    });
    aplicar.addEventListener('click', () => {
        if (hexadecimal.reportValidity()) cerrar();
    });
    selector.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && boton.getAttribute('aria-expanded') === 'true') {
            hexadecimal.value = color.value;
            cerrar();
        }
    });
});

document.querySelectorAll('dialog[data-afectados]').forEach((ventana) => {
    ventana.close();
    ventana.showModal();
});

document.querySelectorAll('[data-ficha]').forEach((boton) => {
    boton.addEventListener('click', () => {
        const ficha = JSON.parse(boton.dataset.ficha);
        for (const campo of ['nombre', 'telefono', 'email']) {
            document.getElementById(campo).value = ficha[campo] || '';
        }
        document.getElementById('nombre').focus();
    });
});

document.querySelectorAll('dialog[data-conflicto-orden]').forEach((ventana) => {
    ventana.close();
    ventana.showModal();
    const editar = ventana.querySelector('[data-editar-orden]');
    editar.hidden = false;
    editar.addEventListener('click', () => {
        ventana.close();
        document.getElementById('orden').focus();
    });
});

document.querySelectorAll('[data-pedido-telefonico]').forEach((formulario) => {
    const total = formulario.querySelector('[data-total-telefonico]');
    const importe = total.querySelector('[data-importe-telefonico]');
    const entero = new Intl.NumberFormat('es-ES');
    /**
     * Escribe un importe con coma decimal y separador de miles. Se cuenta en céntimos
     * con BigInt para que la suma no arrastre errores de coma flotante.
     * @param {bigint} centimos
     * @returns {string} Por ejemplo, «1.234,50 €».
     */
    const euros = (centimos) => `${entero.format(centimos / 100n)},${String(centimos % 100n).padStart(2, '0')} €`;
    const lineas = Array.from(formulario.querySelectorAll('[data-linea-telefonica]'), (linea) => ({
        precio: BigInt(linea.dataset.centimos),
        cantidad: linea.querySelector('input'),
        subtotal: linea.querySelector('[data-subtotal]'),
    }));

    /**
     * Recalcula el subtotal de cada línea y el total del pedido telefónico. Una cantidad
     * vacía o fuera de rango cuenta como cero hasta que se corrija; el servidor la vuelve a validar.
     * @returns {void}
     */
    function actualizarTotal() {
        let suma = 0n;
        for (const { precio, cantidad, subtotal } of lineas) {
            const unidades = cantidad.validity.valid && cantidad.value ? BigInt(cantidad.valueAsNumber) : 0n;
            const coste = precio * unidades;
            subtotal.textContent = euros(coste);
            suma += coste;
        }
        importe.value = euros(suma);
    }

    formulario.querySelectorAll('[data-unidades], [data-subtotal], [data-total-telefonico]').forEach((control) => {
        control.hidden = false;
    });
    formulario.addEventListener('input', (evento) => {
        if (evento.target.closest('[data-linea-telefonica]')) actualizarTotal();
    });
    formulario.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-unidades]');
        if (!boton) return;
        const cantidad = boton.closest('[data-linea-telefonica]').querySelector('input');
        if (boton.dataset.unidades === 'mas') cantidad.stepUp();
        if (boton.dataset.unidades === 'menos') cantidad.stepDown();
        if (boton.dataset.unidades === 'quitar') cantidad.value = '0';
        actualizarTotal();
    });
    actualizarTotal();
});

document.querySelectorAll('[data-lista-alergeno]').forEach((lista) => {
    lista.addEventListener('pointerenter', (evento) => {
        if (evento.pointerType === 'mouse') lista.open = true;
    });
    lista.addEventListener('pointerleave', (evento) => {
        if (evento.pointerType === 'mouse') lista.open = false;
    });
    lista.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') lista.open = false;
    });
});

// El ratón abre la consulta al pasar. El resumen conserva su activación nativa con teclado y tacto.
document.querySelectorAll('[data-alergeno-contextual]').forEach((consulta) => {
    const fila = consulta.closest('.nombre-producto-carta');
    const resumen = consulta.querySelector('summary');
    const panel = consulta.querySelector('.panel-alergeno');
    consulta.addEventListener('toggle', () => {
        if (!consulta.open || !fila) return;
        const inicio = resumen.getBoundingClientRect().left - fila.getBoundingClientRect().left;
        const limite = fila.clientWidth - panel.offsetWidth;
        panel.style.setProperty('--inicio-panel-alergeno', `${Math.max(0, Math.min(inicio, limite))}px`);
    });
    consulta.addEventListener('pointerenter', (evento) => {
        if (evento.pointerType === 'mouse') consulta.open = true;
    });
    consulta.addEventListener('pointerleave', (evento) => {
        if (evento.pointerType === 'mouse') consulta.open = false;
    });
    consulta.addEventListener('focusout', (evento) => {
        if (!consulta.contains(evento.relatedTarget)) consulta.open = false;
    });
    consulta.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') consulta.open = false;
    });
});

document.querySelectorAll('[data-destacar]').forEach((enlace) => {
    enlace.addEventListener('click', () => {
        const destino = document.getElementById(enlace.dataset.destacar);
        if (!destino) return;
        const zona = destino.querySelector('.horario-local') || destino;
        zona.classList.remove('destacado-temporal');
        void zona.offsetWidth;
        zona.classList.add('destacado-temporal');
        setTimeout(() => zona.classList.remove('destacado-temporal'), 3000);
    });
});

// Las ventanas marcadas con data-abrir-al-cargar (por ejemplo, la de más de 20 pizzas) se abren solas.
document.querySelectorAll('dialog[data-abrir-al-cargar]').forEach((ventana) => ventana.showModal());

document.querySelectorAll('[data-tooltip]').forEach((elemento) => {
    const ayuda = new Tooltip(elemento);
    elemento.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') ayuda.hide();
    });
});
document.querySelectorAll('[data-modal-inicial]').forEach((dialogo) => Modal.getOrCreateInstance(dialogo).show());

const confirmacion = document.getElementById('confirmacion-gestion');
const ventana = confirmacion && Modal.getOrCreateInstance(confirmacion);
let formularioPendiente;
let botonPendiente;
const ajustesCorreo = document.querySelector('[data-ajustes-smtp]');
const claveGestion = ajustesCorreo?.querySelector('[data-clave-confirmacion]');
if (claveGestion) claveGestion.hidden = true;

confirmacion?.querySelector('[data-aceptar-confirmacion]').addEventListener('click', () => {
    const formulario = formularioPendiente;
    const boton = botonPendiente;
    if (!formulario) return;
    if (formulario === ajustesCorreo) {
        const clave = claveGestion.querySelector('input');
        if (!clave.value) {
            clave.setCustomValidity('Escribe tu contraseña de gestión para continuar.');
            clave.reportValidity();
            return;
        }
        clave.setCustomValidity('');
        ajustesCorreo.append(claveGestion);
        claveGestion.hidden = true;
    }
    formularioPendiente = null;
    formulario.dataset.confirmado = 'si';
    ventana.hide();
    formulario.requestSubmit(boton);
    delete formulario.dataset.confirmado;
});

confirmacion?.addEventListener('hidden.bs.modal', () => {
    if (claveGestion && confirmacion.contains(claveGestion)) {
        const clave = claveGestion.querySelector('input');
        clave.value = '';
        clave.setCustomValidity('');
        ajustesCorreo.append(claveGestion);
        claveGestion.hidden = true;
    }
    botonPendiente?.focus();
    formularioPendiente = null;
    botonPendiente = null;
});

document.addEventListener('submit', (evento) => {
    const formulario = evento.target;
    const mensaje = formulario.dataset?.confirmar;
    if (!mensaje || !ventana || formulario.dataset.confirmado) return;
    if (formulario === ajustesCorreo) {
        const campos = ['smtp_servidor', 'smtp_puerto', 'smtp_usuario'];
        const cambiaServidor = campos.some((nombre) => {
            const campo = formulario.elements[nombre];
            return campo.value.trim() !== campo.dataset.guardado;
        });
        if (!cambiaServidor && !formulario.elements.smtp_contrasena.value && !formulario.elements.reiniciar_smtp.checked) return;
    }
    evento.preventDefault();
    formularioPendiente = formulario;
    botonPendiente = evento.submitter ?? undefined;
    confirmacion.querySelector('[data-mensaje-confirmacion]').textContent = mensaje;
    if (formulario === ajustesCorreo) {
        claveGestion.hidden = false;
        confirmacion.querySelector('.modal-body').append(claveGestion);
    }
    ventana.show();
});
