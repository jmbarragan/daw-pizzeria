/** Rellena el correo en este dispositivo según la preferencia de cada acceso. */
document.querySelectorAll('[data-recordar-correo]').forEach((grupo) => {
    const casilla = grupo.querySelector('input');
    const correo = casilla.form.elements.email;
    const clave = 'focaccia-correo-' + grupo.dataset.recordarCorreo;
    try {
        const dato = JSON.parse(localStorage.getItem(clave));
        if (dato?.hasta > Date.now() && typeof dato.correo === 'string') {
            if (!correo.value) correo.value = dato.correo;
            casilla.checked = correo.value === dato.correo;
        } else {
            localStorage.removeItem(clave);
        }
        grupo.hidden = false;
    } catch {
        return;
    }
    casilla.addEventListener('change', () => {
        if (!casilla.checked) localStorage.removeItem(clave);
    });
    casilla.form.addEventListener('submit', () => {
        if (casilla.checked && correo.validity.valid) {
            try {
                localStorage.setItem(clave, JSON.stringify({
                    correo: correo.value.trim(),
                    hasta: Date.now() + 30 * 86400000,
                }));
            } catch {
                grupo.hidden = true;
            }
        }
    });
});
