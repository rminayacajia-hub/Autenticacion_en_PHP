<?php
/**
 * Namespace para la capa de Base de Datos
 */
namespace App\BaseDatos;

/**
 * Clase ConexionBD - Singleton para conexión PDO segura
 * 
 * Implementa el patrón Singleton para garantizar una única instancia de conexión
 * a la base de datos, evitando múltiples conexiones y mejorando el rendimiento.
 * 
 * Características implementadas:
 * - Conexión segura con PDO usando parámetros de configuración
 * - Manejo de errores con excepciones
 * - Transacciones seguras
 * - Conexión persistentes opcionales
 * - UTF8MB4 para soporte completo de caracteres
 * - Prepared statements reales (no emulados) para prevenir SQL Injection
 * 
 * @package App\BaseDatos
 */
class ConexionBD {
    
    /**
     * Instancia única de la clase (patrón Singleton)
     * @var ConexionBD|null
     */
    private static ?self $instance = null;
    
    /**
     * Objeto PDO para la conexión a la base de datos
     * @var \PDO|null
     */
    private ?\PDO $pdo = null;
    
    /**
     * Constructor privado para implementar Singleton
     * 
     * @throws \PDOException Si no se puede establecer la conexión
     */
    private function __construct() {
        // Incluir la configuración de conexión
        require_once __DIR__ . '/../../configuracion/conexion.php';
        
        try {
            // Crear la conexión PDO con todas las opciones de seguridad
            $this->pdo = new \PDO(
                \getDsn(),
                DB_USERNAME,
                DB_PASSWORD,
                DB_DSN_OPTIONS
            );
            
            // Configurar opciones adicionales de seguridad
            $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(\PDO::ATTR_ORACLE_NULLS, \PDO::NULL_EMPTY_STRING);
            
        } catch (\PDOException $e) {
            // En producción, no mostrar detalles del error por seguridad
            // En desarrollo, se puede registrar en un log de errores
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            
            // Lanzar una excepción genérica para no exponer detalles sensibles
            throw new \PDOException("Error al conectar con la base de datos. Por favor, contacte al administrador.");
        }
    }
    
    /**
     * Método para obtener la instancia única de la conexión (Singleton)
     * 
     * @return self Instancia única de ConexionBD
     * @throws \PDOException Si no se puede establecer la conexión
     */
    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }
    
    /**
     * Método para obtener el objeto PDO
     * 
     * @return \PDO Objeto PDO para ejecutar consultas
     */
    public function getPdo(): \PDO {
        return $this->pdo;
    }
    
    /**
     * Método para ejecutar una consulta preparada de forma segura
     * 
     * @param string $sql Consulta SQL con placeholders (:parametro)
     * @param array $params Parámetros para la consulta (opcional)
     * @return \PDOStatement Objeto statement con el resultado
     * @throws \PDOException Si hay error en la consulta
     */
    public function prepare(string $sql, array $params = []): \PDOStatement {
        try {
            $stmt = $this->pdo->prepare($sql);
            
            if (!empty($params)) {
                foreach ($params as $key => $value) {
                    // Determinar el tipo de dato para binding seguro
                    $type = \PDO::PARAM_STR;
                    if (is_int($value)) {
                        $type = \PDO::PARAM_INT;
                    } elseif (is_bool($value)) {
                        $type = \PDO::PARAM_BOOL;
                    } elseif (is_null($value)) {
                        $type = \PDO::PARAM_NULL;
                    }
                    
                    $stmt->bindValue($key, $value, $type);
                }
            }
            
            $stmt->execute();
            return $stmt;
            
        } catch (\PDOException $e) {
            error_log("Error en consulta SQL: " . $e->getMessage() . " SQL: " . $sql);
            throw new \PDOException("Error al ejecutar la consulta. Por favor, intente nuevamente.");
        }
    }
    
    /**
     * Método para ejecutar una consulta simple (SELECT sin parámetros)
     * 
     * @param string $sql Consulta SQL simple
     * @return array Array con los resultados de la consulta
     * @throws \PDOException Si hay error en la consulta
     */
    public function query(string $sql): array {
        try {
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log("Error en consulta SQL: " . $e->getMessage() . " SQL: " . $sql);
            throw new \PDOException("Error al ejecutar la consulta. Por favor, intente nuevamente.");
        }
    }
    
    /**
     * Método para iniciar una transacción
     * 
     * @return void
     * @throws \PDOException Si no se puede iniciar la transacción
     */
    public function beginTransaction(): void {
        try {
            $this->pdo->beginTransaction();
        } catch (\PDOException $e) {
            error_log("Error al iniciar transacción: " . $e->getMessage());
            throw new \PDOException("Error al iniciar la transacción. Por favor, intente nuevamente.");
        }
    }
    
    /**
     * Método para confirmar una transacción (commit)
     * 
     * @return void
     * @throws \PDOException Si no se puede confirmar la transacción
     */
    public function commit(): void {
        try {
            $this->pdo->commit();
        } catch (\PDOException $e) {
            error_log("Error al confirmar transacción: " . $e->getMessage());
            throw new \PDOException("Error al confirmar la transacción. Por favor, intente nuevamente.");
        }
    }
    
    /**
     * Método para revertir una transacción (rollback)
     * 
     * @return void
     * @throws \PDOException Si no se puede revertir la transacción
     */
    public function rollback(): void {
        try {
            $this->pdo->rollBack();
        } catch (\PDOException $e) {
            error_log("Error al revertir transacción: " . $e->getMessage());
            throw new \PDOException("Error al revertir la transacción. Por favor, intente nuevamente.");
        }
    }
    
    /**
     * Método para obtener el último ID insertado
     * 
     * @return int|string Último ID insertado
     */
    public function lastInsertId(): int|string {
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Método para verificar si la conexión está activa
     * 
     * @return bool true si la conexión está activa, false si está cerrada
     */
    public function isConnected(): bool {
        try {
            return $this->pdo !== null && $this->pdo->query('SELECT 1');
        } catch (\PDOException $e) {
            return false;
        }
    }
    
    /**
     * Método para cerrar la conexión
     * 
     * @return void
     */
    public function close(): void {
        $this->pdo = null;
        self::$instance = null;
    }
    
    /**
     * Método mágico __clone para prevenir clonación del Singleton
     * 
     * @return void
     */
    private function __clone() {}
    
    /**
     * Método mágico __wakeup para prevenir deserialización del Singleton
     * 
     * @return void
     */
    public function __wakeup() {
        throw new \PDOException("No se puede deserializar una instancia de ConexionBD");
    }
    
    /**
     * Destructor para cerrar la conexión cuando el objeto es destruido
     */
    public function __destruct() {
        $this->close();
    }
}

?>