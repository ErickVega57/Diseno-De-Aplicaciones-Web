DELIMITER $$

CREATE TRIGGER trg_inventario_after_insert
AFTER INSERT ON INVENTARIO
FOR EACH ROW
BEGIN
    INSERT INTO LOGS (
        producto_id,
        accion,
        nombre_nuevo,
        precio_nuevo,
        stock_nuevo
    ) VALUES (
        NEW.id,
        'INSERT',
        NEW.nombre,
        NEW.precio,
        NEW.stock
    );
END$$

CREATE TRIGGER trg_inventario_after_update
AFTER UPDATE ON INVENTARIO
FOR EACH ROW
BEGIN
    INSERT INTO LOGS (
        producto_id,
        accion,
        nombre_anterior,
        nombre_nuevo,
        precio_anterior,
        precio_nuevo,
        stock_anterior,
        stock_nuevo
    ) VALUES (
        NEW.id,
        'UPDATE',
        OLD.nombre,
        NEW.nombre,
        OLD.precio,
        NEW.precio,
        OLD.stock,
        NEW.stock
    );
END$$

CREATE TRIGGER trg_inventario_after_delete
AFTER DELETE ON INVENTARIO
FOR EACH ROW
BEGIN
    INSERT INTO LOGS (
        producto_id,
        accion,
        nombre_anterior,
        precio_anterior,
        stock_anterior
    ) VALUES (
        OLD.id,
        'DELETE',
        OLD.nombre,
        OLD.precio,
        OLD.stock
    );
END$$

DELIMITER ;
