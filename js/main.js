/**
 * main.js - Proyecto Directorio
 */

function abrirModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;

    modal.showModal();
    
    // Agrega estado al historial para el botón atrás del móvil
    window.history.pushState({ modalOpen: true }, "");

    window.onpopstate = function() {
        if (modal.open) modal.close();
    };
}

document.addEventListener('DOMContentLoaded', () => {
    // Cerrar al hacer click fuera del contenido del dialog
    const modals = document.querySelectorAll('dialog');
    modals.forEach(modal => {
        modal.addEventListener('click', (e) => {
            const rect = modal.getBoundingClientRect();
            const isInDialog = (
                rect.top <= e.clientY && 
                e.clientY <= rect.top + rect.height &&
                rect.left <= e.clientX && 
                e.clientX <= rect.left + rect.width
            );
            if (!isInDialog) modal.close();
        });
    });
});

// Función para enviar comentarios vía AJAX
async function enviarCalificacion(event, negocioId) {
    event.preventDefault(); 
    
    const form = event.target;
    const formData = new FormData(form);
    const mensajeStatus = document.getElementById(`status-msg-${negocioId}`);
    const submitBtn = form.querySelector('button[type="submit"]');

    // Feedback visual: Deshabilitar botón mientras procesa
    if(submitBtn) submitBtn.disabled = true;
    mensajeStatus.innerHTML = `<p style="color: #666; font-size: 0.85rem;">Validando comentario...</p>`;

    try {
        const response = await fetch('procesar_comentario.php', {
            method: 'POST',
            body: formData
        });

        // Intentamos parsear el JSON
        const result = await response.json();

        if (result.status === 'success') {
            // Estilo de éxito (Verde)
            mensajeStatus.innerHTML = `
                <div style="background: #dcfce7; color: #166534; padding: 10px; border-radius: 8px; border: 1px solid #bbf7d0; font-size: 0.9rem; margin-bottom: 10px;">
                    <i class="fa-solid fa-check-circle"></i> ${result.message}
                </div>`;
            form.reset(); 
            setTimeout(() => { 
                form.classList.add('hidden');
                mensajeStatus.innerHTML = '';
            }, 4000);
        } else {
            // Estilo de error / Palabra Prohibida (Rojo)
            mensajeStatus.innerHTML = `
                <div style="background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 8px; border: 1px solid #fecaca; font-size: 0.9rem; margin-bottom: 10px;">
                    <i class="fa-solid fa-triangle-exclamation"></i> ${result.message}
                </div>`;
            if(submitBtn) submitBtn.disabled = false;
        }
    } catch (error) {
        console.error("Error en Fetch:", error);
        mensajeStatus.innerHTML = `<p style="color: #e74c3c; font-size: 0.9rem;">Ocurrió un error de conexión. Revisa tu internet.</p>`;
        if(submitBtn) submitBtn.disabled = false;
    }
}