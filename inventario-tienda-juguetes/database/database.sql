CREATE DATABASE IF NOT EXISTS tienda_juguetes;
USE tienda_juguetes;

-- Tabla de credenciales de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Tabla de inventario
CREATE TABLE INVENTARIO (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL CHECK (precio >= 0),
    stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
    nombre_imagen VARCHAR(255) NOT NULL,
    categoria ENUM(
        'Construccion',
        'Figuras de accion',
        'Juegos de mesa',
        'Juguetes educativos',
        'Manualidades',
        'Muñecas',
        'Peluches',
        'Primera infancia',
        'Vehiculos',
        'Juguetes de aire libre'
    ) NOT NULL
);

CREATE TABLE LOGS (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    accion ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    nombre_anterior VARCHAR(150) NULL,
    nombre_nuevo VARCHAR(150) NULL,
    precio_anterior DECIMAL(10, 2) NULL,
    precio_nuevo DECIMAL(10, 2) NULL,
    stock_anterior INT NULL,
    stock_nuevo INT NULL,
    fecha_evento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

