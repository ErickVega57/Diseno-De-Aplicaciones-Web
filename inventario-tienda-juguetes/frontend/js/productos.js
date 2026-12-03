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

document.getElementById("botonDescargarLogs").addEventListener("click", async () => {
  const formato = document.getElementById("formatoLogs")?.value || "xls";
  try {
    const respuesta = await descargarLogs(formato);
    
    const blob = respuesta instanceof Blob 
      ? respuesta 
      : (respuesta?.blob instanceof Blob ? respuesta.blob : await respuesta.blob());

    const url = window.URL.createObjectURL(blob);
    const enlace = document.createElement("a");
    enlace.href = url;
    enlace.download = `logs_inventario.${formato}`;
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();
    window.URL.revokeObjectURL(url);
  } catch (error) {
    console.error("Error al descargar logs:", error);
    alert("No se pudieron descargar los logs.");
  }
});

window.servicioProductos = Object.freeze({
    cargar: cargarProductosAPI
});
