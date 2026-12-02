async function mostrarProductosAPI() {
    const productos = await window.apiInventario.cargarProductosAPI();
    const productosMapeados = productos.map((item) => ({
        idProducto: Number(item.id),
        imagenProducto: window.apiInventario.rutaImagenProducto(item.id),
        nombreProducto: item.nombre || "",
        precioProducto: Number(item.precio || 0),
        stockProducto: Number(item.stock || 0),
        categoriaProducto: item.categoria || ""
    }));

    if (typeof estadoInventario !== "undefined") {
        estadoInventario.productos = productosMapeados;
    }

    window.interfazInventario.mostrarTablaProductos(
        document.getElementById("cuerpoTablaProductos"),
        productosMapeados
    );
}

function manejarCreacionProductoAPI(evento) {
    const formulario = evento.currentTarget;
    const inputIdProducto = document.getElementById("inputIdProducto");

    if (inputIdProducto.value !== "") {
        return;
    }

    evento.preventDefault();
    evento.stopImmediatePropagation();

    const campos = {
        nombre: document.getElementById("inputNombreProducto").value.trim(),
        precio: Number(document.getElementById("inputPrecioProducto").value),
        stock: Number(document.getElementById("inputStockProducto").value),
        categoria: document.getElementById("inputCategoriaProducto").value.trim()
    };
    const resultadoValidacion = window.validacionesProducto.validar({
        nombreProducto: campos.nombre,
        precioProducto: campos.precio,
        stockProducto: campos.stock,
        categoriaProducto: campos.categoria,
        imagenProducto: ""
    });
    const mensaje = document.getElementById("mensajeFormularioProducto");

    window.interfazInventario.limpiarMensaje(mensaje);

    if (!resultadoValidacion.esValido) {
        window.interfazInventario.mostrarErroresFormulario(
            mensaje,
            resultadoValidacion.errores
        );
        return;
    }

    const archivo = document.getElementById("inputImagenProducto").files[0] || null;

    window.apiInventario.crearProductoConImagen(campos, archivo)
        .then(async () => {
            formulario.reset();
            inputIdProducto.value = "";
            window.interfazInventario.mostrarMensaje(
                mensaje,
                "Producto guardado correctamente."
            );

            try {
                await mostrarProductosAPI();
            } catch (error) {
                window.interfazInventario.mostrarMensaje(
                    document.getElementById("mensajeListaProductos"),
                    `El producto se guardó, pero no se pudo actualizar la lista: ${error.message}`
                );
            }
        })
        .catch(async (error) => {
            if (error.productoCreadoId) {
                try {
                    await mostrarProductosAPI();
                } catch (errorCarga) {
                    window.interfazInventario.mostrarMensaje(
                        document.getElementById("mensajeListaProductos"),
                        `No fue posible actualizar la lista: ${errorCarga.message}`
                    );
                }

                window.interfazInventario.mostrarMensaje(
                    mensaje,
                    `El producto #${error.productoCreadoId} se creó, pero no se pudo subir su imagen: ${error.message}`
                );
                return;
            }

            window.interfazInventario.mostrarMensaje(
                mensaje,
                `No fue posible guardar el producto: ${error.message}`
            );
        });
}

const formularioProductoAPI = document.getElementById("formularioProducto");
if (formularioProductoAPI !== null) {
    formularioProductoAPI.addEventListener("submit", manejarCreacionProductoAPI);
}

document.addEventListener("DOMContentLoaded", () => {
    mostrarProductosAPI().catch((error) => {
        window.interfazInventario.mostrarMensaje(
            document.getElementById("mensajeListaProductos"),
            `No fue posible cargar los productos: ${error.message}`
        );
    });
});