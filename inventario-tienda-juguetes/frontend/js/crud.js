const estadoInventario = {
    productos: []
};

let elementosInventario;

function obtenerElementosInventario() {
    return {
        formularioProducto: document.querySelector("#formularioProducto"),
        inputIdProducto: document.querySelector("#inputIdProducto"),
        inputNombreProducto: document.querySelector("#inputNombreProducto"),
        inputPrecioProducto: document.querySelector("#inputPrecioProducto"),
        inputStockProducto: document.querySelector("#inputStockProducto"),
        inputCategoriaProducto: document.querySelector("#inputCategoriaProducto"),
        inputImagenProducto: document.querySelector("#inputImagenProducto"),
        textoNombreArchivo: document.querySelector("#textoNombreArchivo"),
        inputBusquedaProducto: document.querySelector("#inputBusquedaProducto"),
        cuerpoTablaProductos: document.querySelector("#cuerpoTablaProductos"),
        mensajeFormularioProducto: document.querySelector("#mensajeFormularioProducto"),
        mensajeListaProductos: document.querySelector("#mensajeListaProductos"),
        botonGuardarProducto: document.querySelector("#botonGuardarProducto")
    };
}

function obtenerProductoPorId(idProducto) {
    return estadoInventario.productos.find(
        (producto) => producto.idProducto === idProducto
    );
}

function mostrarProductos() {
    const textoBusqueda = elementosInventario.inputBusquedaProducto.value
        .trim()
        .toLocaleLowerCase();
    const productosFiltrados = estadoInventario.productos.filter((producto) => (
        producto.nombreProducto.toLocaleLowerCase().includes(textoBusqueda)
        || producto.categoriaProducto.toLocaleLowerCase().includes(textoBusqueda)
    ));

    window.interfazInventario.mostrarTablaProductos(
        elementosInventario.cuerpoTablaProductos,
        productosFiltrados
    );

    const cantidadProductos = textoBusqueda.length > 0
        ? `${productosFiltrados.length} producto(s) encontrado(s).`
        : `${estadoInventario.productos.length} producto(s) registrado(s).`;
    window.interfazInventario.mostrarMensaje(
        elementosInventario.mensajeListaProductos,
        cantidadProductos
    );
}

async function cargarProductos() {
    estadoInventario.productos = await window.servicioProductos.cargar();
    mostrarProductos();
}

function obtenerDatosFormulario() {
    return {
        nombreProducto: elementosInventario.inputNombreProducto.value.trim(),
        precioProducto: Number(elementosInventario.inputPrecioProducto.value),
        stockProducto: Number(elementosInventario.inputStockProducto.value),
        categoriaProducto: elementosInventario.inputCategoriaProducto.value.trim(),
        imagenProducto: ""
    };
}

function crearDatosProductoAPI(producto, nombreImagen) {
    return {
        nombre: producto.nombreProducto,
        precio: producto.precioProducto,
        stock: producto.stockProducto,
        nombreImagen,
        categoria: producto.categoriaProducto
    };
}

async function guardarProducto(evento) {
    evento.preventDefault();
    window.interfazInventario.limpiarMensaje(
        elementosInventario.mensajeFormularioProducto
    );

    const producto = obtenerDatosFormulario();
    const resultadoValidacion = window.validacionesProducto.validar(producto);

    if (!resultadoValidacion.esValido) {
        window.interfazInventario.mostrarErroresFormulario(
            elementosInventario.mensajeFormularioProducto,
            resultadoValidacion.errores
        );
        return;
    }

    const idProducto = elementosInventario.inputIdProducto.value === ""
        ? null
        : Number(elementosInventario.inputIdProducto.value);
    const productoExistente = idProducto === null
        ? null
        : obtenerProductoPorId(idProducto);
    const archivo = elementosInventario.inputImagenProducto.files[0] || null;

    if (idProducto !== null && productoExistente === undefined) {
        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeFormularioProducto,
            "No se encontró el producto que se desea actualizar."
        );
        return;
    }

    elementosInventario.botonGuardarProducto.disabled = true;

    try {
        const datosAPI = crearDatosProductoAPI(
            producto,
            productoExistente ? productoExistente.nombreImagen : "SinImagen.png"
        );

        if (idProducto === null) {
            await window.apiInventario.crearProductoConImagen(datosAPI, archivo);
        } else {
            await window.apiInventario.actualizarProductoConImagen(
                idProducto,
                datosAPI,
                archivo
            );
        }

        window.interfazInventario.limpiarFormularioProducto(elementosInventario);
        await cargarProductos();
        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeFormularioProducto,
            idProducto === null
                ? "Producto guardado correctamente."
                : "Producto actualizado correctamente."
        );
    } catch (error) {
        if (error.status === 401) {
            window.location.assign("login.html");
            return;
        }

        const idParcial = error.productoCreadoId || error.productoActualizadoId;
        if (idParcial) {
            try {
                await cargarProductos();
            } catch (errorCarga) {
                window.interfazInventario.mostrarMensaje(
                    elementosInventario.mensajeListaProductos,
                    `No fue posible actualizar la lista: ${errorCarga.message}`
                );
            }

            window.interfazInventario.mostrarMensaje(
                elementosInventario.mensajeFormularioProducto,
                `El producto se guardó, pero no se pudo subir su imagen: ${error.message}`
            );
            return;
        }

        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeFormularioProducto,
            `No fue posible guardar el producto: ${error.message}`
        );
    } finally {
        elementosInventario.botonGuardarProducto.disabled = false;
    }
}

function editarProducto(idProducto) {
    const producto = obtenerProductoPorId(idProducto);

    if (producto === undefined) {
        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeListaProductos,
            "No se encontró el producto seleccionado."
        );
        return;
    }

    window.interfazInventario.rellenarFormularioProducto(
        elementosInventario,
        producto
    );
    elementosInventario.botonGuardarProducto.textContent = "Guardar cambios";
    window.interfazInventario.mostrarMensaje(
        elementosInventario.mensajeFormularioProducto,
        "Editando producto. Modifica los datos y guarda los cambios."
    );
    elementosInventario.inputNombreProducto.focus();
}

async function eliminarProducto(idProducto, boton) {
    const producto = obtenerProductoPorId(idProducto);

    if (producto === undefined) {
        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeListaProductos,
            "No se encontró el producto seleccionado."
        );
        return;
    }

    if (!window.confirm(`¿Deseas eliminar el producto "${producto.nombreProducto}"?`)) {
        return;
    }

    boton.disabled = true;
    try {
        await window.apiInventario.eliminarProducto(idProducto);
        await cargarProductos();
        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeListaProductos,
            "Producto eliminado correctamente."
        );
    } catch (error) {
        if (error.status === 401) {
            window.location.assign("login.html");
            return;
        }

        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeListaProductos,
            `No fue posible eliminar el producto: ${error.message}`
        );
    } finally {
        boton.disabled = false;
    }
}

function manejarAccionProducto(evento) {
    const botonAccion = evento.target.closest("button[data-accion]");

    if (botonAccion === null) {
        return;
    }

    const idProducto = Number(botonAccion.dataset.idProducto);

    if (botonAccion.dataset.accion === "editar") {
        editarProducto(idProducto);
    } else if (botonAccion.dataset.accion === "eliminar") {
        eliminarProducto(idProducto, botonAccion);
    }
}

function cancelarEdicion() {
    elementosInventario.inputIdProducto.value = "";
    elementosInventario.botonGuardarProducto.textContent = "Guardar producto";
    elementosInventario.textoNombreArchivo.textContent = "Ningún archivo seleccionado";
    window.interfazInventario.limpiarMensaje(
        elementosInventario.mensajeFormularioProducto
    );
}

async function iniciarInventario() {
    elementosInventario = obtenerElementosInventario();

    try {
        const sesion = await window.apiInventario.verificarSesion();
        if (sesion.autenticado !== true) {
            window.location.assign("login.html");
            return;
        }
    } catch (error) {
        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeListaProductos,
            `No fue posible verificar la sesión: ${error.message}`
        );
        return;
    }

    elementosInventario.formularioProducto.addEventListener("submit", guardarProducto);
    elementosInventario.formularioProducto.addEventListener("reset", cancelarEdicion);
    elementosInventario.inputBusquedaProducto.addEventListener("input", mostrarProductos);
    elementosInventario.inputImagenProducto.addEventListener("change", () => {
        const archivo = elementosInventario.inputImagenProducto.files[0];
        elementosInventario.textoNombreArchivo.textContent = archivo
            ? archivo.name
            : "Ningún archivo seleccionado";
    });
    elementosInventario.cuerpoTablaProductos.addEventListener("click", manejarAccionProducto);

    try {
        await cargarProductos();
    } catch (error) {
        if (error.status === 401) {
            window.location.assign("login.html");
            return;
        }

        window.interfazInventario.mostrarMensaje(
            elementosInventario.mensajeListaProductos,
            `No fue posible cargar los productos: ${error.message}`
        );
    }
}

document.addEventListener("DOMContentLoaded", iniciarInventario);
