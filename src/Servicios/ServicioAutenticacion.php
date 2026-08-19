<?php
/**
 * Namespace para la capa de Servicios
 */
namespace App\Servicios;

// Incluir las clases necesarias
require_once __DIR__ . '/../Repositorios/RepositorioUsuario.php';
require_once __DIR__ . '/../Validacion/ValidadorUsuario.php';
require_once __DIR__ . '/../Seguridad/EncriptadorClave.php';
require_once __DIR__ . '/ServicioSesion.php';
require_once __DIR__ . '/ServicioRecordame.php';

/**
 * Clase ServicioAutenticacion - Lógica de autenticación de usuarios
 * 
 * Implementa el principio de Responsabilidad Única (SRP): esta clase se encarga
 * exclusivamente de la lógica de negocio de autenticación (login, registro, logout).
 * 
 * Características implementadas:
 * - Registro de usuarios con validación y hash seguro
 * - Inicio de sesión con verificación de credenciales
 * - Cierre de sesión seguro con limpieza de datos
 * - Manejo de errores específicos de autenticación
 * - Integración con componentes de seguridad (CSRF, validación)
 * - Registro de auditoría para seguridad
 * 
 * @package App\Servicios
 */
class ServicioAutenticacion {
    
    /**
     * Instancia del repositorio de usuarios
     * @var \App\Repositorios\RepositorioUsuario
     */
    private \App\Repositorios\RepositorioUsuario $repositorioUsuario;
    
    /**
     * Instancia del validador de usuarios
     * @var \App\Validacion\ValidadorUsuario
     */
    private \App\Validacion\ValidadorUsuario $validadorUsuario;
    
    /**
     * Instancia del encriptador de claves
     * @var \App\Seguridad\EncriptadorClave
     */
    private \App\Seguridad\EncriptadorClave $encriptadorClave;
    
    /**
     * Instancia del servicio de sesiones
     * @var \App\Servicios\ServicioSesion
     */
    private \App\Servicios\ServicioSesion $servicioSesion;

    private \App\Servicios\ServicioRecordame $servicioRecordame;
    
    /**
     * Constructor de la clase
     * 
     * @param \App\Repositorios\RepositorioUsuario|null $repositorioUsuario Instancia del repositorio
     * @param \App\Validacion\ValidadorUsuario|null $validadorUsuario Instancia del validador
     * @param \App\Seguridad\EncriptadorClave|null $encriptadorClave Instancia del encriptador
     * @param \App\Servicios\ServicioSesion|null $servicioSesion Instancia del servicio de sesiones
     */
    public function __construct(
        ?\App\Repositorios\RepositorioUsuario $repositorioUsuario = null,
        ?\App\Validacion\ValidadorUsuario $validadorUsuario = null,
        ?\App\Seguridad\EncriptadorClave $encriptadorClave = null,
        ?\App\Servicios\ServicioSesion $servicioSesion = null
    ) {
        $this->repositorioUsuario = $repositorioUsuario ?? new \App\Repositorios\RepositorioUsuario();
        $this->validadorUsuario = $validadorUsuario ?? new \App\Validacion\ValidadorUsuario();
        $this->encriptadorClave = $encriptadorClave ?? new \App\Seguridad\EncriptadorClave();
        $this->servicioSesion = $servicioSesion ?? new \App\Servicios\ServicioSesion($this->repositorioUsuario, $this);
        $this->servicioRecordame = new \App\Servicios\ServicioRecordame($this->repositorioUsuario, $this);
    }
    
    // ============================================================================
    // REGISTRO DE USUARIOS
    // ============================================================================
    
    /**
     * Registrar un nuevo usuario en el sistema
     * 
     * Flujo completo de registro:
     * 1. Validar datos del formulario
     * 2. Verificar si el email ya existe
     * 3. Crear hash seguro de la contraseña
     * 4. Guardar usuario en la base de datos
     * 5. Iniciar sesión automáticamente
     * 6. Registrar auditoría
     * 
     * @param array $datos Array con datos del formulario ($_POST)
     * @param bool $iniciarSesionAutomatica Si debe iniciar sesión después del registro
     * @return array Array con 'exito' (bool), 'mensaje' (string), 'usuario' (array|null)
     * @throws \InvalidArgumentException Si los datos son inválidos
     */
    public function registrarUsuario(array $datos, bool $iniciarSesionAutomatica = true): array {
        // Validar datos del formulario
        $validacion = $this->validadorUsuario->validarRegistro($datos);
        
        if (!$validacion['valido']) {
            return [
                'exito' => false,
                'mensaje' => 'Error en la validación de datos',
                'errores' => $validacion['errores']
            ];
        }
        
        $datosSanitizados = $validacion['datos'];
        
        // Verificar si el email ya existe
        if ($this->repositorioUsuario->buscarPorEmail($datosSanitizados['email'])) {
            return [
                'exito' => false,
                'mensaje' => 'El email ya está registrado en el sistema',
                'errores' => ['email' => 'El email ya está en uso']
            ];
        }
        
        try {
            // Crear hash seguro de la contraseña
            $passwordHash = $this->encriptadorClave->crearHash($datosSanitizados['password']);
            
            // Iniciar transacción para garantizar consistencia
            $this->repositorioUsuario->getConnection()->beginTransaction();
            
            // Crear usuario en la base de datos
            $usuarioId = $this->repositorioUsuario->crearUsuario(
                $datosSanitizados['nombre'],
                $datosSanitizados['email'],
                $passwordHash
            );
            
            // Obtener datos completos del usuario creado
            $usuario = $this->repositorioUsuario->obtenerPorId($usuarioId);
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Registro de nuevo usuario',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Nuevo usuario registrado: {$datosSanitizados['email']}"
            );
            
            // Confirmar transacción
            $this->repositorioUsuario->getConnection()->commit();
            
            // Iniciar sesión automáticamente si se solicita
            if ($iniciarSesionAutomatica) {
                $this->establecerSesionUsuario($usuario);
            }
            
            return [
                'exito' => true,
                'mensaje' => 'Usuario registrado exitosamente',
                'usuario' => $usuario
            ];
            
        } catch (\Exception $e) {
            // Revertir transacción en caso de error
            $this->repositorioUsuario->getConnection()->rollback();
            
            // Registrar error en auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Error en registro de usuario',
                null,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Error al registrar usuario: {$e->getMessage()}"
            );
            
            return [
                'exito' => false,
                'mensaje' => 'Error al registrar el usuario. Por favor, intente nuevamente.',
                'errores' => ['general' => $e->getMessage()]
            ];
        }
    }
    
    // ============================================================================
    // INICIO DE SESIÓN
    // ============================================================================
    
    /**
     * Iniciar sesión de un usuario
     * 
     * Flujo completo de login:
     * 1. Validar datos del formulario
     * 2. Buscar usuario por email
     * 3. Verificar contraseña
     * 4. Verificar si la cuenta está activa
     * 5. Crear sesión en la base de datos
     * 6. Registrar auditoría
     * 
     * @param array $datos Array con datos del formulario ($_POST)
     * @param bool $recordame Si debe activar la cookie de "Recordarme"
     * @return array Array con 'exito' (bool), 'mensaje' (string), 'usuario' (array|null)
     * @throws \InvalidArgumentException Si los datos son inválidos
     */
    public function iniciarSesion(array $datos, bool $recordame = false): array {
        // Validar datos del formulario
        $validacion = $this->validadorUsuario->validarLogin($datos);
        
        if (!$validacion['valido']) {
            return [
                'exito' => false,
                'mensaje' => 'Error en la validación de datos',
                'errores' => $validacion['errores']
            ];
        }
        
        $datosSanitizados = $validacion['datos'];
        
        try {
            // Buscar usuario por email
            $usuario = $this->repositorioUsuario->buscarPorEmail($datosSanitizados['email']);
            
            if (!$usuario) {
                // Registrar intento fallido en auditoría
                $this->repositorioUsuario->registrarAuditoria(
                    'Intento de fallido de login',
                    null,
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    "Email no encontrado: {$datosSanitizados['email']}"
                );
                
                return [
                    'exito' => false,
                    'mensaje' => 'Email o contraseña incorrectos',
                    'errores' => ['general' => 'Credenciales inválidas']
                ];
            }
            
            // Verificar si la cuenta está activa
            if (!$usuario['cuenta_activa']) {
                return [
                    'exito' => false,
                    'mensaje' => 'La cuenta está desactivada. Por favor, contacte al administrador.',
                    'errores' => ['general' => 'Cuenta desactivada']
                ];
            }
            
            // Verificar contraseña
            if (!$this->encriptadorClave->verificar($datosSanitizados['password'], $usuario['password_hash'])) {
                // Registrar intento fallido en auditoría
                $this->repositorioUsuario->registrarAuditoria(
                    'Intento de fallido de login',
                    $usuario['id'],
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    "Contraseña incorrecta para usuario: {$usuario['email']}"
                );
                
                return [
                    'exito' => false,
                    'mensaje' => 'Email o contraseña incorrectos',
                    'errores' => ['general' => 'Credenciales inválidas']
                ];
            }
            
            // Verificar si el hash necesita ser actualizado
            if ($this->encriptadorClave->necesitaRehash($usuario['password_hash'])) {
                $nuevoHash = $this->encriptadorClave->crearHash($datosSanitizados['password']);
                $this->repositorioUsuario->actualizarPassword($usuario['id'], $nuevoHash);
            }
            
            $this->establecerSesionUsuario($usuario);

            // Crear sesión en la base de datos
            $this->servicioSesion->crearSesion($usuario['id']);
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Inicio de sesión exitoso',
                $usuario['id'],
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Usuario inició sesión: {$usuario['email']}"
            );
            
            // Si se solicita "Recordarme", crear token
            if ($recordame) {
                $this->servicioRecordame->crearToken($usuario['id']);
            }
            
            return [
                'exito' => true,
                'mensaje' => 'Inicio de sesión exitoso',
                'usuario' => $usuario
            ];
            
        } catch (\Exception $e) {
            // Registrar error en auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Error en inicio de sesión',
                null,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Error al iniciar sesión: {$e->getMessage()}"
            );
            
            return [
                'exito' => false,
                'mensaje' => 'Error al iniciar sesión. Por favor, intente nuevamente.',
                'errores' => ['general' => $e->getMessage()]
            ];
        }
    }
    
    // ============================================================================
    // CIERRE DE SESIÓN
    // ============================================================================
    
    /**
     * Cerrar sesión del usuario actual
     * 
     * Flujo completo de logout:
     * 1. Obtener ID del usuario actual
     * 2. Eliminar sesión actual
     * 3. Eliminar tokens de "Recordarme"
     * 4. Destruir datos de sesión
     * 5. Registrar auditoría
     * 
     * @return array Array con 'exito' (bool), 'mensaje' (string)
     */
    public function cerrarSesion(): array {
        try {
            // Obtener ID del usuario actual desde la sesión
            $usuarioId = $_SESSION['usuario_id'] ?? null;
            
            if ($usuarioId) {
                // Eliminar sesión actual
                $this->servicioSesion->eliminarSesionActual();
                
                // Eliminar todos los tokens de "Recordarme"
                $this->repositorioUsuario->eliminarTodosTokensRecordame($usuarioId);
                
                // Registrar auditoría
                $this->repositorioUsuario->registrarAuditoria(
                    'Cierre de sesión',
                    $usuarioId,
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    "Usuario cerró sesión"
                );
            }
            
            // Destruir todos los datos de sesión
            session_destroy();
            
            // Eliminar cookie de sesión
            if (isset($_COOKIE[session_name()])) {
                setcookie(session_name(), '', time() - 3600, '/');
            }
            
            return [
                'exito' => true,
                'mensaje' => 'Sesión cerrada exitosamente'
            ];
            
        } catch (\Exception $e) {
            // Registrar error en auditoría
            if (isset($usuarioId)) {
                $this->repositorioUsuario->registrarAuditoria(
                    'Error en cierre de sesión',
                    $usuarioId,
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    "Error al cerrar sesión: {$e->getMessage()}"
                );
            }
            
            return [
                'exito' => false,
                'mensaje' => 'Error al cerrar sesión. Por favor, intente nuevamente.',
                'errores' => ['general' => $e->getMessage()]
            ];
        }
    }
    
    // ============================================================================
    // MÉTODOS AUXILIARES
    // ============================================================================
    
    /**
     * Verificar si un usuario está actualmente autenticado
     * 
     * @return bool true si el usuario está autenticado, false si no
     */
    public function estaAutenticado(): bool {
        return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
    }
    
    /**
     * Obtener el usuario actualmente autenticado
     * 
     * @return array|null Array con datos del usuario o null si no está autenticado
     */
    public function obtenerUsuarioActual(): ?array {
        if (!$this->estaAutenticado()) {
            return null;
        }
        
        $usuarioId = $_SESSION['usuario_id'];
        return $this->repositorioUsuario->obtenerPorId($usuarioId);
    }

    public function emailExiste(string $email): bool {
        return $this->repositorioUsuario->buscarPorEmail($email) !== null;
    }
    
    /**
     * Verificar si el usuario tiene un rol específico
     * 
     * @param string $rol Rol a verificar
     * @return bool true si tiene el rol, false si no
     */
    public function tieneRol(string $rol): bool {
        // En este sistema simple, todos los usuarios son "usuarios"
        // Se puede extender para roles más complejos
        return $rol === 'usuario';
    }

    private function establecerSesionUsuario(array $usuario): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['usuario_id'] = (int) $usuario['id'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
    }
    
    /**
     * Forzar cierre de sesión de todos los dispositivos excepto el actual
     * 
     * @return array Array con 'exito' (bool), 'mensaje' (string)
     */
    public function cerrarSesionEnTodosLosDispositivos(): array {
        try {
            if (!$this->estaAutenticado()) {
                return [
                    'exito' => false,
                    'mensaje' => 'No hay sesión activa'
                ];
            }
            
            $usuarioId = $_SESSION['usuario_id'];
            $sessionIdActual = session_id();
            
            // Eliminar todas las sesiones excepto la actual
            $this->repositorioUsuario->eliminarTodasSesiones($usuarioId);
            
            // Volver a crear la sesión actual
            $this->servicioSesion->crearSesion($usuarioId);
            
            // Registrar auditoría
            $this->repositorioUsuario->registrarAuditoria(
                'Cierre de sesión en todos los dispositivos',
                $usuarioId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                "Usuario cerró sesión en todos los dispositivos excepto el actual"
            );
            
            return [
                'exito' => true,
                'mensaje' => 'Se ha cerrado la sesión en todos los dispositivos'
            ];
            
        } catch (\Exception $e) {
            return [
                'exito' => false,
                'mensaje' => 'Error al cerrar sesión en otros dispositivos',
                'errores' => ['general' => $e->getMessage()]
            ];
        }
    }
    
    /**
     * Obtener el objeto de conexión (para transacciones)
     * 
     * @return \App\BaseDatos\ConexionBD
     */
    public function getConnection(): \App\BaseDatos\ConexionBD {
        return $this->repositorioUsuario->getConnection();
    }
}

?>