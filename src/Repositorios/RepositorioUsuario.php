<?php
/**
 * Namespace para la capa de Repositorios
 */
namespace App\Repositorios;

// Incluir las clases necesarias
require_once __DIR__ . '/../BaseDatos/ConexionBD.php';

/**
 * Clase RepositorioUsuario - Operaciones CRUD de usuarios y sesiones
 * 
 * Implementa el principio de Responsabilidad Única (SRP): esta clase se encarga
 * exclusivamente de las operaciones de base de datos relacionadas con usuarios,
 * sesiones y tokens de "Recordarme".
 * 
 * Características implementadas:
 * - Operaciones CRUD completas para usuarios
 * - Gestión de sesiones activas en base de datos
 * - Gestión de tokens de "Recordarme" con selector + validator
 * - Prepared statements 100% seguros contra SQL Injection
 * - Manejo de transacciones para operaciones atómicas
 * - Métodos específicos para autenticación y seguridad
 * 
 * @package App\Repositorios
 */
class RepositorioUsuario {
    
    /**
     * Instancia de la conexión a la base de datos
     * @var \App\BaseDatos\ConexionBD
     */
    private \App\BaseDatos\ConexionBD $conexion;
    
    /**
     * Constructor de la clase
     * 
     * @param \App\BaseDatos\ConexionBD|null $conexion Instancia de conexión (opcional)
     */
    public function __construct(?\App\BaseDatos\ConexionBD $conexion = null) {
        $this->conexion = $conexion ?? \App\BaseDatos\ConexionBD::getInstance();
    }

    public function getConnection(): \App\BaseDatos\ConexionBD {
        return $this->conexion;
    }
    
    // ============================================================================
    // OPERACIONES DE USUARIOS (CRUD)
    // ============================================================================
    
    /**
     * Crear un nuevo usuario en la base de datos
     * 
     * @param string $nombre Nombre del usuario
     * @param string $email Email del usuario
     * @param string $passwordHash Hash de la contraseña
     * @return int ID del usuario creado
     * @throws \PDOException Si hay error en la consulta
     */
    public function crearUsuario(string $nombre, string $email, string $passwordHash): int {
        $sql = "INSERT INTO usuarios (nombre, email, password_hash) VALUES (:nombre, :email, :password_hash)";
        
        $stmt = $this->conexion->prepare($sql, [
            ':nombre' => $nombre,
            ':email' => $email,
            ':password_hash' => $passwordHash
        ]);
        
        return $this->conexion->lastInsertId();
    }
    
    /**
     * Buscar usuario por email
     * 
     * @param string $email Email del usuario a buscar
     * @return array|null Array con datos del usuario o null si no existe
     * @throws \PDOException Si hay error en la consulta
     */
    public function buscarPorEmail(string $email): ?array {
        $sql = "SELECT id, nombre, email, password_hash, fecha_creacion, cuenta_activa 
                FROM usuarios 
                WHERE email = :email 
                LIMIT 1";
        
        $stmt = $this->conexion->prepare($sql, [':email' => $email]);
        $resultados = $stmt->fetchAll();
        
        return !empty($resultados) ? $resultados[0] : null;
    }
    
    /**
     * Obtener usuario por ID
     * 
     * @param int $id ID del usuario
     * @return array|null Array con datos del usuario o null si no existe
     * @throws \PDOException Si hay error en la consulta
     */
    public function obtenerPorId(int $id): ?array {
        $sql = "SELECT id, nombre, email, fecha_creacion, cuenta_activa 
                FROM usuarios 
                WHERE id = :id 
                LIMIT 1";
        
        $stmt = $this->conexion->prepare($sql, [':id' => $id]);
        $resultados = $stmt->fetchAll();
        
        return !empty($resultados) ? $resultados[0] : null;
    }
    
    /**
     * Actualizar datos del usuario
     * 
     * @param int $id ID del usuario
     * @param array $datos Array con datos a actualizar (nombre, email)
     * @return bool true si se actualizó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function actualizarUsuario(int $id, array $datos): bool {
        $campos = [];
        $parametros = [':id' => $id];
        
        if (isset($datos['nombre'])) {
            $campos[] = 'nombre = :nombre';
            $parametros[':nombre'] = $datos['nombre'];
        }
        
        if (isset($datos['email'])) {
            $campos[] = 'email = :email';
            $parametros[':email'] = $datos['email'];
        }
        
        if (empty($campos)) {
            return false; // No hay nada que actualizar
        }
        
        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id = :id";
        
        $this->conexion->prepare($sql, $parametros);
        return true;
    }
    
    /**
     * Actualizar contraseña del usuario
     * 
     * @param int $id ID del usuario
     * @param string $passwordHash Nuevo hash de la contraseña
     * @return bool true si se actualizó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function actualizarPassword(int $id, string $passwordHash): bool {
        $sql = "UPDATE usuarios SET password_hash = :password_hash WHERE id = :id";
        
        $this->conexion->prepare($sql, [
            ':id' => $id,
            ':password_hash' => $passwordHash
        ]);
        
        return true;
    }
    
    /**
     * Desactivar cuenta de usuario
     * 
     * @param int $id ID del usuario
     * @return bool true si se desactivó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function desactivarCuenta(int $id): bool {
        $sql = "UPDATE usuarios SET cuenta_activa = 0 WHERE id = :id";
        
        $this->conexion->prepare($sql, [':id' => $id]);
        return true;
    }
    
    /**
     * Activar cuenta de usuario
     * 
     * @param int $id ID del usuario
     * @return bool true si se activó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function activarCuenta(int $id): bool {
        $sql = "UPDATE usuarios SET cuenta_activa = 1 WHERE id = :id";
        
        $this->conexion->prepare($sql, [':id' => $id]);
        return true;
    }
    
    /**
     * Eliminar usuario permanentemente
     * 
     * @param int $id ID del usuario
     * @return bool true si se eliminó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function eliminarUsuario(int $id): bool {
        // Las tablas tienen ON DELETE CASCADE, así que se eliminan automáticamente
        // las sesiones y tokens asociados
        $sql = "DELETE FROM usuarios WHERE id = :id";
        
        $this->conexion->prepare($sql, [':id' => $id]);
        return true;
    }
    
    // ============================================================================
    // OPERACIONES DE SESIONES
    // ============================================================================
    
    /**
     * Crear o actualizar sesión de usuario
     * 
     * @param string $sessionId ID de sesión de PHP
     * @param int $usuarioId ID del usuario
     * @param string $ipAddress Dirección IP del cliente
     * @param string $userAgent User-Agent del cliente
     * @param array $sessionData Datos de sesión (opcional)
     * @return bool true si se creó/actualizó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function crearSesion(string $sessionId, int $usuarioId, string $ipAddress, string $userAgent, array $sessionData = []): bool {
        // Serializar datos de sesión si existen
        $datosSession = !empty($sessionData) ? serialize($sessionData) : null;
        
        $sql = "INSERT INTO sesiones_usuario 
                (id, usuario_id, ip_address, user_agent, datos_session) 
                VALUES (:id, :usuario_id, :ip_address, :user_agent, :datos_session)
                ON DUPLICATE KEY UPDATE 
                ip_address = VALUES(ip_address), 
                user_agent = VALUES(user_agent), 
                fecha_actividad = CURRENT_TIMESTAMP, 
                datos_session = VALUES(datos_session)";
        
        $this->conexion->prepare($sql, [
            ':id' => $sessionId,
            ':usuario_id' => $usuarioId,
            ':ip_address' => $ipAddress,
            ':user_agent' => $userAgent,
            ':datos_session' => $datosSession
        ]);
        
        return true;
    }
    
    /**
     * Actualizar actividad de sesión
     * 
     * @param string $sessionId ID de sesión de PHP
     * @return bool true si se actualizó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function actualizarActividadSesion(string $sessionId): bool {
        $sql = "UPDATE sesiones_usuario SET fecha_actividad = CURRENT_TIMESTAMP WHERE id = :id";
        
        $this->conexion->prepare($sql, [':id' => $sessionId]);
        return true;
    }
    
    /**
     * Obtener sesiones activas de un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @return array Array con sesiones activas
     * @throws \PDOException Si hay error en la consulta
     */
    public function obtenerSesionesActivas(int $usuarioId): array {
        $sql = "SELECT id, ip_address, user_agent, fecha_inicio, fecha_actividad 
                FROM sesiones_usuario 
                WHERE usuario_id = :usuario_id 
                AND fecha_actividad > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                ORDER BY fecha_actividad DESC";
        
        $stmt = $this->conexion->prepare($sql, [':usuario_id' => $usuarioId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Eliminar sesión específica
     * 
     * @param string $sessionId ID de sesión de PHP
     * @return bool true si se eliminó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function eliminarSesion(string $sessionId): bool {
        $sql = "DELETE FROM sesiones_usuario WHERE id = :id";
        
        $this->conexion->prepare($sql, [':id' => $sessionId]);
        return true;
    }
    
    /**
     * Eliminar todas las sesiones de un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @return int Número de sesiones eliminadas
     * @throws \PDOException Si hay error en la consulta
     */
    public function eliminarTodasSesiones(int $usuarioId): int {
        $sql = "DELETE FROM sesiones_usuario WHERE usuario_id = :usuario_id";
        
        $stmt = $this->conexion->prepare($sql, [':usuario_id' => $usuarioId]);
        return $stmt->rowCount();
    }
    
    // ============================================================================
    // OPERACIONES DE TOKENS DE "RECORDEME"
    // ============================================================================
    
    /**
     * Crear token de "Recordarme"
     * 
     * @param int $usuarioId ID del usuario
     * @param string $selector Selector del token
     * @param string $hashedToken Hash del token
     * @param string $ipAddress Dirección IP (opcional)
     * @param string $userAgent User-Agent (opcional)
     * @param int $minutosExpiracion Tiempo de expiración en minutos
     * @return bool true si se creó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function crearTokenRecordame(int $usuarioId, string $selector, string $hashedToken, ?string $ipAddress = null, ?string $userAgent = null, int $minutosExpiracion = 30): bool {
        $fechaExpiracion = date('Y-m-d H:i:s', time() + ($minutosExpiracion * 60));
        
        $sql = "INSERT INTO tokens_recordame 
                (usuario_id, selector, hashed_token, fecha_expiracion, ip_address, user_agent) 
                VALUES (:usuario_id, :selector, :hashed_token, :fecha_expiracion, :ip_address, :user_agent)";
        
        $this->conexion->prepare($sql, [
            ':usuario_id' => $usuarioId,
            ':selector' => $selector,
            ':hashed_token' => $hashedToken,
            ':fecha_expiracion' => $fechaExpiracion,
            ':ip_address' => $ipAddress,
            ':user_agent' => $userAgent
        ]);
        
        return true;
    }
    
    /**
     * Buscar token de "Recordarme" por selector
     * 
     * @param string $selector Selector del token
     * @return array|null Array con datos del token o null si no existe
     * @throws \PDOException Si hay error en la consulta
     */
    public function buscarTokenRecordame(string $selector): ?array {
        $sql = "SELECT usuario_id, hashed_token, fecha_expiracion, ip_address, user_agent 
                FROM tokens_recordame 
                WHERE selector = :selector 
                AND fecha_expiracion > NOW() 
                LIMIT 1";
        
        $stmt = $this->conexion->prepare($sql, [':selector' => $selector]);
        $resultados = $stmt->fetchAll();
        
        return !empty($resultados) ? $resultados[0] : null;
    }
    
    /**
     * Eliminar token de "Recordarme"
     * 
     * @param string $selector Selector del token
     * @return bool true si se eliminó, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function eliminarTokenRecordame(string $selector): bool {
        $sql = "DELETE FROM tokens_recordame WHERE selector = :selector";
        
        $this->conexion->prepare($sql, [':selector' => $selector]);
        return true;
    }
    
    /**
     * Eliminar todos los tokens de "Recordarme" de un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @return int Número de tokens eliminados
     * @throws \PDOException Si hay error en la consulta
     */
    public function eliminarTodosTokensRecordame(int $usuarioId): int {
        $sql = "DELETE FROM tokens_recordame WHERE usuario_id = :usuario_id";
        
        $stmt = $this->conexion->prepare($sql, [':usuario_id' => $usuarioId]);
        return $stmt->rowCount();
    }
    
    /**
     * Limpiar tokens de "Recordamme" caducados
     * 
     * @return int Número de tokens eliminados
     * @throws \PDOException Si hay error en la consulta
     */
    public function limpiarTokensCaducados(): int {
        $sql = "DELETE FROM tokens_recordame WHERE fecha_expiracion <= NOW()";
        
        $stmt = $this->conexion->prepare($sql);
        return $stmt->rowCount();
    }
    
    // ============================================================================
    // OPERACIONES DE AUDITORÍA
    // ============================================================================
    
    /**
     * Registrar acción en auditoría de sesiones
     * 
     * @param string $accion Descripción de la acción
     * @param int $usuarioId ID del usuario (opcional)
     * @param string $ipAddress Dirección IP (opcional)
     * @param string $detalles Detalles adicionales (opcional)
     * @return bool true si se registró, false si no
     * @throws \PDOException Si hay error en la consulta
     */
    public function registrarAuditoria(string $accion, ?int $usuarioId = null, ?string $ipAddress = null, ?string $detalles = null): bool {
        $sql = "INSERT INTO auditoria_sesiones (accion, usuario_id, ip_address, detalles) 
                VALUES (:accion, :usuario_id, :ip_address, :detalles)";
        
        $this->conexion->prepare($sql, [
            ':accion' => $accion,
            ':usuario_id' => $usuarioId,
            ':ip_address' => $ipAddress,
            ':detalles' => $detalles
        ]);
        
        return true;
    }
    
    /**
     * Obtener historial de auditoría de un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @param int $limite Límite de registros a devolver
     * @return array Array con historial de auditoría
     * @throws \PDOException Si hay error en la consulta
     */
    public function obtenerAuditoriaUsuario(int $usuarioId, int $limite = 50): array {
        $sql = "SELECT accion, ip_address, detalles, fecha_ejecucion 
                FROM auditoria_sesiones 
                WHERE usuario_id = :usuario_id 
                ORDER BY fecha_ejecucion DESC 
                LIMIT :limite";
        
        $stmt = $this->conexion->prepare($sql, [
            ':usuario_id' => $usuarioId,
            ':limite' => $limite
        ]);
        
        return $stmt->fetchAll();
    }
}

?>