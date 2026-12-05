-- ----------------------------------------------------------------------------
-- ARCHIVO: 01_schema.sql
-- DESCRIPCIÓN: Creación de la base de datos, tablas, restricciones e índices
-- ----------------------------------------------------------------------------

DROP DATABASE IF EXISTS biblioteca_db;
CREATE DATABASE biblioteca_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE biblioteca_db;

-- ----------------------------------------------------------------------------
-- 1. CATÁLOGOS INDEPENDIENTES
-- ----------------------------------------------------------------------------

CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1 CHECK (activo IN (0, 1))
);

CREATE TABLE autores (
    id_autor INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    nacionalidad VARCHAR(80) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1 CHECK (activo IN (0, 1)),
    INDEX idx_autor_nombre (apellidos, nombre)
);

CREATE TABLE socios (
    id_socio INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    telefono VARCHAR(20) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activo TINYINT(1) NOT NULL DEFAULT 1 CHECK (activo IN (0, 1)),
    INDEX idx_socio_nombre (apellidos, nombre)
);

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'operador', 'auditor') NOT NULL DEFAULT 'operador',
    activo TINYINT(1) NOT NULL DEFAULT 1 CHECK (activo IN (0, 1))
);

-- ----------------------------------------------------------------------------
-- 2. CATÁLOGO PRINCIPAL Y RELACIÓN N:M
-- ----------------------------------------------------------------------------

CREATE TABLE libros (
    id_libro INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) NOT NULL UNIQUE,
    titulo VARCHAR(200) NOT NULL,
    editorial VARCHAR(100) NULL,
    anio_publicacion INT NULL,
    stock_total INT NOT NULL DEFAULT 1,
    stock_disponible INT NOT NULL DEFAULT 1,
    id_categoria INT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1 CHECK (activo IN (0, 1)),
    CONSTRAINT chk_libro_stock_total CHECK (stock_total >= 0),
    CONSTRAINT chk_libro_stock_disp CHECK (stock_disponible >= 0 AND stock_disponible <= stock_total),
    FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_libro_titulo (titulo),
    INDEX idx_libro_categoria (id_categoria)
);

CREATE TABLE libro_autor (
    id_libro_autor INT AUTO_INCREMENT PRIMARY KEY,
    id_libro INT NOT NULL,
    id_autor INT NOT NULL,
    CONSTRAINT uq_libro_autor_par UNIQUE (id_libro, id_autor),
    FOREIGN KEY (id_libro)REFERENCES libros(id_libro) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_autor) REFERENCES autores(id_autor) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_libro_autor_autor (id_autor)
);

-- ----------------------------------------------------------------------------
-- 3. TABLAS TRANSACCIONALES Y AUDITORÍA
-- ----------------------------------------------------------------------------

CREATE TABLE prestamos (
    id_prestamo INT AUTO_INCREMENT PRIMARY KEY,
    id_socio INT NOT NULL,
    id_usuario INT NOT NULL,
    fecha_prestamo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_limite DATE NOT NULL,
    estado ENUM('Activo', 'Devuelto', 'Con Multa') NOT NULL DEFAULT 'Activo',
    FOREIGN KEY (id_socio) REFERENCES socios(id_socio) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_prestamo_socio (id_socio),
    INDEX idx_prestamo_fecha (fecha_prestamo),
    INDEX idx_prestamo_estado (estado)
);

CREATE TABLE detalle_prestamo (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_prestamo INT NOT NULL,
    id_libro INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    fecha_devuelto DATETIME NULL,
    dias_retraso INT NOT NULL DEFAULT 0,
    monto_multa DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    CONSTRAINT chk_detalle_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalle_retraso CHECK (dias_retraso >= 0),
    CONSTRAINT chk_detalle_multa CHECK (monto_multa >= 0.00),
    FOREIGN KEY (id_prestamo) REFERENCES prestamos(id_prestamo) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_libro) REFERENCES libros(id_libro) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_detalle_prestamo (id_prestamo),
    INDEX idx_detalle_libro (id_libro)
);

CREATE TABLE auditoria_sistema (
    id_auditoria INT AUTO_INCREMENT PRIMARY KEY NOT NULL,
    tabla_afectada VARCHAR(50) NOT NULL,
    accion ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    registro_id INT NOT NULL,
    usuario_bd VARCHAR(100) NOT NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    detalles TEXT NULL,
    INDEX idx_auditoria_tabla_fecha (tabla_afectada, fecha_hora)
);