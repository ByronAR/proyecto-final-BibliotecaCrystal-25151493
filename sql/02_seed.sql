----------------------------------------------------------------------------------
-- ARCHIVO: 02_seed.sql
-- DESCRIPCIÓN: Poblado inicial de catálogos (mín. 10 registros) y datos de prueba
----------------------------------------------------------------------------------

USE biblioteca_db;

-- ============================================================================
-- 1. CATEGORÍAS (10 registros)
-- ============================================================================
INSERT INTO categorias (nombre, descripcion, activo) VALUES
('Ingeniería y Tecnología', 'Libros de programación, redes, bases de datos y desarrollo de software.', 1),
('Ciencias Exactas', 'Matemáticas, álgebra lineal, cálculo, física y estadística.', 1),
('Literatura Universal', 'Novelas clásicas, cuentos y obras representativas de la literatura mundial.', 1),
('Ciencia Ficción y Fantasía', 'Obras de ficción especulativa, mundos imaginarios y tecnología futura.', 1),
('Historia y Geografía', 'Historia universal, historia de México y estudios geográficos.', 1),
('Administración y Economía', 'Gestión empresarial, finanzas, contabilidad y liderazgo.', 1),
('Filosofía y Psicología', 'Pensamiento filosófico, ética, conducta humana y desarrollo personal.', 1),
('Arte y Diseño', 'Arquitectura, diseño gráfico, fotografía e historia del arte.', 1),
('Divulgación Científica', 'Libros accesibles sobre astronomía, biología, evolución y ciencia.', 1),
('Derecho y Legislación', 'Leyes federales, derecho civil, laboral y constitucional.', 1);

-- ============================================================================
-- 2. AUTORES (10 registros)
-- ============================================================================
INSERT INTO autores (nombre, apellidos, nacionalidad, activo) VALUES
('Robert C.', 'Martin', 'Estadounidense', 1),
('Abraham', 'Silberschatz', 'Israelí-Estadounidense', 1),
('Gabriel', 'García Márquez', 'Colombiana', 1),
('Frank', 'Herbert', 'Estadounidense', 1),
('Isaac', 'Asimov', 'Ruso-Estadounidense', 1),
('Carl', 'Sagan', 'Estadounidense', 1),
('George', 'Orwell', 'Británica', 1),
('Idalberto', 'Chiavenato', 'Brasileña', 1),
('Juan', 'Rulfo', 'Mexicana', 1),
('Andrew S.', 'Tanenbaum', 'Estadounidense', 1);

-- ============================================================================
-- 3. SOCIOS (10 registros)
-- ============================================================================
INSERT INTO socios (nombre, apellidos, correo, telefono, activo) VALUES
('Carlos Eduardo', 'Mendoza Ruiz', 'carlos.mendoza@correo.com', '4491112233', 1),
('Valeria Sofía', 'Gómez Paredes', 'valeria.gomez@correo.com', '4492223344', 1),
('Alejandro', 'Torres Salinas', 'alejandro.torres@correo.com', '4493334455', 1),
('Mariana', 'Castillo Navarro', 'mariana.castillo@correo.com', '4494445566', 1),
('Diego Armando', 'Reyes López', 'diego.reyes@correo.com', '4495556677', 1),
('Fernanda', 'Ortiz Delgado', 'fernanda.ortiz@correo.com', '4496667788', 1),
('Luis Fernando', 'Morales Cruz', 'luis.morales@correo.com', '4497778899', 1),
('Paola Andrea', 'Jiménez Vega', 'paola.jimenez@correo.com', '4498889900', 1),
('Javier', 'Herrera Chávez', 'javier.herrera@correo.com', '4499990011', 1),
('Sofía Isabel', 'Ramos Aguilar', 'sofia.ramos@correo.com', '4491234567', 1);

-- ============================================================================
-- 4. USUARIOS DEL SISTEMA (Roles para Login C# y Roles MySQL/PHP)
-- Contraseña de prueba para todos: Biblio2026*
-- ============================================================================
INSERT INTO usuarios (usuario, contrasena, rol, activo) VALUES
('admin_biblio', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrador', 1),
('operador_turno1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operador', 1),
('operador_turno2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operador', 1),
('auditor_interno', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'auditor', 1);

-- ============================================================================
-- 5. LIBROS (10 registros - Incluye libros con stock bajo para reportes)
-- ============================================================================
INSERT INTO libros (isbn, titulo, editorial, anio_publicacion, stock_total, stock_disponible, id_categoria, activo) VALUES
('978-0132350884', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Prentice Hall', 2008, 5, 4, 1, 1),
('978-0073523323', 'Fundamentos de Bases de Datos', 'McGraw-Hill', 2014, 6, 5, 1, 1),
('978-0132126953', 'Redes de Computadoras', 'Pearson', 2012, 4, 2, 1, 1),
('978-8497592208', 'Cien años de soledad', 'Debolsillo', 2003, 8, 7, 3, 1),
('978-0441172719', 'Dune', 'Ace Books', 1990, 5, 4, 4, 1),
('978-0553293357', 'Fundación', 'Bantam Spectra', 1991, 4, 4, 4, 1),
('978-0345539434', 'Cosmos', 'Ballantine Books', 2013, 3, 2, 9, 1),
('978-0451524935', '1984', 'Signet Classic', 1961, 6, 6, 3, 1),
('978-6071509833', 'Introducción a la Teoría General de la Administración', 'McGraw-Hill', 2019, 5, 5, 6, 1),
('978-9681600006', 'Pedro Páramo', 'Fondo de Cultura Económica', 2005, 3, 2, 3, 1);

-- ============================================================================
-- 6. RELACIÓN LIBRO - AUTOR (N:M)
-- ============================================================================
INSERT INTO libro_autor (id_libro, id_autor) VALUES
(1, 1),  -- Clean Code -> Robert C. Martin
(2, 2),  -- Fundamentos de BD -> Abraham Silberschatz
(3, 10), -- Redes de Computadoras -> Andrew S. Tanenbaum
(4, 3),  -- Cien años de soledad -> Gabriel García Márquez
(5, 4),  -- Dune -> Frank Herbert
(6, 5),  -- Fundación -> Isaac Asimov
(7, 6),  -- Cosmos -> Carl Sagan
(8, 7),  -- 1984 -> George Orwell
(9, 8),  -- Administración -> Idalberto Chiavenato
(10, 9); -- Pedro Páramo -> Juan Rulfo

-- ============================================================================
-- 7. PRÉSTAMOS Y DETALLES DE PRUEBA (Coherentes con el stock_disponible)
-- ============================================================================
INSERT INTO prestamos (id_socio, id_usuario, fecha_prestamo, fecha_limite, estado) VALUES
(1, 2, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Activo'),
(2, 2, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Con Multa'),
(3, 3, DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'Devuelto'),
(4, 2, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'Activo');

INSERT INTO detalle_prestamo (id_prestamo, id_libro, cantidad, fecha_devuelto, dias_retraso, monto_multa) VALUES
(1, 1, 1, NULL, 0, 0.00),                                            -- Clean Code prestado (5 -> 4 disp)
(1, 2, 1, NULL, 0, 0.00),                                            -- Fundamentos BD prestado (6 -> 5 disp)
(2, 3, 2, NULL, 3, 45.00),                                           -- Redes (2 copias) vencido hace 3 días (4 -> 2 disp)
(3, 4, 1, DATE_SUB(NOW(), INTERVAL 9 DAY), 0, 0.00),                 -- Cien años devuelto a tiempo
(4, 5, 1, NULL, 0, 0.00),                                            -- Dune prestado (5 -> 4 disp)
(4, 7, 1, NULL, 0, 0.00),                                            -- Cosmos prestado (3 -> 2 disp)
(4, 10, 1, NULL, 0, 0.00);                                           -- Pedro Páramo prestado (3 -> 2 disp)