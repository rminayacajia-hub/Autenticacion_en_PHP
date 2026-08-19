<?php
/**
 * Configuración de Conexión a Base de Datos
 * 
 * Este archivo contiene la configuración para la conexión a la base de datos
 * MySQL/MariaDB usando PDO con opciones de seguridad.
 * 
 * Configuración para MAMP:
 * - Host: localhost
 * - Usuario: root
 * - Contraseña: root
 * - Base de datos: Autenticacion_PHP
 * 
 * NOTA: Modificar estos valores según tu configuración local
 */

// Configuración de conexión
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'autenticacion_php');
define('DB_CHARSET', 'utf8mb4');

// Alias para compatibilidad con el código existente
define('DB_USERNAME', DB_USER);
define('DB_PASSWORD', DB_PASS);
define('DB_DSN_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    PDO::ATTR_PERSISTENT         => false,
    PDO::ATTR_TIMEOUT            => 30,
    PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
]);

// Opciones de configuración de PDO
$dbOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    PDO::ATTR_PERSISTENT         => false,
    PDO::ATTR_TIMEOUT            => 30,
    PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
];

// Variable global para la conexión
$pdo = null;

/**
 * Función para obtener la conexión a la base de datos
 * 
 * @return PDO Objeto de conexión PDO
 * @throws Exception Si no se puede conectar a la base de datos
 */
function obtenerConexion() {
    global $pdo;
    
    // Si ya existe la conexión, devolverla
    if ($pdo !== null) {
        return $pdo;
    }
    
    try {
        // Crear cadena de conexión DSN
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        // Crear objeto PDO con opciones de seguridad
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $dbOptions);
        
        // Devolver la conexión
        return $pdo;
        
    } catch (PDOException $e) {
        // Registrar error (en producción, no mostrar detalles sensibles)
        error_log("Error de conexión a la base de datos: " . $e->getMessage());
        
        // Lanzar excepción genérica para no exponer detalles sensibles
        throw new Exception("No se pudo conectar a la base de datos. Por favor, contacte al administrador.");
    }
}

/**
 * Función para probar la conexión
 * 
 * @return array Array con estado y mensaje
 */
function probarConexion() {
    try {
        $pdo = obtenerConexion();
        $stmt = $pdo->query("SELECT 1");
        return [
            'exito' => true,
            'mensaje' => 'Conexión a la base de datos exitosa'
        ];
    } catch (Exception $e) {
        return [
            'exito' => false,
            'mensaje' => $e->getMessage()
        ];
    }
}

/**
 * Función para obtener el DSN de la conexión
 * 
 * @return string Cadena DSN para PDO
 */
function getDsn() {
    return "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
}

/**
 * Función para cerrar la conexión
 */
function cerrarConexion() {
    global $pdo;
    $pdo = null;
}

// Probar la conexión al incluir este archivo
// Descomentar en desarrollo para verificar la conexión
/*
$resultado = probarConexion();
if (!$resultado['exito']) {
    die("Error de conexión: " . $resultado['mensaje']);
}
*/
?>