function configurarCierreSesion() {
    const enlaceCerrarSesion = document.querySelector("#enlaceCerrarSesion");

    if (enlaceCerrarSesion === null) {
        return;
    }

    enlaceCerrarSesion.addEventListener("click", async (evento) => {
        evento.preventDefault();
        enlaceCerrarSesion.setAttribute("aria-disabled", "true");

        try {
            await window.apiInventario.cerrarSesion();
            window.location.assign("login.html");
        } catch (error) {
            enlaceCerrarSesion.removeAttribute("aria-disabled");
            window.alert(`No fue posible cerrar la sesión: ${error.message}`);
        }
    });
}

document.addEventListener("DOMContentLoaded", configurarCierreSesion);
