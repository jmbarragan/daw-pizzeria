/**
 * Comportamiento común: componentes de Bootstrap, confirmaciones de gestión,
 * aviso de pedidos grandes y añadido desde la carta.
 */
import 'bootstrap/dist/js/bootstrap.bundle.js';
import './cesta.js';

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

// Sin JavaScript, los borrados van al servidor, que sigue comprobando si se permiten.
document.addEventListener('submit', (evento) => {
    const mensaje = evento.target.dataset?.confirmar;

    if (mensaje && !window.confirm(mensaje)) {
        evento.preventDefault();
    }
});
