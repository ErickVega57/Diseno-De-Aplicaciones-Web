const API_BASE = "../../backend/public/api";
const RUTA_VERIFICAR_SESION = "../../backend/auth/verificarSesion.php";
const RUTA_CERRAR_SESION = "../../backend/auth/logout.php";

async function hacerPeticionJson(url, metodo = "GET", cuerpo = null) {
    const configuracion = {
        method: metodo,
        credentials: "same-origin",
        headers: {
            "Accept": "application/json"
        }
    };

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
        throw new Error(
            datos && datos.mensaje
                ? datos.mensaje
                : `La solicitud falló (${respuesta.status}).`
        );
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

        throw new Error(
            datos && datos.mensaje
                ? datos.mensaje
                : `La solicitud del archivo falló (${respuesta.status}).`
        );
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
    console.info("[subirImagenProducto] archivo seleccionado:", {
        id: id,
        nombre: archivo.name,
        tamano: archivo.size
    });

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
        console.warn("[crearProductoConImagen] no se recibió archivo; se guardó solo SinImagen.png");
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
    return hacerPeticionJson(
        `${API_BASE}/login`,
        "POST",
        { email, contrasena }
    );
}

function verificarSesion() {
    return hacerPeticionJson(RUTA_VERIFICAR_SESION);
}

function cerrarSesion() {
    return hacerPeticionJson(
        RUTA_CERRAR_SESION,
        "POST"
    );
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