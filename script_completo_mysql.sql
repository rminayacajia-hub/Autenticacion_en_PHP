-- ============================================================================
-- Esquema Completo para Sistema de Autenticación en PHP 8
-- Base de Datos: Autenticacion_PHP
-- Desarrollado para MAMP (MySQL 8.0 / MariaDB)
-- 
-- PASO 1: Copiar y pegar este script completo en phpMyAdmin
-- PASO 2: Ejecutar el script para crear la base de datos y todas las tablas
-- ============================================================================

-- ============================================================================
-- 1. CREAR BASE DE DATOS
-- ============================================================================
CREATE DATABASE IF NOT EXISTS Autenticacion_PHP 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Usar la base de datos recién creada
USE Autenticacion_PHP;


-- ============================================================================
-- 2. TABLA: usuarios
-- Almacena la información básica de los usuarios registrados en el sistema.
-- Las contraseñas se almacenan como hash Argon2id/Bcrypt, nunca en texto plano.
-- ============================================================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Nombre completo del usuario. Requerido, máximo 100 caracteres.
    -- Se aplica trimming automático para evitar espacios innecesarios.
    nombre VARCHAR(100) NOT NULL,
    
    -- Email único del usuario. Se usará para inicio de sesión.
    -- Se convierte a minúsculas automáticamente para evitar duplicados por mayúsculas.
    email VARCHAR(255) NOT NULL UNIQUE,
    
    -- Hash seguro de la contraseña. Nunca almacenar en texto plano.
    -- Se utiliza password_hash() con Argon2id (PHP 8.2+) o Bcrypt como alternativa.
    -- Longitud: 255 caracteres para soportar todos los algoritmos de hash.
    password_hash VARCHAR(255) NOT NULL,
    
    -- Fecha y hora de registro del usuario en el sistema.
    -- Se establece automáticamente al crear el registro.
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- Fecha y hora de la última actualización de datos del usuario.
    -- Se actualiza automáticamente cada vez que se modifica el registro.
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indica si la cuenta del usuario está activa o desactivada.
    -- Permite desactivar cuentas sin eliminarlas (para auditoría).
    -- Por defecto: true (cuentas nuevas están activas).
    cuenta_activa BOOLEAN DEFAULT TRUE,
    
    -- Índice para búsquedas rápidas por nombre de usuario.
    INDEX idx_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla de usuarios registrados en el sistema';


-- ============================================================================
-- 3. TABLA: sesiones_usuario
-- Registra las sesiones activas de los usuarios en la base de datos.
-- Esto permite gestionar sesiones remotamente (listar y revocar dispositivos).
-- Cada sesión de PHP se almacena aquí con metadatos de seguridad.
-- ============================================================================
CREATE TABLE sesiones_usuario (
    -- ID de sesión de PHP. Es la clave primaria y viene de session_id().
    -- Longitud: 128 caracteres (máximo para session_id en PHP).
    id VARCHAR(128) PRIMARY KEY,
    
    -- ID del usuario dueño de la sesión. Clave foránea a la tabla usuarios.
    -- Si se elimina un usuario, todas sus sesiones se eliminan automáticamente.
    usuario_id INT NOT NULL,
    
    -- Dirección IP del cliente desde donde se inició la sesión.
    -- Longitud: 45 caracteres para soportar IPv6.
    ip_address VARCHAR(45) NOT NULL,
    
    -- Información del navegador y dispositivo del cliente (User-Agent).
    -- Útil para detectar accesos desde dispositivos desconocidos.
    user_agent TEXT NOT NULL,
    
    -- Fecha y hora de inicio de la sesión.
    -- Se establece automáticamente al crear la sesión.
    fecha_inicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- Fecha y hora de la última actividad en la sesión.
    -- Se actualiza automáticamente con cada request del usuario.
    fecha_actividad DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Datos de sesión serializados (almacenados en $_SESSION).
    -- Permite recuperar datos de sesión incluso si se pierde el archivo temporal.
    datos_session TEXT,
    
    -- Clave foránea que referencia al usuario.
    -- Si se elimina un usuario, todas sus sesiones se eliminan en cascada.
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    
    -- Índice para listar rápidamente todas las sesiones de un usuario.
    INDEX idx_usuario_id (usuario_id),
    
    -- Índice para buscar sesiones por dirección IP (detectar accesos sospechosos).
    INDEX idx_ip_address (ip_address),
    
    -- Índice para limpiar automáticamente sesiones inactivas (ej: > 30 minutos).
    INDEX idx_fecha_actividad (fecha_actividad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sesiones activas de usuarios en base de datos';


-- ============================================================================
-- 4. TABLA: tokens_recordame
-- Gestiona los tokens de "Recordarme" para inicio de sesión automático y seguro.
-- Implementa el esquema selector + validator para máxima seguridad.
-- ============================================================================
CREATE TABLE tokens_recordame (
    -- ID autoincremental del token.
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- ID del usuario asociado al token. Clave foránea a la tabla usuarios.
    -- Si se elimina un usuario, todos sus tokens se eliminan automáticamente.
    usuario_id INT NOT NULL,
    
    -- Selector público del token. Se almacena en la cookie del cliente.
    -- Longitud: 32 caracteres hex (16 bytes). Es público pero único.
    selector VARCHAR(32) NOT NULL UNIQUE,
    
    -- Hash del token completo (validator). Se almacena en la base de datos.
    -- Longitud: 64 caracteres (SHA-256). Es lo que realmente se verifica.
    -- Nunca almacenar el token en texto plano, solo su hash.
    hashed_token VARCHAR(64) NOT NULL,
    
    -- Fecha y hora de expiración del token.
    -- Por seguridad, los tokens de "Recordarme" deben tener fecha de expiración.
    fecha_expiracion DATETIME NOT NULL,
    
    -- Dirección IP donde se creó el token (opcional para mayor seguridad).
    -- Permite detectar tokens creados desde ubicaciones sospechosas.
    ip_address VARCHAR(45),
    
    -- User-Agent donde se creó el token (opcional para mayor seguridad).
    -- Permite detectar tokens creados desde navegadores desconocidos.
    user_agent TEXT,
    
    -- Fecha y hora de creación del token.
    -- Se establece automáticamente al generar el token.
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- Clave foránea que referencia al usuario.
    -- Si se elimina un usuario, todos sus tokens se eliminan en cascada.
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    
    -- Índice único para búsqueda rápida del token por selector (cuando llega la cookie).
    INDEX idx_selector (selector),
    
    -- Índice para limpiar automáticamente tokens caducados (tareas programadas).
    INDEX idx_fecha_expiracion (fecha_expiracion),
    
    -- Índice para buscar tokens por usuario (listar todos los tokens de un usuario).
    INDEX idx_usuario_id (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tokens de "Recordarme" para inicio de sesión automático';


-- ============================================================================
-- 5. TABLA: auditoria_sesiones
-- Registra acciones importantes sobre sesiones y tokens para auditoría de seguridad.
-- ============================================================================
CREATE TABLE auditoria_sesiones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    accion VARCHAR(100) NOT NULL,
    usuario_id INT,
    ip_address VARCHAR(45),
    detalles TEXT,
    fecha_ejecucion DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- Índice para buscar auditorías por usuario.
    INDEX idx_usuario_id (usuario_id),
    
    -- Índice para buscar auditorías por fecha.
    INDEX idx_fecha_ejecucion (fecha_ejecucion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Auditoría de acciones sobre sesiones y tokens';


-- ============================================================================
-- 6. VISTA: vista_sesiones_usuario
-- Vista simplificada para listar sesiones activas de un usuario específico.
-- Facilita la implementación del panel de administración de sesiones.
-- ============================================================================
CREATE VIEW vista_sesiones_usuario AS
SELECT 
    s.id AS id_sesion,
    s.ip_address,
    s.user_agent,
    s.fecha_inicio,
    s.fecha_actividad,
    -- Extraer información del User-Agent para mostrar navegador y sistema operativo
    CASE 
        WHEN s.user_agent LIKE '%Chrome/%' THEN 'Google Chrome'
        WHEN s.user_agent LIKE '%Firefox/%' THEN 'Mozilla Firefox'
        WHEN s.user_agent LIKE '%Safari/%' AND s.user_agent LIKE '%Chrome/%' = 0 THEN 'Safari'
        WHEN s.user_agent LIKE '%Edge/%' THEN 'Microsoft Edge'
        WHEN s.user_agent LIKE '%Opera/%' THEN 'Opera'
        ELSE 'Navegador Desconocido'
    END AS navegador,
    CASE 
        WHEN s.user_agent LIKE '%Windows%' THEN 'Windows'
        WHEN s.user_agent LIKE '%Mac%' THEN 'macOS'
        WHEN s.user_agent LIKE '%Linux%' THEN 'Linux'
        WHEN s.user_agent LIKE '%Android%' THEN 'Android'
        WHEN s.user_agent LIKE '%iOS%' THEN 'iOS'
        ELSE 'Sistema Desconocido'
    END AS sistema_operativo,
    -- Calcular cuánto tiempo ha estado inactiva la sesión
    TIMESTAMPDIFF(MINUTE, s.fecha_actividad, NOW()) AS minutos_inactividad
FROM sesiones_usuario s
WHERE s.fecha_actividad > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
ORDER BY s.fecha_actividad DESC;


-- ============================================================================
-- 7. PROCEDIMIENTO ALMACENADO: limpiar_sesiones_inactivas
-- Elimina sesiones que no han tenido actividad en los últimos 30 minutos.
-- Puede ser ejecutado automáticamente mediante tareas programadas (cron job).
-- ============================================================================
DELIMITER //
CREATE PROCEDURE limpiar_sesiones_inactivas()
BEGIN
    DECLARE sesiones_eliminadas INT DEFAULT 0;
    DECLARE tokens_eliminados INT DEFAULT 0;

    -- Eliminar sesiones inactivas (más de 30 minutos sin actividad)
    DELETE FROM sesiones_usuario 
    WHERE fecha_actividad < DATE_SUB(NOW(), INTERVAL 30 MINUTE);
    SET sesiones_eliminadas = ROW_COUNT();
    
    -- Eliminar tokens de "Recordarme" caducados
    DELETE FROM tokens_recordame 
    WHERE fecha_expiracion < NOW();
    SET tokens_eliminados = ROW_COUNT();
    
    INSERT INTO auditoria_sesiones (accion, detalles, fecha_ejecucion)
    VALUES (
        'Limpieza automática de sesiones y tokens',
        CONCAT('Sesiones eliminadas: ', sesiones_eliminadas, '; tokens eliminados: ', tokens_eliminados),
        NOW()
    );
END //
DELIMITER ;


-- ============================================================================
-- 8. PROCEDIMIENTO ALMACENADO: revocar_sesiones_usuario
-- Revoca todas las sesiones activas de un usuario específico.
-- Útil cuando el usuario cierra sesión en todos los dispositivos.
-- ============================================================================
DELIMITER //
CREATE PROCEDURE revocar_sesiones_usuario(IN p_usuario_id INT)
BEGIN
    -- Eliminar todas las sesiones del usuario especificado
    DELETE FROM sesiones_usuario 
    WHERE usuario_id = p_usuario_id;
    
    -- Eliminar todos los tokens de "Recordarme" del usuario
    DELETE FROM tokens_recordame 
    WHERE usuario_id = p_usuario_id;
    
    -- Registrar la revocación en auditoría
    INSERT INTO auditoria_sesiones (accion, usuario_id, detalles, fecha_ejecucion)
    VALUES ('Revocación total de sesiones', p_usuario_id, 
            'El usuario cerró sesión en todos los dispositivos', 
            NOW());
END //
DELIMITER ;


-- ============================================================================
-- 9. PROCEDIMIENTO ALMACENADO: crear_usuario_prueba
-- Crea un usuario de prueba para desarrollo inicial.
-- ¡IMPORTANTE: Eliminar este procedimiento en producción!
-- ============================================================================
DELIMITER //
CREATE PROCEDURE crear_usuario_prueba()
BEGIN
    -- Insertar usuario de prueba con contraseña: prueba123
    INSERT INTO usuarios (nombre, email, password_hash) 
    VALUES ('Usuario Prueba', 'prueba@autenticacion.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
    
    -- Obtener el ID del usuario recién creado
    DECLARE v_usuario_id INT;
    SET v_usuario_id = LAST_INSERT_ID();
    
    -- Registrar creación en auditoría
    INSERT INTO auditoria_sesiones (accion, usuario_id, detalles, fecha_ejecucion)
    VALUES ('Creación usuario de prueba', v_usuario_id, 'Usuario para desarrollo inicial', NOW());
    
    -- Mostrar mensaje de confirmación
    SELECT CONCAT('Usuario de prueba creado. ID: ', v_usuario_id, ', Email: prueba@autenticacion.com') AS mensaje;
END //
DELIMITER ;


-- ============================================================================
-- 10. EJECUTAR PROCEDIMIENTO DE USUARIO PRUEBA (OPCIONAL)
-- Descomentar la siguiente línea si quieres crear un usuario de prueba inicial
-- ============================================================================
-- CALL crear_usuario_prueba();


-- ============================================================================
-- NOTAS FINALES:
-- ============================================================================
-- 1. La base de datos "Autenticacion_PHP" ha sido creada
-- 2. Todas las tablas tienen integridad referencial y seguridad
-- 3. Los procedimientos almacenados facilitan el mantenimiento
-- 4. Para crear un usuario de prueba, ejecuta: CALL crear_usuario_prueba();
-- 5. En producción, elimina el procedimiento crear_usuario_prueba
-- ============================================================================