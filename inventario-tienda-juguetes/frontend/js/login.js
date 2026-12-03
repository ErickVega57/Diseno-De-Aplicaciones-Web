const CLAVE_USUARIO_RECORDADO = "usuarioRecordado";
const LONGITUD_MAXIMA_CORREO = 255;
const LONGITUD_MAXIMA_CONTRASENA = 100;
const MENSAJE_CREDENCIALES_INVALIDAS = "No fue posible iniciar sesión con los datos proporcionados.";
const MENSAJE_ERROR_CONEXION = "No fue posible comunicarse con el servicio de inicio de sesión.";

let elementosLogin;

function obtenerElementosLogin() {
    return {
        formulario: document.querySelector("#formularioLogin"),
        usuario: document.querySelector("#inputUsuario"),
        contrasena: document.querySelector("#inputContrasena"),
        botonMostrarContrasena: document.querySelector("#botonMostrarContrasena"),
        iconoContrasenaAbierta: document.querySelector("#iconoContrasenaAbierta"),
        iconoContrasenaCerrada: document.querySelector("#iconoContrasenaCerrada"),
        recordarUsuario: document.querySelector("#recordarUsuario"),
        boton: document.querySelector("#botonIniciarSesion"),
        mensaje: document.querySelector("#mensajeLogin")
    };
}

function mostrarMensajeLogin(mensaje, esError = true) {
    elementosLogin.mensaje.textContent = mensaje;
    elementosLogin.mensaje.classList.toggle("error", esError);
    elementosLogin.mensaje.classList.toggle("exito", !esError);
}

function limpiarMensajeLogin() {
    mostrarMensajeLogin("", true);
}

function obtenerDatosLogin() {
    return {
        email: elementosLogin.usuario.value.trim(),
        contrasena: elementosLogin.contrasena.value
    };
}

function validarDatosLogin(datosLogin) {
    const errores = [];

    if (datosLogin.email.length === 0) {
        errores.push("El correo electrónico es obligatorio.");
    } else if (!elementosLogin.usuario.validity.valid) {
        errores.push("Ingresa un correo electrónico válido.");
    }

    if (datosLogin.contrasena.length === 0) {
        errores.push("La contraseña es obligatoria.");
    }

    if (datosLogin.email.length > LONGITUD_MAXIMA_CORREO) {
        errores.push("El correo electrónico excede la longitud permitida.");
    }

    if (datosLogin.contrasena.length > LONGITUD_MAXIMA_CONTRASENA) {
        errores.push("La contraseña excede la longitud permitida.");
    }

    return errores;
}

function guardarUsuarioRecordado(email) {
    if (!elementosLogin.recordarUsuario.checked) {
        window.localStorage.removeItem(CLAVE_USUARIO_RECORDADO);
        return;
    }

    window.localStorage.setItem(CLAVE_USUARIO_RECORDADO, email);
}

function cargarUsuarioRecordado() {
    const usuarioRecordado = window.localStorage.getItem(CLAVE_USUARIO_RECORDADO);

    if (usuarioRecordado === null) {
        return;
    }

    elementosLogin.usuario.value = usuarioRecordado;
    elementosLogin.recordarUsuario.checked = true;
}

function alternarVisibilidadContrasena() {
    const mostrarContrasena = elementosLogin.contrasena.type === "password";

    elementosLogin.contrasena.type = mostrarContrasena ? "text" : "password";
    elementosLogin.botonMostrarContrasena.setAttribute(
        "aria-label",
        mostrarContrasena ? "Ocultar contraseña" : "Mostrar contraseña"
    );
    elementosLogin.botonMostrarContrasena.setAttribute(
        "title",
        mostrarContrasena ? "Ocultar contraseña" : "Mostrar contraseña"
    );
    elementosLogin.botonMostrarContrasena.setAttribute(
        "aria-pressed",
        String(mostrarContrasena)
    );
    elementosLogin.iconoContrasenaAbierta.classList.toggle(
        "iconoContrasenaOculto",
        !mostrarContrasena
    );
    elementosLogin.iconoContrasenaCerrada.classList.toggle(
        "iconoContrasenaOculto",
        mostrarContrasena
    );
    elementosLogin.iconoContrasenaAbierta.setAttribute(
        "aria-hidden",
        String(!mostrarContrasena)
    );
    elementosLogin.iconoContrasenaCerrada.setAttribute(
        "aria-hidden",
        String(mostrarContrasena)
    );
}

async function manejarEnvioLogin(evento) {
    evento.preventDefault();
    limpiarMensajeLogin();

    const datosLogin = obtenerDatosLogin();
    const errores = validarDatosLogin(datosLogin);

    if (errores.length > 0) {
        mostrarMensajeLogin(errores.join(" "));
        return;
    }

    elementosLogin.boton.disabled = true;
    elementosLogin.formulario.setAttribute("aria-busy", "true");

    try {
        await window.apiInventario.iniciarSesion(
            datosLogin.email,
            datosLogin.contrasena
        );
        try {
            guardarUsuarioRecordado(datosLogin.email);
        } catch (error) {
            mostrarMensajeLogin(
                "Inicio de sesión correcto, pero no se pudo recordar el correo.",
                false
            );
        }
        elementosLogin.contrasena.value = "";
        if (elementosLogin.mensaje.textContent === "") {
            mostrarMensajeLogin("Inicio de sesión correcto. Redirigiendo...", false);
        }
        window.location.assign("inventario.html");
    } catch (error) {
        const mensaje = error.status === 401
            ? MENSAJE_CREDENCIALES_INVALIDAS
            : error.status === 400
                ? error.message
                : MENSAJE_ERROR_CONEXION;
        mostrarMensajeLogin(mensaje);
    } finally {
        elementosLogin.boton.disabled = false;
        elementosLogin.formulario.removeAttribute("aria-busy");
    }
}

function iniciarLogin() {
    elementosLogin = obtenerElementosLogin();
    cargarUsuarioRecordado();
    elementosLogin.botonMostrarContrasena.addEventListener(
        "click",
        alternarVisibilidadContrasena
    );
    elementosLogin.formulario.addEventListener("submit", manejarEnvioLogin);
}

document.addEventListener("DOMContentLoaded", iniciarLogin);
