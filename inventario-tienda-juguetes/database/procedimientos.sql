USE tienda_juguetes;

DELIMITER $$

-- 1. Consultar un producto por ID
DROP PROCEDURE IF EXISTS sp_consultar_producto$$
CREATE PROCEDURE sp_consultar_producto(
    IN p_id INT
)
BEGIN
    SELECT
        id,
        nombre,
        precio,
        stock,
        nombre_imagen,
        categoria
    FROM INVENTARIO
    WHERE id = p_id;
END$$

-- 2. Registrar un producto y devolver el registro creado
DROP PROCEDURE IF EXISTS sp_registrar_producto$$
CREATE PROCEDURE sp_registrar_producto(
    IN p_nombre VARCHAR(150),
    IN p_precio DECIMAL(10, 2),
    IN p_stock INT,
    IN p_nombre_imagen VARCHAR(255),
    IN p_categoria VARCHAR(50)
)
BEGIN
    DECLARE v_nuevo_id INT;

    INSERT INTO INVENTARIO (
        nombre,
        precio,
        stock,
        nombre_imagen,
        categoria
    ) VALUES (
        p_nombre,
        p_precio,
        p_stock,
        p_nombre_imagen,
        p_categoria
    );

    SET v_nuevo_id = LAST_INSERT_ID();

    SELECT
        id,
        nombre,
        precio,
        stock,
        nombre_imagen,
        categoria
    FROM INVENTARIO
    WHERE id = v_nuevo_id;
END$$

-- 3. Listar todos los productos ordenados por ID
DROP PROCEDURE IF EXISTS sp_listar_todos_productos$$
CREATE PROCEDURE sp_listar_todos_productos()
BEGIN
    SELECT
        id,
        nombre,
        precio,
        stock,
        nombre_imagen,
        categoria
    FROM INVENTARIO
    ORDER BY id;
END$$

-- 4. Listar todos los productos disponibles (stock > 0) desde la vista
DROP PROCEDURE IF EXISTS sp_listar_productos_disponibles$$
CREATE PROCEDURE sp_listar_productos_disponibles()
BEGIN
    SELECT
        id,
        nombre,
        precio,
        stock,
        nombre_imagen,
        categoria
    FROM vista_productos_disponibles
    ORDER BY id;
END$$

-- 5. Actualizar un producto y devolver filas afectadas + registro actualizado
DROP PROCEDURE IF EXISTS sp_actualizar_producto$$
CREATE PROCEDURE sp_actualizar_producto(
    IN p_id INT,
    IN p_nombre VARCHAR(150),
    IN p_precio DECIMAL(10, 2),
    IN p_stock INT,
    IN p_nombre_imagen VARCHAR(255),
    IN p_categoria VARCHAR(50)
)
BEGIN
    DECLARE v_filas INT DEFAULT 0;

    UPDATE INVENTARIO
    SET
        nombre = p_nombre,
        precio = p_precio,
        stock = p_stock,
        nombre_imagen = p_nombre_imagen,
        categoria = p_categoria
    WHERE id = p_id;

    SET v_filas = ROW_COUNT();

    SELECT v_filas AS filas_afectadas;

    SELECT
        id,
        nombre,
        precio,
        stock,
        nombre_imagen,
        categoria
    FROM INVENTARIO
    WHERE id = p_id;
END$$

-- 6. Eliminar un producto por ID y devolver filas afectadas
DROP PROCEDURE IF EXISTS sp_eliminar_producto$$
CREATE PROCEDURE sp_eliminar_producto(
    IN p_id INT
)
BEGIN
    DELETE FROM INVENTARIO
    WHERE id = p_id;

    SELECT ROW_COUNT() AS filas_afectadas, p_id AS id;
END$$

-- 7. Consultar el hash de usuario por correo
DROP PROCEDURE IF EXISTS sp_consultar_hash_usuario$$
CREATE PROCEDURE sp_consultar_hash_usuario(
    IN p_email VARCHAR(255)
)
BEGIN
    SELECT password_hash
    FROM usuarios
    WHERE email = p_email;
END$$

DELIMITER ;