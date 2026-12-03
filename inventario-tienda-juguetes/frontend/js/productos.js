async function cargarProductosAPI() {
    const respuesta = await window.apiInventario.listarProductos();

    return respuesta.productos.map((producto) => ({
        idProducto: Number(producto.id),
        imagenProducto: window.apiInventario.rutaImagenProducto(producto.id),
        nombreImagen: producto.nombreImagen || "SinImagen.png",
        nombreProducto: producto.nombre || "",
        precioProducto: Number(producto.precio),
        stockProducto: Number(producto.stock),
        categoriaProducto: producto.categoria || ""
    }));
}

window.servicioProductos = Object.freeze({
    cargar: cargarProductosAPI
});
