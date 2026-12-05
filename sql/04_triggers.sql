-- ----------------------------------------------------------------------------
-- ARCHIVO: 04_triggers.sql
-- DESCRIPCIÓN: Triggers de control de inventario y auditoría
-- ----------------------------------------------------------------------------

USE biblioteca_db;

DROP TRIGGER IF EXISTS trg_descontar_stock_prestamo;
DROP TRIGGER IF EXISTS trg_devolver_stock_prestamo;
DROP TRIGGER IF EXISTS trg_auditoria_libros;

DELIMITER $$

-- 1. Trigger: Descuento de stock al registrar un detalle de préstamo
CREATE DEFINER = 'trigger_runner'@'localhost'
TRIGGER trg_descontar_stock_prestamo
BEFORE INSERT ON detalle_prestamo
FOR EACH ROW
BEGIN
    DECLARE v_stock_actual INT;

    SELECT stock_disponible INTO v_stock_actual
    FROM libros
    WHERE id_libro = NEW.id_libro;

    IF v_stock_actual < NEW.cantidad THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: Stock disponible insuficiente para realizar el préstamo.';
    ELSE
        UPDATE libros
        SET stock_disponible = stock_disponible - NEW.cantidad
        WHERE id_libro = NEW.id_libro;
    END IF;
END$$

-- 2. Trigger: Devolución de stock al registrar fecha_devuelto
CREATE DEFINER = 'trigger_runner'@'localhost'
TRIGGER trg_devolver_stock_prestamo
AFTER UPDATE ON detalle_prestamo
FOR EACH ROW
BEGIN
    IF OLD.fecha_devuelto IS NULL AND NEW.fecha_devuelto IS NOT NULL THEN
        UPDATE libros
        SET stock_disponible = stock_disponible + NEW.cantidad
        WHERE id_libro = NEW.id_libro;
    END IF;
END$$

-- 3. Trigger: Auditoría de actualizaciones en la tabla libros
CREATE DEFINER = 'trigger_runner'@'localhost'
TRIGGER trg_auditoria_libros
AFTER UPDATE ON libros
FOR EACH ROW
BEGIN
    INSERT INTO auditoria_sistema (tabla_afectada, accion, registro_id, usuario_bd, detalles)
    VALUES (
        'libros',
        'UPDATE',
        NEW.id_libro,
        USER(),
        CONCAT('Libro "', NEW.titulo, '" | Stock disp: ', OLD.stock_disponible, ' -> ', NEW.stock_disponible, ' | Activo: ', NEW.activo)
    );
END$$

DELIMITER ;