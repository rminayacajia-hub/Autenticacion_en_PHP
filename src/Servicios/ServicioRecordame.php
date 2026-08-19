<?php
/**
 * Namespace para la capa de Servicios
 */
namespace App\Servicios;

// Incluir las clases necesarias
require_once __DIR__ . '/../Repositorios/RepositorioUsuario.php';
require_once __DIR__ . '/../Seguridad/EncriptadorClave.php';
require_once __DIR__ . '/../Seguridad/ProteccionCSRF.php';

/**
 * Clase ServicioRecordame - Lógica de "Recordarme" para inicio de sesión automático
 * 
 * Implementa el principio de Responsabilidad Única (SRP): esta clase se encarga
 * exclusivamente de la lógica de negocio de "Recordarme" (inicio de sesión automático).
 * 
 * Características implementadas:
 * - Creación de tokens de "Recordarme" con selector + validator
 * - Verificación automática de cookies "Recordarme"
 * - Renovación de tokens para prevenir replay attacks
 * - Gestión de expiración y limpieza de tokens
 * - Integración con el servicio de autenticación
 * - Auditoría de accesos automáticos
 * 
 * Esquema de seguridad implementado:
 * - Selector (público, almacenado en cookie)
 * - Validator (privado, hash SHA-256 en BD)
 * - Expiración configurable (30 días por defecto)
 * - IP y User-Agent opcionales para mayor seguridad
 * 
 * @package App\Servicios
 */
class ServicioRecordame {
    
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
     * Nombre de la cookie de "Recordarme"
     * @var string
     */
    private const NOMBRE_COOKIE = 'sistema_autenticacion_recordame';
    
    /**
     * Duración de la cookie en segundos (30 días por defecto)
     * @var int
     */
    private const DURACION_COOKIE = 2592000; // 30 días
    
    /**
     * Longitud del selector en bytes (16 bytes = 32 caracteres hex)
     * @var int
     */
    private const LONGITUD_SELECTOR = 16;
    
    /**
     * Longitud del token en bytes (32 bytes = 64 caracteres hex)
     * @var int
     */
    private const LONGITUD_TOKEN = 32;
    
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
        $this->servicioAutenticacion = $servicioAutenticacion;
    }
    
    // ============================================================================
    // CREACIÓN DE TOKENS
    // ============================================================================
    
    /**
     * Crear token de "Recordarme" para un usuario
     * 
     * Flujo de creación:
     * 1. Generar selector aleatorio
     * 2. Generar token aleatorio
     * 3. Hashear el token
     * 4. Guardar en base de datos con expiración
     * 5. Crear cookie en el cliente
     * 
     * @param int $usuarioId ID del usuario
     * @param bool $crearCookie Si debe crear la cookie en el cliente
     * @return array Array con 'selector' y 'token' generados
     * @throws \RuntimeException Si no se puede crear el token
     */
    public function crearToken(int $usuarioId, bool $crearCookie = true): array {
        try {
            // Generar selector aleatorio (público)
            $selector = bin2hex(random_bytes(self::LONGITUD_SELECTOR));
            
            // Generar token aleatorio (privado)
            $token = bin2hex(random_bytes(self::LONGITUD_TOKEN));
            
            // Hashear el token para almacenamiento seguro
            $hashedToken = hash('sha256', $token);
            
            // Obtener IP y User-Agent para seguridad adicional
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            // Guardar token en base de datos
            $this->repositorioUsuario->crearTokenRecordame(
                $usuarioId,
                $selector,
                $hashedToken,
                $ipAddress,
                $userAgent,
                self::DURACION_COOKIE / 60 // Convertir a minutos
            );
            
            // Crear cookie en el cliente si se solicita
            if ($crearCookie) {
                $this->crearCookie($selector, $token);
            }
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Creación de token "Recordarme"',
                $usuarioId,
                $ipAddress,
                "Nuevo token de Recordarme creado para el usuario"
            );
            
            return [
                'selector' => $selector,
                'token' => $token
            ];
            
        } catch (\Exception $e) {
            // Registrar error en auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Error en creación de token "Recordarme"',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Error al crear token: {$e->getMessage()}"
            );
            
            throw new \RuntimeException("No se pudo crear el token de Recordarme");
        }
    }
    
    // ============================================================================
    // VERIFICACIÓN DE TOKENS
    // ============================================================================
    
    /**
     * Verificar y procesar cookie "Recordarme"
     * 
     * Este método se llama automáticamente al cargar una página para verificar
     * si existe una cookie "Recordame" válida y, si es así, iniciar sesión
     * automáticamente.
     * 
     * Flujo de verificación:
     * 1. Verificar si existe la cookie
     * 2. Parsear selector y token
     * 3. Buscar token en base de datos
     * 4. Verificar hash del token
     * 5. Verificar expiración
     * 6. Iniciar sesión automáticamente
     * 7. Renovar token para prevenir replay attacks
     * 
     * @return bool true si se inició sesión automáticamente, false si no
     */
    public function verificarCookie(): bool {
        // Verificar si existe la cookie
        if (!isset($_COOKIE[self::NOMBRE_COOKIE])) {
            return false;
        }
        
        try {
            // Parsear la cookie para obtener selector y token
            $cookieValue = $_COOKIE[self::NOMBRE_COOKIE];
            $partes = explode(':', $cookieValue, 2);
            
            if (count($partes) !== 2) {
                $this->eliminarCookie();
                return false;
            }
            
            [$selector, $token] = $partes;
            
            // Buscar token en base de datos
            $tokenInfo = $this->repositorioUsuario->buscarTokenRecordame($selector);
            
            if (!$tokenInfo) {
                $this->eliminarCookie();
                return false;
            }
            
            // Verificar si el hash del token coincide
            if (!hash_equals($tokenInfo['hashed_token'], hash('sha256', $token))) {
                $this->eliminarCookie();
                return false;
            }
            
            // Verificar si el token ha expirado
            if (strtotime($tokenInfo['fecha_expiracion']) <= time()) {
                $this->eliminarCookie();
                $this->repositorioUsuario->eliminarTokenRecordame($selector);
                return false;
            }
            
            // Iniciar sesión automáticamente
            $usuario = $this->repositorioUsuario->obtenerPorId($tokenInfo['usuario_id']);
            
            if ($usuario && $usuario['cuenta_activa']) {
                // Crear sesión en la base de datos
                $this->repositorioUsuario->crearSesion(
                    session_id(),
                    $usuario['id'],
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                );
                
                // Establecer datos en la sesión
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                
                // Renovar token para prevenir replay attacks
                $this->renovarToken($selector, $tokenInfo['usuario_id']);
                
                // Registrar auditoría
                $this->repositorioUsuario->registrarAuditoria(
                    'Inicio de sesión automático',
                    $usuario['id'],
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    "Usuario inició sesión automáticamente mediante Recordarme"
                );
                
                return true;
            }
            
            return false;
            
        } catch (\Exception $e) {
            // Registrar error en auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Error en verificación de "Recordamme"',
                null,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Error al verificar cookie Recordarme: {$e->getMessage()}"
            );
            
            return false;
        }
    }
    
    // ============================================================================
    // GESTIÓN DE TOKENS
    // ============================================================================
    
    /**
     * Renovar un token existente
     * 
     * Este método elimina el token antiguo y crea uno nuevo con el mismo selector
     * pero un nuevo token. Esto previene replay attacks.
     * 
     * @param string $selector Selector del token a renovar
     * @param int $usuarioId ID del usuario
     * @return bool true si se renovó, false si no
     */
    public function renovarToken(string $selector, int $usuarioId): bool {
        try {
            // Eliminar token antiguo
            $this->repositorioUsuario->eliminarTokenRecordame($selector);
            
            // Crear y enviar un nuevo token al navegador para evitar replay attacks
            $nuevoToken = $this->crearToken($usuarioId, false);
            $this->crearCookie($nuevoToken['selector'], $nuevoToken['token']);
            
            return true;
            
        } catch (\Exception $e) {
            // Registrar error en auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Error en renovación de token',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Error al renovar token Recordarme: {$e->getMessage()}"
            );
            
            return false;
        }
    }
    
    /**
     * Eliminar todos los tokens de "Recordarme" de un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @return bool true si se eliminaron, false si no
     */
    public function eliminarTodosTokens(int $usuarioId): bool {
        try {
            $this->repositorioUsuario->eliminarTodosTokensRecordame($usuarioId);
            $this->eliminarCookie();
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Eliminación de todos los tokens "Recordamme"',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Usuario eliminó todos sus tokens de Recordarme"
            );
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    // ============================================================================
    // GESTIÓN DE COOKIES
    // ============================================================================
    
    /**
     * Crear cookie de "Recordarme" en el cliente
     * 
     * @param string $selector Selector del token
     * @param string $token Token completo
     * @return void
     */
    private function crearCookie(string $selector, string $token): void {
        $cookieValue = $selector . ':' . $token;
        
        // Configurar opciones seguras para la cookie
        $opciones = [
            'expires' => time() + self::DURACION_COOKIE,
            'path' => '/',
            'domain' => '', // Se puede configurar el dominio específico
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true, // No accesible desde JavaScript
            'samesite' => 'Strict' // Prevención CSRF
        ];
        
        // Establecer la cookie
        setcookie(self::NOMBRE_COOKIE, $cookieValue, $opciones);
    }
    
    /**
     * Eliminar cookie de "Recordarme" del cliente
     * 
     * @return void
     */
    public function eliminarCookie(): void {
        setcookie(
            self::NOMBRE_COOKIE,
            '',
            [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => '',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Strict'
            ]
        );
    }
    
    // ============================================================================
    // MÉTODOS AUXILIARES
    // ============================================================================
    
    /**
     * Limpiar todos los tokens caducados
     * 
     * Este método puede ser llamado periódicamente para mantener la base de datos limpia.
     * 
     * @return int Número de tokens eliminados
     */
    public function limpiarTokensCaducados(): int {
        return $this->repositorioUsuario->limpiarTokensCaducados();
    }
    
    /**
     * Obtener información sobre los tokens activos de un usuario
     * 
     * @param int $usuarioId ID del usuario
     * @return array Array con información de los tokens
     */
    public function obtenerTokensActivos(int $usuarioId): array {
        // Obtener sesiones activas (que incluyen tokens de Recordarme)
        return $this->repositorioUsuario->obtenerSesionesActivas($usuarioId);
    }
    
    /**
     * Verificar si un usuario tiene tokens de "Recordamme" activos
     * 
     * @param int $usuarioId ID del usuario
     * @return bool true si tiene tokens activos, false si no
     */
    public function tieneTokensActivos(int $usuarioId): bool {
        return !empty($this->obtenerTokensActivos($usuarioId));
    }
    
    /**
     * Obtener el nombre de la cookie
     * 
     * @return string Nombre de la cookie
     */
    public function getNombreCookie(): string {
        return self::NOMBRE_COOKIE;
    }
}

?>