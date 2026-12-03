const API_BASE = "../../backend/public/api";
const RUTA_VERIFICAR_SESION = "../../backend/auth/verificarSesion.php";
const RUTA_CERRAR_SESION = "../../backend/auth/logout.php";
let tokenCSRF = null;

async function hacerPeticionJson(url, metodo = "GET", cuerpo = null, encabezadosAdicionales = {}) {
    const configuracion = {
        method: metodo,
        credentials: "same-origin",
        headers: {
            "Accept": "application/json",
            ...encabezadosAdicionales
        }
    };

    if (metodo !== "GET") {
        if (typeof tokenCSRF !== "string") {
            throw new Error("No se pudo validar la sesión para esta solicitud.");
        }

        configuracion.headers["X-CSRF-Token"] = tokenCSRF;
    }

    if (cuerpo instanceof FormData) {
        configuracion.body = cuerpo;
    } else if (cuerpo !== null) {
        configuracion.headers["Content-Type"] = "application/json";
        configuracion.body = JSON.stringify(cuerpo);
    }

    const respuesta = await fetch(url, configuracion);
    const tipoContenido = respuesta.headers.get("Content-Type") || "";
    const datos = tipoContenido.includes("application/json")
        ? await respuesta.json()
        : null;

    if (!respuesta.ok) {
        const error = new Error(
            datos && datos.mensaje
                ? datos.mensaje
                : `La solicitud falló (${respuesta.status}).`
        );
        error.status = respuesta.status;
        throw error;
    }

    if (datos === null) {
        throw new Error("El servidor no devolvió una respuesta JSON.");
    }

    return datos;
}

async function hacerPeticionArchivo(url) {
    const respuesta = await fetch(url, {
        method: "GET",
        credentials: "same-origin",
    });

    if (!respuesta.ok) {
        const tipoContenido = respuesta.headers.get("Content-Type") || "";
        const datos = tipoContenido.includes("application/json")
            ? await respuesta.json()
            : null;

        const error = new Error(
            datos && datos.mensaje
                ? datos.mensaje
                : `La solicitud del archivo falló (${respuesta.status}).`
        );
        error.status = respuesta.status;
        throw error;
    }

    return respuesta.blob();
}

function listarProductos() {
    return hacerPeticionJson(`${API_BASE}/productos`);
}

async function cargarProductosAPI() {
    const respuesta = await listarProductos();
    return respuesta.productos;
}

function listarProductosDisponibles() {
    return hacerPeticionJson(`${API_BASE}/productos/disponibles`);
}

function obtenerProducto(id) {
    return hacerPeticionJson(`${API_BASE}/productos/${encodeURIComponent(id)}`);
}

function crearProducto(producto) {
    return hacerPeticionJson(
        `${API_BASE}/productos`,
        "POST",
        producto
    );
}

function actualizarProducto(id, producto) {
    return hacerPeticionJson(
        `${API_BASE}/productos/${encodeURIComponent(id)}`,
        "PUT",
        producto
    );
}

function eliminarProducto(id) {
    return hacerPeticionJson(
        `${API_BASE}/productos/${encodeURIComponent(id)}`,
        "DELETE"
    );
}

function subirImagenProducto(id, archivo) {
    const formulario = new FormData();
    formulario.append("archivo", archivo);

    return hacerPeticionJson(
        `${API_BASE}/archivos/img/${encodeURIComponent(id)}`,
        "POST",
        formulario
    );
}

async function crearProductoConImagen(producto, archivo) {
    const productoInicial = {
        nombre: producto.nombre,
        precio: producto.precio,
        stock: producto.stock,
        nombreImagen: "SinImagen.png",
        categoria: producto.categoria
    };
    const respuestaCreacion = await crearProducto(productoInicial);
    const productoCreado = respuestaCreacion.producto;

    if (!archivo) {
        return productoCreado;
    }

    try {
        await subirImagenProducto(productoCreado.id, archivo);
    } catch (error) {
        error.productoCreadoId = productoCreado.id;
        throw error;
    }

    return productoCreado;
}

async function actualizarProductoConImagen(id, producto, archivo) {
    const respuestaActualizacion = await actualizarProducto(id, producto);

    if (!archivo) {
        return respuestaActualizacion.producto;
    }

    try {
        await subirImagenProducto(id, archivo);
    } catch (error) {
        error.productoActualizadoId = id;
        throw error;
    }

    return respuestaActualizacion.producto;
}

function obtenerImagenProducto(id) {
    return hacerPeticionArchivo(
        `${API_BASE}/archivos/img/${encodeURIComponent(id)}`
    );
}

function rutaImagenProducto(id) {
    return `${API_BASE}/archivos/img/${encodeURIComponent(id)}`;
}

function descargarLogs(formato) {
    return hacerPeticionArchivo(`${API_BASE}/archivos/logs/${encodeURIComponent(formato)}`);
}

function iniciarSesion(email, contrasena) {
    return hacerPeticionJson(`${API_BASE}/login`)
        .then((respuesta) => {
            if (typeof respuesta.csrfToken !== "string") {
                throw new Error("No se pudo preparar la solicitud de inicio de sesión.");
            }

            tokenCSRF = respuesta.csrfToken;
            return hacerPeticionJson(
                `${API_BASE}/login`,
                "POST",
                { email, contrasena }
            );
        });
}

async function verificarSesion() {
    const respuesta = await hacerPeticionJson(RUTA_VERIFICAR_SESION);
    tokenCSRF = respuesta.autenticado === true
        ? respuesta.csrfToken
        : null;
    return respuesta;
}

async function cerrarSesion() {
    const sesion = await verificarSesion();
    if (sesion.autenticado !== true) {
        return sesion;
    }

    const respuesta = await hacerPeticionJson(
        RUTA_CERRAR_SESION,
        "POST"
    );
    tokenCSRF = null;
    return respuesta;
}

window.apiInventario = Object.freeze({
    listarProductos,
    cargarProductosAPI,
    listarProductosDisponibles,
    obtenerProducto,
    crearProducto,
    actualizarProducto,
    eliminarProducto,
    subirImagenProducto,
    crearProductoConImagen,
    actualizarProductoConImagen,
    obtenerImagenProducto,
    rutaImagenProducto,
    descargarLogs,
    iniciarSesion,
    verificarSesion,
    cerrarSesion
});