-- schema_completo.sql - Script completo de base de datos para Full Motos Parts
-- Este script crea la base de datos, tablas, usuarios e inserta datos de ejemplo

-- Crear la base de datos si no existe
CREATE DATABASE IF NOT EXISTS full_motos_parts 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_spanish_ci;

USE full_motos_parts;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    telefono VARCHAR(20),
    rol ENUM('administrador', 'supervisor', 'usuario') DEFAULT 'usuario',
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ultimo_login TIMESTAMP NULL,
    INDEX idx_usuario (usuario),
    INDEX idx_estado (estado),
    INDEX idx_rol (rol)
);

-- Tabla de productos
CREATE TABLE IF NOT EXISTS productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    marca VARCHAR(100) NOT NULL,
    categoria VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(12,2) NOT NULL,
    precio_compra DECIMAL(12,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT DEFAULT 5,
    codigo_barras VARCHAR(50) UNIQUE,
    proveedor VARCHAR(100),
    ubicacion VARCHAR(100),
    peso DECIMAL(10,2),
    dimensiones VARCHAR(50),
    fecha_ingreso TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    estado ENUM('activo', 'inactivo', 'descontinuado') DEFAULT 'activo',
    imagen VARCHAR(255),
    INDEX idx_categoria (categoria),
    INDEX idx_marca (marca),
    INDEX idx_stock (stock),
    INDEX idx_estado (estado),
    INDEX idx_precio (precio)
);

-- Tabla de movimientos de inventario
CREATE TABLE IF NOT EXISTS movimientos_inventario (
    id INT PRIMARY KEY AUTO_INCREMENT,
    producto_id INT NOT NULL,
    tipo ENUM('entrada', 'salida', 'ajuste') NOT NULL,
    cantidad INT NOT NULL,
    stock_anterior INT NOT NULL,
    stock_nuevo INT NOT NULL,
    motivo VARCHAR(255),
    usuario_id INT NOT NULL,
    fecha_movimiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    referencia VARCHAR(100),
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_fecha (fecha_movimiento),
    INDEX idx_tipo (tipo),
    INDEX idx_producto (producto_id)
);

-- Tabla de reportes
CREATE TABLE IF NOT EXISTS reportes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    tipo ENUM('inventario', 'ventas', 'usuarios', 'movimientos', 'stock') NOT NULL,
    parametros TEXT,
    usuario_id INT NOT NULL,
    fecha_generacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    archivo_path VARCHAR(255),
    estado ENUM('pendiente', 'completado', 'error') DEFAULT 'pendiente',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_tipo (tipo),
    INDEX idx_fecha (fecha_generacion),
    INDEX idx_estado (estado)
);

-- Tabla de categorías
CREATE TABLE IF NOT EXISTS categorias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) UNIQUE NOT NULL,
    descripcion TEXT,
    estado ENUM('activa', 'inactiva') DEFAULT 'activa',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_estado (estado)
);

-- Tabla de marcas
CREATE TABLE IF NOT EXISTS marcas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) UNIQUE NOT NULL,
    descripcion TEXT,
    estado ENUM('activa', 'inactiva') DEFAULT 'activa',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_estado (estado)
);

-- Tabla de proveedores
CREATE TABLE IF NOT EXISTS proveedores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    contacto VARCHAR(100),
    telefono VARCHAR(20),
    email VARCHAR(100),
    direccion TEXT,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_estado (estado)
);

-- CAJA
CREATE TABLE IF NOT EXISTS movimientos_inventario (
    id INT PRIMARY KEY AUTO_INCREMENT,
    producto_id INT NOT NULL,
    tipo ENUM('entrada', 'salida') NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    fecha_movimiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT NOT NULL,
    FOREIGN KEY (producto_id) REFERENCES productos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

ALTER TABLE movimientos_inventario 
ADD COLUMN precio_venta DECIMAL(10,2) DEFAULT 0,
ADD COLUMN total_venta DECIMAL(10,2) DEFAULT 0;

-- Insertar datos iniciales de usuarios
INSERT INTO usuarios (nombre, usuario, contrasena, email, telefono, rol) VALUES


-- Insertar categorías
INSERT INTO categorias (nombre, descripcion) VALUES


-- Insertar marcas
INSERT INTO marcas (nombre, descripcion) VALUES


-- Insertar proveedores
INSERT INTO proveedores (nombre, contacto, telefono, email, direccion) VALUES


-- Insertar productos de ejemplo
INSERT INTO productos (nombre, marca, categoria, descripcion, precio, precio_compra, stock, stock_minimo, codigo_barras, proveedor) VALUES


-- Insertar movimientos de inventario de ejemplo
INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, stock_anterior, stock_nuevo, motivo, usuario_id, referencia) VALUES


-- Insertar reportes de ejemplo
INSERT INTO reportes (nombre, tipo, parametros, usuario_id, estado, fecha_generacion) VALUES


-- Crear vistas útiles
CREATE VIEW vista_productos_completa AS
SELECT 
    p.*,
    c.nombre as nombre_categoria,
    m.nombre as nombre_marca,
    CASE 
        WHEN p.stock = 0 THEN 'agotado'
        WHEN p.stock <= p.stock_minimo THEN 'bajo_stock'
        WHEN p.stock <= p.stock_minimo * 2 THEN 'stock_medio'
        ELSE 'stock_ok'
    END as estado_stock
FROM productos p
LEFT JOIN categorias c ON p.categoria = c.nombre
LEFT JOIN marcas m ON p.marca = m.nombre;

CREATE VIEW vista_movimientos_detallados AS
SELECT 
    m.*,
    p.nombre as producto_nombre,
    p.marca as producto_marca,
    u.nombre as usuario_nombre,
    u.usuario as usuario_login
FROM movimientos_inventario m
JOIN productos p ON m.producto_id = p.id
JOIN usuarios u ON m.usuario_id = u.id;

    CREATE VIEW vista_reportes_detallados AS
    SELECT 
        r.*,
        u.nombre as usuario_nombre,
        u.usuario as usuario_login
    FROM reportes r
    JOIN usuarios u ON r.usuario_id = u.id;

CREATE VIEW vista_productos_bajo_stock AS
SELECT 
    p.*,
    (p.stock_minimo - p.stock) as faltante
FROM productos p
WHERE p.stock <= p.stock_minimo AND p.estado = 'activo'
ORDER BY faltante DESC;

-- Crear usuario para la aplicación
CREATE USER IF NOT EXISTS 'fullmotos_user'@'localhost' IDENTIFIED BY 'Password123!';
GRANT SELECT, INSERT, UPDATE, DELETE ON full_motos_parts.* TO 'fullmotos_user'@'localhost';
FLUSH PRIVILEGES;

-- Mostrar mensaje de éxito
SELECT '✅ Base de datos full_motos_parts creada exitosamente!' as Mensaje;
SELECT '📊 Tablas creadas: usuarios, productos, movimientos_inventario, reportes, categorias, marcas, proveedores' as Informacion;
SELECT '👤 Usuarios de prueba: admin/admin123, Pilar/Agudelo0108' as Credenciales;
SELECT '📦 Productos de ejemplo: 14 productos insertados' as Inventario;

-- Ver todas las tablas
SHOW TABLES;

-- Ver usuarios creados
SELECT * FROM usuarios;

-- Ver productos
SELECT * FROM productos LIMIT 5;

-- Ver conteo total
SELECT 
    (SELECT COUNT(*) FROM usuarios) as total_usuarios,
    (SELECT COUNT(*) FROM productos) as total_productos,
    (SELECT COUNT(*) FROM movimientos_inventario) as total_movimientos;