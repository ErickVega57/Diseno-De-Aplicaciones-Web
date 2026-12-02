CREATE OR REPLACE VIEW vista_productos_disponibles AS
SELECT
    id,
    nombre,
    precio,
    stock,
    nombre_imagen,
    categoria
FROM INVENTARIO
WHERE stock > 0;