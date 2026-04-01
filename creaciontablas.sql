-- Creación de la Base de Datos APEX PARTS
DROP DATABASE IF EXISTS apex_parts_db;
CREATE DATABASE apex_parts_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE apex_parts_db;

-- 1. Tabla de USUARIOS (Para el Login con Roles)
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    PASSWORD VARCHAR(255) NOT NULL,
    rol ENUM('Administrador', 'Vendedor') NOT NULL DEFAULT 'Vendedor',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabla de CATEGORIAS (Motor, Frenos, Suspensión...)
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre_categoria VARCHAR(50) NOT NULL
);

-- 3. Tabla de MARCAS DE VEHICULO (Toyota, Honda, Ford...)
CREATE TABLE marcas_vehiculo (
    id_marca INT AUTO_INCREMENT PRIMARY KEY,
    nombre_marca VARCHAR(50) NOT NULL
);

-- 4. Tabla de MODELOS DE VEHICULO (Civic, Corolla...)
CREATE TABLE modelos_vehiculo (
    id_modelo INT AUTO_INCREMENT PRIMARY KEY,
    id_marca INT NOT NULL,
    nombre_modelo VARCHAR(50) NOT NULL,
    anio_inicio INT NOT NULL, -- Ej: 2010
    anio_fin INT NOT NULL,    -- Ej: 2015
    FOREIGN KEY (id_marca) REFERENCES marcas_vehiculo(id_marca) ON DELETE CASCADE
);

-- 5. Tabla de REPUESTOS (El Inventario Maestro)
CREATE TABLE repuestos (
    id_repuesto INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(20) UNIQUE NOT NULL, -- Código de barra o interno
    nombre_repuesto VARCHAR(100) NOT NULL,
    descripcion TEXT,
    marca_fabricante VARCHAR(50), -- Ej: Bosch, KYB
    id_categoria INT,
    precio_compra DECIMAL(10,2) NOT NULL, -- Costo (Solo Admin)
    precio_venta DECIMAL(10,2) NOT NULL,  -- Precio Público
    stock_actual INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,  -- Para alertas
    imagen_url VARCHAR(255) DEFAULT 'default.png',
    FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
);

-- 6. Tabla de COMPATIBILIDAD (La Magia de "Muchos a Muchos")
-- Une un Repuesto con un Modelo específico
CREATE TABLE compatibilidad (
    id_compatibilidad INT AUTO_INCREMENT PRIMARY KEY,
    id_repuesto INT NOT NULL,
    id_modelo INT NOT NULL,
    FOREIGN KEY (id_repuesto) REFERENCES repuestos(id_repuesto) ON DELETE CASCADE,
    FOREIGN KEY (id_modelo) REFERENCES modelos_vehiculo(id_modelo) ON DELETE CASCADE
);

-- 7. Tabla de VENTAS (Encabezado)
CREATE TABLE ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    codigo_factura VARCHAR(20) UNIQUE,
    id_usuario INT NOT NULL, -- Quién vendió
    cliente_nombre VARCHAR(100) DEFAULT 'Consumidor Final',
    cliente_rtn VARCHAR(20),
    fecha_venta DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_venta DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
);

-- 8. Tabla de DETALLE DE VENTAS (Qué se llevó)
CREATE TABLE detalle_ventas (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_repuesto INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES ventas(id_venta) ON DELETE CASCADE,
    FOREIGN KEY (id_repuesto) REFERENCES repuestos(id_repuesto)
);

-- INSERTAR DATOS DE PRUEBA (Usuario Administrador)
-- Usuario: admin | Contraseña: 123
INSERT INTO usuarios (nombre_completo, usuario, PASSWORD, rol) 
VALUES ('Administrador General', 'admin', '$2y$10$wS.9s.s.s.s.s.s.s.s.s.s.s.s.s', 'Administrador');
-- Nota: La contraseña encriptada de arriba es solo ejemplo, la generaremos bien con PHP luego.
-- Pero para empezar insertaremos uno sin encriptar temporalmente para probar login simple o actualizamos luego.
UPDATE usuarios SET PASSWORD = '123' WHERE usuario = 'admin';

INSERT INTO usuarios (nombre_completo, usuario, PASSWORD, rol) 
VALUES ('Jose Admin', 'jose', '12345', 'Administrador');


USE apex_parts_db;
TRUNCATE TABLE usuarios;
INSERT INTO usuarios (nombre_completo, usuario, PASSWORD, rol) 
VALUES ('Jose Admin', 'jose', '12345', 'Administrador');

INSERT INTO categorias (nombre_categoria) VALUES 
('Motor'), ('Suspensión'), ('Frenos'), ('Eléctrico'), ('Carrocería'), ('Interior'), ('Accesorios Tuning');


-- Tabla para guardar los datos de tu empresa y la SAR
CREATE TABLE configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_empresa VARCHAR(100),
    rtn VARCHAR(20),
    direccion TEXT,
    telefono VARCHAR(20),
    correo VARCHAR(50),
    cai VARCHAR(40),
    rango_inicial VARCHAR(30),
    rango_final VARCHAR(30),
    fecha_limite DATE,
    leyenda_sar TEXT
);

-- Insertamos tus datos de prueba (MODIFÍCALOS CON TUS DATOS REALES LUEGO)
INSERT INTO configuracion (nombre_empresa, rtn, direccion, telefono, correo, cai, rango_inicial, rango_final, fecha_limite, leyenda_sar)
VALUES (
    'APEX PARTS S. DE R.L.', 
    '08011990123456', 
    'Col. Kennedy, 3ra Entrada, Tegucigalpa, Honduras', 
    '2230-5588', 
    'ventas@apexparts.hn',
    '3245AB-8976CD-1234EF-5678GH-9012IJ-34', 
    '000-001-01-00000001', 
    '000-001-01-00005000', 
    '2024-12-31',
    'LA FACTURA ES BENEFICIO DE TODOS, EXÍJALA.'
);


CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre_cliente VARCHAR(100) NOT NULL,
    rtn_cliente VARCHAR(20),
    telefono_cliente VARCHAR(20),
    direccion_cliente TEXT,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Insertamos al cliente por defecto
INSERT INTO clientes (nombre_cliente, rtn_cliente, telefono_cliente, direccion_cliente) 
VALUES ('CONSUMIDOR FINAL', '', '', '');


ALTER TABLE ventas ADD COLUMN estado VARCHAR(20) DEFAULT 'OK';


CREATE TABLE movimientos (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_repuesto INT NOT NULL,
    id_usuario INT NOT NULL,
    tipo_movimiento ENUM('ENTRADA', 'SALIDA', 'AJUSTE') NOT NULL,
    cantidad INT NOT NULL,
    stock_anterior INT NOT NULL,
    stock_nuevo INT NOT NULL,
    detalle VARCHAR(200),
    fecha_movimiento DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE proveedores (
    id_proveedor INT AUTO_INCREMENT PRIMARY KEY,
    nombre_empresa VARCHAR(100) NOT NULL,
    vendedor_contacto VARCHAR(100),
    telefono VARCHAR(20),
    email VARCHAR(50),
    direccion TEXT
);

-- Insertamos un genérico
INSERT INTO proveedores (nombre_empresa, vendedor_contacto) VALUES ('PROVEEDOR GENÉRICO', 'Mostrador');


CREATE TABLE gastos (
    id_gasto INT AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(200) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    id_usuario INT NOT NULL,
    fecha_gasto DATETIME DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE repuestos ADD COLUMN codigo_barras VARCHAR(100) AFTER sku;

-- Tabla para el encabezado de la cotización web
CREATE TABLE cotizaciones_web (
    id_cotizacion INT AUTO_INCREMENT PRIMARY KEY,
    nombre_cliente VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    mensaje TEXT,
    estado ENUM('PENDIENTE', 'PROCESADA') DEFAULT 'PENDIENTE',
    fecha_solicitud DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabla para los productos de esa cotización
CREATE TABLE detalle_cotizaciones (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_cotizacion INT NOT NULL,
    id_repuesto INT NOT NULL,
    cantidad INT NOT NULL,
    FOREIGN KEY (id_cotizacion) REFERENCES cotizaciones_web(id_cotizacion) ON DELETE CASCADE
);


-- Tabla para guardar los datos del solicitante
CREATE TABLE cotizaciones_web (
    id_cotizacion INT AUTO_INCREMENT PRIMARY KEY,
    nombre_cliente VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    mensaje TEXT,
    estado ENUM('PENDIENTE', 'PROCESADA') DEFAULT 'PENDIENTE',
    fecha_solicitud DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabla para guardar los productos que pidió
CREATE TABLE detalle_cotizaciones (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_cotizacion INT NOT NULL,
    id_repuesto INT NOT NULL,
    cantidad INT NOT NULL,
    FOREIGN KEY (id_cotizacion) REFERENCES cotizaciones_web(id_cotizacion) ON DELETE CASCADE
);



-- 1. Tabla para los consejos
CREATE TABLE tips (
    id_tip INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200),
    resumen VARCHAR(255),
    contenido LONGTEXT, -- Aquí va el texto largo completo
    imagen_url VARCHAR(200),
    fecha_publicacion DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Insertamos los 3 artículos que ya tienes (con tus imágenes locales)
INSERT INTO tips (titulo, resumen, imagen_url, contenido) VALUES 
('¿Cuándo cambiar el aceite?', 
 'No esperes a que el motor suene mal. Revisa el nivel cada 1,000 km y cámbialo según el manual.', 
 'content/img/tip-aceite.jpg', 
 '<p>El aceite es la sangre de tu motor. Su función principal es lubricar las partes móviles para evitar la fricción y el desgaste prematuro, además de limpiar y refrigerar el motor.</p>
  <h3>¿Cada cuánto debo cambiarlo?</h3>
  <p>Aunque la regla general solía ser cada 5,000 km, los aceites sintéticos modernos permiten intervalos de 10,000 a 15,000 km. Sin embargo, debes revisar el manual de tu fabricante.</p>
  <h3>Señales de alerta:</h3>
  <ul>
    <li>Aceite color negro intenso y textura arenosa.</li>
    <li>Ruidos metálicos en el motor (golpeteo).</li>
    <li>Luz de "Check Engine" o la aceitera encendida en el tablero.</li>
  </ul>
  <p><strong>Recomendación Apex:</strong> Revisa el nivel con la varilla cada vez que llenes el tanque de combustible.</p>'),

('Ruidos en los Frenos', 
 'Si escuchas un chirrido metálico al frenar, tus pastillas podrían estar cristalizadas o gastadas.', 
 'content/img/tip-frenos.jpg', 
 '<p>El sistema de frenos es el componente de seguridad más importante de tu vehículo. Los ruidos suelen ser la primera señal de que algo anda mal.</p>
  <h3>Tipos de Ruidos y qué significan:</h3>
  <p><strong>1. Chirrido agudo:</strong> Generalmente indica que las pastillas de freno están llegando al final de su vida útil. Muchos fabricantes incluyen una pieza metálica que roza el disco a propósito para avisarte.</p>
  <p><strong>2. Sonido de raspado grave (Metal con Metal):</strong> ¡Peligro! Tus pastillas se han acabado por completo y el metal de la base está destruyendo el disco de freno. Detén el auto inmediatamente.</p>
  <h3>¿Cristalización?</h3>
  <p>A veces, si frenas muy fuerte y las pastillas se sobrecalientan, la superficie se endurece (se cristaliza) y pierde capacidad de frenado, generando ruidos aunque estén nuevas.</p>'),

('Presión de Neumáticos', 
 'Una presión incorrecta aumenta el consumo de combustible y desgasta las llantas de forma irregular.', 
 'content/img/tip-llantas.jpg', 
 '<p>Las llantas son el único punto de contacto entre tu auto y la carretera. Una presión incorrecta afecta la estabilidad, el frenado y el consumo.</p>
  <h3>¿Dónde ver la presión correcta?</h3>
  <p>NUNCA te guíes por el número máximo que dice en la llanta. La presión correcta para tu auto está en una calcomanía en el <strong>marco de la puerta del conductor</strong> o en la tapa del combustible.</p>
  <h3>Consecuencias de mala presión:</h3>
  <ul>
    <li><strong>Baja presión:</strong> La llanta se calienta más, se desgasta por los bordes y gastas más gasolina.</li>
    <li><strong>Alta presión:</strong> El auto rebota más, se pierde agarre y la llanta se desgasta por el centro.</li>
  </ul>
  <p>Mide la presión siempre con las llantas "frías" (antes de rodar más de 3 km).</p>');
  
  
  
  apex_parts_db
  
  
  
  
  DESCRIBE ventas;
  
  DESCRIBE gastos
  
  
  -- ---------------------------------------------------------
-- SCRIPT DE REORDENAMIENTO DE USUARIOS - APEXPARTS
-- ---------------------------------------------------------

-- PASO 1: Convertir a "Jose" (actualmente ID 2) en ID 1
-- Nota: Al hacer esto, Jose "heredará" los cierres que hizo el antiguo Admin eliminado.
UPDATE usuarios SET id_usuario = 1 WHERE usuario = 'jose';

-- Actualizamos todas las tablas para que lo que hizo Jose (2) ahora apunte al (1)
UPDATE ventas SET id_usuario = 1 WHERE id_usuario = 2;
UPDATE gastos SET id_usuario = 1 WHERE id_usuario = 2;
UPDATE movimientos SET id_usuario = 1 WHERE id_usuario = 2;
UPDATE cierres_caja SET id_usuario = 1 WHERE id_usuario = 2;


-- PASO 2: Convertir a "Darwin" (actualmente ID 4) en ID 2
UPDATE usuarios SET id_usuario = 2 WHERE usuario = 'darwe';

-- Actualizamos todas las tablas para que lo que hizo Darwin (4) ahora apunte al (2)
UPDATE ventas SET id_usuario = 2 WHERE id_usuario = 4;
UPDATE gastos SET id_usuario = 2 WHERE id_usuario = 4;
UPDATE movimientos SET id_usuario = 2 WHERE id_usuario = 4;
UPDATE cierres_caja SET id_usuario = 2 WHERE id_usuario = 4;


-- PASO 3: Reiniciar el contador automático
-- Esto hace que el próximo usuario que crees sea el ID 3
ALTER TABLE usuarios AUTO_INCREMENT = 3;

-- ---------------------------------------------------------
-- FIN DEL SCRIPT
-- ---------------------------------------------------------



-- ---------------------------------------------------------
-- SCRIPT DE REPARACIÓN DE IDs (MODO FUERZA BRUTA)
-- ---------------------------------------------------------

-- 1. Desactivamos la seguridad para poder mover los IDs sin errores
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------
-- FASE 1: Limpiar el camino (Asegurar que el ID 1 esté libre)
-- ---------------------------------------------------------
-- Si existiera un residuo del admin anterior, lo borramos para que Jose pueda entrar ahí
DELETE FROM usuarios WHERE id_usuario = 1;


-- ---------------------------------------------------------
-- FASE 2: Mover a JOSE (Actualmente 2) al ID 1
-- ---------------------------------------------------------
-- Primero actualizamos al usuario padre
UPDATE usuarios SET id_usuario = 1 WHERE id_usuario = 2;

-- Luego actualizamos todas sus tablas hijas (historiales)
UPDATE ventas SET id_usuario = 1 WHERE id_usuario = 2;
UPDATE gastos SET id_usuario = 1 WHERE id_usuario = 2;
UPDATE movimientos SET id_usuario = 1 WHERE id_usuario = 2;
UPDATE cierres_caja SET id_usuario = 1 WHERE id_usuario = 2;


-- ---------------------------------------------------------
-- FASE 3: Mover a DARWIN (Actualmente 4) al ID 2
-- ---------------------------------------------------------
-- Ahora que Jose ya se movió al 1, el puesto 2 está libre para Darwin
UPDATE usuarios SET id_usuario = 2 WHERE id_usuario = 4;

-- Actualizamos los historiales de Darwin
UPDATE ventas SET id_usuario = 2 WHERE id_usuario = 4;
UPDATE gastos SET id_usuario = 2 WHERE id_usuario = 4;
UPDATE movimientos SET id_usuario = 2 WHERE id_usuario = 4;
UPDATE cierres_caja SET id_usuario = 2 WHERE id_usuario = 4;


-- ---------------------------------------------------------
-- FASE 4: Reiniciar contador y Reactivar seguridad
-- ---------------------------------------------------------
ALTER TABLE usuarios AUTO_INCREMENT = 3;

-- Reactivamos la seguridad (MUY IMPORTANTE)
SET FOREIGN_KEY_CHECKS = 1;

-- Verificamos cómo quedó
SELECT * FROM usuarios;

DESCRIBE tips

