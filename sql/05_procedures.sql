-----------------------------------------------------------------------------------------
-- ARCHIVO: 05_procedures.sql
-- DESCRIPCIÓN: Procedimientos almacenados con IN/OUT, JOIN, GROUP BY, SIGNAL y CURSOR
-----------------------------------------------------------------------------------------

USE biblioteca_web;

DROP PROCEDURE IF EXISTS sp_registrar_prestamo;
DROP PROCEDURE IF EXISTS sp_registrar_devolucion;
DROP PROCEDURE IF EXISTS sp_actualizar_multas_vencidas;
DROP PROCEDURE IF EXISTS sp_reporte_prestamos_fechas;
DROP PROCEDURE IF EXISTS sp_reporte_estadisticas_categorias;

DELIMITER $$

-----------------------------------------------------------------------------------------
-- 1. PROCESO TRANSACCIONAL: Registrar Préstamo (Parámetros IN/OUT + SIGNAL)
-----------------------------------------------------------------------------------------
CREATE PROCEDURE sp_registrar_prestamo(
    IN p_id_socio INT,
    IN p_id_usuario INT,
    IN p_id_libro INT,
    IN p_cantidad INT,
    IN p_dias_prestamo INT,
    OUT p_id_prestamo_generado INT
)
BEGIN
    DECLARE v_socio_activo TINYINT(1);
    DECLARE v_multas_pendientes INT;

    -- Validar existencia y estado activo del socio
    SELECT activo INTO v_socio_activo
    FROM socios
    WHERE id_socio = p_id_socio;

    IF v_socio_activo IS NULL OR v_socio_activo = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: El socio no existe o se encuentra dado de baja.';
    END IF;

    -- Validar que el socio no tenga préstamos vencidos con multa sin resolver
    SELECT COUNT(*) INTO v_multas_pendientes
    FROM prestamos
    WHERE id_socio = p_id_socio AND estado = 'Con Multa';

    IF v_multas_pendientes > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: El socio tiene préstamos vencidos con multa pendiente.';
    END IF;

    -- Insertar encabezado del préstamo
    INSERT INTO prestamos (id_socio, id_usuario, fecha_prestamo, fecha_limite, estado)
    VALUES (p_id_socio, p_id_usuario, NOW(), DATE_ADD(CURDATE(), INTERVAL p_dias_prestamo DAY), 'Activo');

    SET p_id_prestamo_generado = LAST_INSERT_ID();

    -- Insertar detalle (el trigger trg_descontar_stock_prestamo validará y restará el stock)
    INSERT INTO detalle_prestamo (id_prestamo, id_libro, cantidad)
    VALUES (p_id_prestamo_generado, p_id_libro, p_cantidad);
END$$

-----------------------------------------------------------------------------------------
-- 2. PROCESO TRANSACCIONAL: Registrar Devolución y Multa (IN/OUT + SIGNAL)
-----------------------------------------------------------------------------------------
CREATE PROCEDURE sp_registrar_devolucion(
    IN p_id_detalle INT,
    IN p_tarifa_diaria DECIMAL(10,2),
    OUT p_multa_calculada DECIMAL(10,2)
)
BEGIN
    DECLARE v_id_prestamo INT;
    DECLARE v_fecha_limite DATE;
    DECLARE v_fecha_devuelto DATETIME;
    DECLARE v_dias_retraso INT DEFAULT 0;
    DECLARE v_pendientes INT;

    SELECT dp.id_prestamo, dp.fecha_devuelto, p.fecha_limite
    INTO v_id_prestamo, v_fecha_devuelto, v_fecha_limite
    FROM detalle_prestamo dp
    INNER JOIN prestamos p ON dp.id_prestamo = p.id_prestamo
    WHERE dp.id_detalle = p_id_detalle;

    IF v_id_prestamo IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: El detalle de préstamo especificado no existe.';
    END IF;

    IF v_fecha_devuelto IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: Este libro ya fue devuelto anteriormente.';
    END IF;

    -- Calcular días de retraso y multa
    IF CURDATE() > v_fecha_limite THEN
        SET v_dias_retraso = DATEDIFF(CURDATE(), v_fecha_limite);
        SET p_multa_calculada = v_dias_retraso * p_tarifa_diaria;
    ELSE
        SET v_dias_retraso = 0;
        SET p_multa_calculada = 0.00;
    END IF;

    -- Actualizar detalle (dispara trg_devolver_stock_prestamo)
    UPDATE detalle_prestamo
    SET fecha_devuelto = NOW(),
        dias_retraso = v_dias_retraso,
        monto_multa = p_multa_calculada
    WHERE id_detalle = p_id_detalle;

    -- Verificar si quedan libros sin devolver en ese mismo préstamo
    SELECT COUNT(*) INTO v_pendientes
    FROM detalle_prestamo
    WHERE id_prestamo = v_id_prestamo AND fecha_devuelto IS NULL;

    IF v_pendientes = 0 THEN
        UPDATE prestamos
        SET estado = IF(p_multa_calculada > 0, 'Con Multa', 'Devuelto')
        WHERE id_prestamo = v_id_prestamo;
    END IF;
END$$

-----------------------------------------------------------------------------------------
-- 3. AUTOMATIZACIÓN CON CURSOR: Corte masivo de multas vencidas
-----------------------------------------------------------------------------------------
CREATE PROCEDURE sp_actualizar_multas_vencidas(
    IN p_tarifa_diaria DECIMAL(10,2),
    OUT p_registros_actualizados INT
)
BEGIN
    DECLARE v_done INT DEFAULT FALSE;
    DECLARE v_id_detalle INT;
    DECLARE v_id_prestamo INT;
    DECLARE v_fecha_limite DATE;
    DECLARE v_dias INT;

    -- Cursor que selecciona todos los libros no devueltos cuya fecha límite ya pasó
    DECLARE cur_vencidos CURSOR FOR
        SELECT dp.id_detalle, dp.id_prestamo, p.fecha_limite
        FROM detalle_prestamo dp
        INNER JOIN prestamos p ON dp.id_prestamo = p.id_prestamo
        WHERE dp.fecha_devuelto IS NULL
          AND p.fecha_limite < CURDATE();

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = TRUE;

    SET p_registros_actualizados = 0;

    OPEN cur_vencidos;

    leer_loop: LOOP
        FETCH cur_vencidos INTO v_id_detalle, v_id_prestamo, v_fecha_limite;
        IF v_done THEN
            LEAVE leer_loop;
        END IF;

        SET v_dias = DATEDIFF(CURDATE(), v_fecha_limite);

        UPDATE detalle_prestamo
        SET dias_retraso = v_dias,
            monto_multa = v_dias * p_tarifa_diaria
        WHERE id_detalle = v_id_detalle;

        UPDATE prestamos
        SET estado = 'Con Multa'
        WHERE id_prestamo = v_id_prestamo;

        SET p_registros_actualizados = p_registros_actualizados + 1;
    END LOOP;

    CLOSE cur_vencidos;
END$$

-----------------------------------------------------------------------------------------
-- 4. REPORTE CON JOIN: Préstamos por rango de fechas
-----------------------------------------------------------------------------------------
CREATE PROCEDURE sp_reporte_prestamos_fechas(
    IN p_fecha_inicio DATE,
    IN p_fecha_fin DATE
)
BEGIN
    SELECT 
        p.id_prestamo,
        CONCAT(s.nombre, ' ', s.apellidos) AS socio,
        s.correo,
        l.isbn,
        l.titulo AS libro,
        dp.cantidad,
        DATE_FORMAT(p.fecha_prestamo, '%Y-%m-%d %H:%i') AS fecha_prestamo,
        p.fecha_limite,
        IFNULL(DATE_FORMAT(dp.fecha_devuelto, '%Y-%m-%d %H:%i'), 'Pendiente') AS fecha_devuelto,
        dp.dias_retraso,
        dp.monto_multa,
        p.estado,
        u.usuario AS atendido_por
    FROM prestamos p
    INNER JOIN socios s ON p.id_socio = s.id_socio
    INNER JOIN usuarios u ON p.id_usuario = u.id_usuario
    INNER JOIN detalle_prestamo dp ON p.id_prestamo = dp.id_prestamo
    INNER JOIN libros l ON dp.id_libro = l.id_libro
    WHERE DATE(p.fecha_prestamo) BETWEEN p_fecha_inicio AND p_fecha_fin
    ORDER BY p.fecha_prestamo DESC;
END$$

-----------------------------------------------------------------------------------------
-- 5. REPORTE CON JOIN Y GROUP BY: Inventario y demanda por categoría
-----------------------------------------------------------------------------------------
CREATE PROCEDURE sp_reporte_estadisticas_categorias(
    IN p_stock_minimo INT
)
BEGIN
    SELECT 
        c.id_categoria,
        c.nombre AS categoria,
        COUNT(DISTINCT l.id_libro) AS total_titulos,
        IFNULL(SUM(l.stock_total), 0) AS ejemplares_totales,
        IFNULL(SUM(l.stock_disponible), 0) AS ejemplares_disponibles,
        SUM(CASE WHEN l.stock_disponible <= p_stock_minimo THEN 1 ELSE 0 END) AS titulos_stock_bajo,
        COUNT(dp.id_detalle) AS total_veces_prestado,
        IFNULL(SUM(dp.monto_multa), 0.00) AS multas_generadas
    FROM categorias c
    LEFT JOIN libros l ON c.id_categoria = l.id_categoria AND l.activo = 1
    LEFT JOIN detalle_prestamo dp ON l.id_libro = dp.id_libro
    WHERE c.activo = 1
    GROUP BY c.id_categoria, c.nombre
    ORDER BY total_veces_prestado DESC, c.nombre ASC;
END$$

DELIMITER ;