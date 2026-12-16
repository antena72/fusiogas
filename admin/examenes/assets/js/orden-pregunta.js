/**
 * Habilita/deshabilita el campo de orden al tildar o destildar cada pregunta.
 * Al tildar, sugiere automáticamente el siguiente número de orden disponible.
 */
console.log('listo');
function initOrdenPreguntas() {
    document.querySelectorAll('.check-pregunta').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            const fila = this.closest('tr');
            const inputOrden = fila.querySelector('.input-orden');

            inputOrden.disabled = !this.checked;

            if (this.checked && inputOrden.value === '') {
                const ordenesActuales = Array.from(document.querySelectorAll('.input-orden:not(:disabled)'))
                    .map(inp => parseInt(inp.value, 10) || 0);
                const maxOrden = ordenesActuales.length ? Math.max(...ordenesActuales) : 0;

                inputOrden.value = maxOrden + 1;
                inputOrden.focus();
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', initOrdenPreguntas);