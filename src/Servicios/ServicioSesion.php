<?php
/**
 * Namespace para la capa de Servicios
 */
namespace App\Servicios;

// Incluir las clases necesarias
require_once __DIR__ . '/../Repositorios/RepositorioUsuario.php';
require_once __DIR__ . '/../BaseDatos/ConexionBD.php';
require_once __DIR__ . '/../Seguridad/EncriptadorClave.php';

/**
 * Clase ServicioSesion - Lógica de gestión de sesiones activas
 * 
 * Implementa el principio de Responsabilidad Única (SRP): esta clase se encarga
 * exclusivamente de la lógica de negocio de sesiones (creación, gestión, revocación).
 * 
 * Características implementadas:
 * - Creación y actualización de sesiones en base de datos
 * - Gestión de sesiones activas con metadatos de seguridad
 * - Revocación selectiva de sesiones (actual, todas, específicas)
 * - Auditoría de actividades de sesión
 * - Integración con el servicio de autenticación
 * - Limpieza automática de sesiones inactivas
 * 
 * Seguridad implementada:
 * - Almacenamiento de IP y User-Agent para detección de accesos no autorizados
 * - Registro de actividad en tiempo real
 * - Posibilidad de revocación remota de sesiones
 * - Protección contra session hijacking
 * 
 * @package App\Servicios
 */
class ServicioSesion {
    
    /**
     * Instancia del repositorio de usuarios
     * @var \App\Repositorios\RepositorioUsuario
     */
    private \App\Repositorios\RepositorioUsuario $repositorioUsuario;
    
    /**
     * Instancia del servicio de autenticación
     * @var \App\Servicios\ServicioAutenticacion
     */
    private ?\App\Servicios\ServicioAutenticacion $servicioAutenticacion;
    
    /**
     * Tiempo máximo de inactividad antes de considerar una sesión como caducada (en minutos)
     * @var int
     */
    private const TIEMPO_INACTUD_MAXIMO = 30;
    
    /**
     * Constructor de la clase
     * 
     * @param \App\Repositorios\RepositorioUsuario|null $repositorioUsuario Instancia del repositorio
     * @param \App\Servicios\ServicioAutenticacion|null $servicioAutenticacion Instancia del servicio de autenticación
     */
    public function __construct(
        ?\App\Repositorios\RepositorioUsuario $repositorioUsuario = null,
        ?\App\Servicios\ServicioAutenticacion $servicioAutenticacion = null
    ) {
        $this->repositorioUsuario = $repositorioUsuario ?? new \App\Repositorios\RepositorioUsuario();
        // No crear ServicioAutenticacion aquí para evitar dependencia circular
        $this->servicioAutenticacion = $servicioAutenticacion;
    }
    
    // ============================================================================
    // CREACIÓN Y GESTIÓN DE SESIONES
    // ============================================================================
    
    /**
     * Crear o actualizar sesión del usuario
     * 
     * Este método registra o actualiza la sesión del usuario en la base de datos
     * con metadatos de seguridad (IP, User-Agent, actividad).
     * 
     * @param int $usuarioId ID del usuario
     * @param array $sessionData Datos adicionales de sesión (opcional)
     * @return bool true si se creó/actualizó, false si no
     * @throws \RuntimeException Si no se puede crear la sesión
     */
    public function crearSesion(int $usuarioId, array $sessionData = []): bool {
        try {
            // Verificar si el usuario existe
            $usuario = $this->repositorioUsuario->obtenerPorId($usuarioId);
            if (!$usuario) {
                throw new \RuntimeException("Usuario no encontrado");
            }
            
            // Obtener metadatos de seguridad
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            // Crear o actualizar sesión en la base de datos
            $this->repositorioUsuario->crearSesion(
                session_id(),
                $usuarioId,
                $ipAddress,
                $userAgent,
                $sessionData
            );
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Creación de sesión',
                $usuarioId,
                $ipAddress,
                "Nueva sesión creada para el usuario"
            );
            
            return true;
            
        } catch (\Exception $e) {
            // Registrar error en auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Error en creación de sesión',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Error al crear sesión: {$e->getMessage()}"
            );
            
            throw new \RuntimeException("No se pudo crear la sesión");
        }
    }
    
    /**
     * Actualizar actividad de la sesión actual
     * 
     * Este método se llama en cada página visitada para registrar actividad
     * y prevenir que la sesión sea considerada inactiva.
     * 
     * @return bool true si se actualizó, false si no
     */
    public function actualizarActividad(): bool {
        try {
            if (!$this->estaAutenticado()) {
                return false;
            }
            
            $usuarioId = $_SESSION['usuario_id'];
            
            // Actualizar actividad en la base de datos
            $this->repositorioUsuario->actualizarActividadSesion(session_id());
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    // ============================================================================
    // REVOCACIÓN DE SESIONES
    // ============================================================================
    
    /**
     * Eliminar sesión actual
     * 
     * Este método elimina la sesión actual del usuario de la base de datos
     * pero mantiene la sesión de PHP activa para mostrar un mensaje.
     * 
     * @return bool true si se eliminó, false si no
     */
    public function eliminarSesionActual(): bool {
        try {
            if (!$this->estaAutenticado()) {
                return false;
            }
            
            $usuarioId = $_SESSION['usuario_id'];
            
            // Eliminar sesión de la base de datos
            $this->repositorioUsuario->eliminarSesion(session_id());
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Eliminación de sesión actual',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Usuario eliminó su sesión actual"
            );
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Eliminar todas las sesiones de un usuario excepto la actual
     * 
     * @param int $usuarioId ID del usuario
     * @return bool true si se eliminaron, false si no
     */
    public function eliminarSesionesOtras(int $usuarioId): bool {
        try {
            $sessionIdActual = session_id();
            
            // Obtener todas las sesiones del usuario excepto la actual
            $sesiones = $this->repositorioUsuario->obtenerSesionesActivas($usuarioId);
            $eliminadas = 0;
            
            foreach ($sesiones as $sesion) {
                if ($sesion['id'] !== $sessionIdActual) {
                    $this->repositorioUsuario->eliminarSesion($sesion['id']);
                    $eliminadas++;
                }
            }
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Eliminación de sesiones en otros dispositivos',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Se eliminaron {$eliminadas} sesiones de otros dispositivos"
            );
            
            return $eliminadas > 0;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Eliminar todas las sesiones de un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @return int Número de sesiones eliminadas
     */
    public function eliminarTodasSesiones(int $usuarioId): int {
        try {
            $eliminadas = $this->repositorioUsuario->eliminarTodasSesiones($usuarioId);
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Eliminación de todas las sesiones',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Se eliminaron todas las sesiones del usuario"
            );
            
            return $eliminadas;
            
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    // ============================================================================
    // CONSULTA DE SESIONES
    // ============================================================================
    
    /**
     * Obtener sesiones activas del usuario actual
     * 
     * @return array Array con sesiones activas
     */
    public function obtenerSesionesActivas(): array {
        try {
            if (!$this->estaAutenticado()) {
                return [];
            }
            
            $usuarioId = $_SESSION['usuario_id'];
            return $this->repositorioUsuario->obtenerSesionesActivas($usuarioId);
            
        } catch (\Exception $e) {
            return [];
        }
    }
    
    /**
     * Verificar si la sesión actual es la única activa del usuario
     * 
     * @return bool true si es la única sesión activa, false si hay otras
     */
    public function esSesionUnica(): bool {
        $sesionesActivas = $this->obtenerSesionesActivas();
        return count($sesionesActivas) <= 1;
    }
    
    /**
     * Obtener información de una sesión específica
     * 
     * @param string $sessionId ID de la sesión
     * @return array|null Array con información de la sesión o null si no existe
     */
    public function obtenerInformacionSesion(string $sessionId): ?array {
        try {
            // Obtener todas las sesiones activas
            $sesionesActivas = $this->obtenerSesionesActivas();
            
            // Buscar la sesión específica
            foreach ($sesionesActivas as $sesion) {
                if ($sesion['id'] === $sessionId) {
                    return $sesion;
                }
            }
            
            return null;
            
        } catch (\Exception $e) {
            return null;
        }
    }

    public function revocarSesionActual(): array {
        return $this->eliminarSesionActual()
            ? ['exito' => true, 'mensaje' => 'Sesión revocada correctamente.']
            : ['exito' => false, 'mensaje' => 'No se pudo revocar la sesión actual.'];
    }

    public function revocarTodasSesiones(): array {
        if (!$this->estaAutenticado()) {
            return ['exito' => false, 'mensaje' => 'No hay sesión activa.'];
        }

        $eliminadas = $this->eliminarTodasSesiones((int) $_SESSION['usuario_id']);
        return ['exito' => $eliminadas > 0, 'mensaje' => $eliminadas > 0
            ? 'Todas las sesiones fueron revocadas.'
            : 'No había sesiones activas para revocar.'];
    }

    public function revocarOtrasSesiones(): array {
        if (!$this->estaAutenticado()) {
            return ['exito' => false, 'mensaje' => 'No hay sesión activa.'];
        }

        return $this->eliminarSesionesOtras((int) $_SESSION['usuario_id'])
            ? ['exito' => true, 'mensaje' => 'Las otras sesiones fueron revocadas.']
            : ['exito' => false, 'mensaje' => 'No había otras sesiones activas.'];
    }

    public function revocarSesionEspecifica(string $sessionId): array {
        if (!$this->estaAutenticado()) {
            return ['exito' => false, 'mensaje' => 'No hay sesión activa.'];
        }

        if (!$this->obtenerInformacionSesion($sessionId)) {
            return ['exito' => false, 'mensaje' => 'La sesión no existe o ya expiró.'];
        }

        if ($sessionId === session_id()) {
            return $this->revocarSesionActual();
        }

        return $this->repositorioUsuario->eliminarSesion($sessionId)
            ? ['exito' => true, 'mensaje' => 'Sesión revocada correctamente.']
            : ['exito' => false, 'mensaje' => 'No se pudo revocar la sesión.'];
    }
    
// ============================================================================
// MANTENIMIENTO Y LIMPIEZA
// ============================================================================
    
    /**
     * Limpiar sesiones inactivas
     * 
     * Este método elimina todas las sesiones que no han tenido actividad
     * en el tiempo máximo permitido.
     * 
     * @return int Número de sesiones eliminadas
     */
    public function limpiarSesionesInactivas(): int {
        try {
            // Obtener todas las sesiones
            $pdo = $this->repositorioUsuario->getConnection()->getPdo();
            
            // Consultar sesiones inactivas
            $sql = "DELETE FROM sesiones_usuario 
                    WHERE fecha_actividad < DATE_SUB(NOW(), INTERVAL :minutos MINUTE)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':minutos', self::TIEMPO_INACTUD_MAXIMO);
            $stmt->execute();
            
            $eliminadas = $stmt->rowCount();
            
            // Registrar auditoría
            if ($eliminadas > 0) {
                $this->repositorioUsuario->registrarAuditoria(
                    'Limpieza automática de sesiones inactivas',
                    null,
                    'system',
                    "Se eliminaron {$eliminadas} sesiones inactivas"
                );
            }
            
            return $eliminadas;
            
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    /**
     * Verificar si la sesión actual está activa
     * 
     * @return bool true si la sesión está activa, false si está inactiva
     */
    public function esSesionActiva(): bool {
        try {
            if (!$this->estaAutenticado()) {
                return false;
            }
            
            // Verificar si la sesión tiene actividad reciente
            $pdo = $this->repositorioUsuario->getConnection()->getPdo();
            
            $sql = "SELECT COUNT(*) FROM sesiones_usuario 
                    WHERE id = :id AND fecha_actividad > DATE_SUB(NOW(), INTERVAL :minutos MINUTE)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', session_id());
            $stmt->bindValue(':minutos', self::TIEMPO_INACTUD_MAXIMO);
            $stmt->execute();
            
            return $stmt->fetchColumn() > 0;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Obtener tiempo de inactividad de la sesión actual
     * 
     * @return int Tiempo de inactividad en minutos
     */
    public function obtenerTiempoInactividad(): int {
        try {
            if (!$this->estaAutenticado()) {
                return self::TIEMPO_INACTUD_MAXIMO;
            }
            
            $pdo = $this->repositorioUsuario->getConnection()->getPdo();
            
            $sql = "SELECT TIMESTAMPDIFF(MINUTE, fecha_actividad, NOW()) as inactividad 
                    FROM sesiones_usuario 
                    WHERE id = :id";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', session_id());
            $stmt->execute();
            
            $resultado = $stmt->fetch();
            return $resultado ? (int)$resultado['inactividad'] : self::TIEMPO_INACTUD_MAXIMO;
            
        } catch (\Exception $e) {
            return self::TIEMPO_INACTUD_MAXIMO;
        }
    }
    
    // ============================================================================
    // MÉTODOS AUXILIARES
    // ============================================================================
    
    /**
     * Forzar renovación de sesión (regenerar ID)
     * 
     * Este método regenera el ID de sesión para prevenir session fixation.
     * 
     * @return bool true si se renovó, false si no
     */
    public function renovarSesion(): bool {
        try {
            if (!$this->estaAutenticado()) {
                return false;
            }
            
            $usuarioId = $_SESSION['usuario_id'];
            $sessionIdAntiguo = session_id();
            
            // Regenerar ID de sesión
            session_regenerate_id(true);
            
            // Actualizar sesión en la base de datos con nuevo ID
            $this->repositorioUsuario->crearSesion(
                session_id(),
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            );
            
            // Eliminar sesión antigua
            $this->repositorioUsuario->eliminarSesion($sessionIdAntiguo);
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Renovación de sesión',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Sesión renovada para prevenir session fixation"
            );
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Obtener estadísticas de sesiones
     * 
     * @return array Array con estadísticas
     */
    public function obtenerEstadisticasSesiones(): array {
        try {
            $pdo = $this->repositorioUsuario->getConnection()->getPdo();
            
            // Total de sesiones activas
            $sql = "SELECT COUNT(*) FROM sesiones_usuario 
                    WHERE fecha_actividad > DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
            $stmt = $pdo->query($sql);
            $totalSesiones = $stmt->fetchColumn();
            
            // Total de usuarios con sesiones activas
            $sql = "SELECT COUNT(DISTINCT usuario_id) FROM sesiones_usuario 
                    WHERE fecha_actividad > DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
            $stmt = $pdo->query($sql);
            $totalUsuarios = $stmt->fetchColumn();
            
            // Sesiones inactivas
            $sql = "SELECT COUNT(*) FROM sesiones_usuario 
                    WHERE fecha_actividad <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)";
            $stmt = $pdo->query($sql);
            $sesionesInactivas = $stmt->fetchColumn();
            
            return [
                'total_sesiones' => (int)$totalSesiones,
                'total_usuarios' => (int)$totalUsuarios,
                'sesiones_inactivas' => (int)$sesionesInactivas
            ];
            
        } catch (\Exception $e) {
            return [
                'total_sesiones' => 0,
                'total_usuarios' => 0,
                'sesiones_inactivas' => 0
            ];
        }
    }

    private function estaAutenticado(): bool {
        return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
    }
}

?>