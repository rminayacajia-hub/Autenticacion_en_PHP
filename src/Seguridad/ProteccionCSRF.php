<?php
/**
 * Namespace para la capa de Seguridad
 */
namespace App\Seguridad;

/**
 * Clase ProteccionCSRF - Prevención de ataques Cross-Site Request Forgery
 * 
 * Implementa el principio de Responsabilidad Única (SRP): esta clase se encarga
 * exclusivamente de generar, almacenar y validar tokens anti-CSRF de forma segura.
 * 
 * Características implementadas:
 * - Generación de tokens CSRF únicos y aleatorios por sesión
 * - Almacenamiento seguro en la sesión de PHP
 * - Validación segura con hash_equals() para prevención de ataques de timing
 * - Tokens válidos hasta su expiración para permitir recargas y varias pestañas
 * - Tiempo de expiración configurable para tokens antiguos
 * - Manejo de múltiples formularios simultáneamente
 * 
 * ¿Qué es un ataque CSRF?
 * Un ataque CSRF ocurre cuando un atacante fuerza a un usuario autenticado a
 * ejecutar acciones no deseadas en una aplicación web donde está autenticado.
 * 
 * ¿Cómo funciona la protección?
 * 1. Se genera un token aleatorio y se almacena en la sesión
 * 2. El token se envía al cliente en formularios ocultos
 * 3. Al enviar el formulario, se verifica que el token coincida
 * 4. Solo se aceptan tokens válidos y no expirados
 * 
 * @package App\Seguridad
 */
class ProteccionCSRF {
    
    /**
     * Nombre de la clave en la sesión donde se almacenan los tokens CSRF
     * @var string
     */
    private const CLAVE_SESION_CSRF = '_csrf_tokens';
    
    /**
     * Tiempo de vida de un token CSRF en segundos (por defecto: 1 hora)
     * @var int
     */
    private const TIEMPO_VIDA_TOKEN = 3600; // 1 hora
    
    /**
     * Longitud del token CSRF en bytes (64 bytes = 128 caracteres hex)
     * @var int
     */
    private const LONGITUD_TOKEN = 64;
    
    /**
     * Instancia de la clase (para manejo de sesión)
     * @var self|null
     */
    private static ?self $instance = null;
    
    /**
     * Constructor privado (patrón Singleton)
     */
    private function __construct() {
        // Iniciar sesión si no está iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Inicializar el array de tokens en la sesión si no existe
        if (!isset($_SESSION[self::CLAVE_SESION_CSRF])) {
            $_SESSION[self::CLAVE_SESION_CSRF] = [];
        }
    }
    
    /**
     * Obtener la instancia única de la clase (Singleton)
     * 
     * @return self Instancia de ProteccionCSRF
     */
    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Generar un nuevo token CSRF para un formulario específico
     * 
     * Cada formulario debe tener su propio token para evitar conflictos.
     * El token se genera usando random_bytes() y se convierte a hexadecimal.
     * 
     * @param string $identificador Identificador único del formulario (ej: 'login', 'registro')
     * @return string Token CSRF generado
     * @throws \RuntimeException Si no se puede generar el token
     */
    public function generarToken(string $identificador): string {
        // Generar bytes aleatorios criptográficamente seguros
        $bytesAleatorios = random_bytes(self::LONGITUD_TOKEN);
        
        // Convertir a hexadecimal para almacenamiento seguro
        $token = bin2hex($bytesAleatorios);
        
        // Crear registro del token
        $tokenInfo = [
            'token' => $token,
            'identificador' => $identificador,
            'creacion' => time(),
            'exposicion' => 0 // Contador de veces que se ha expuesto el token
        ];
        
        // Almacenar en la sesión
        $_SESSION[self::CLAVE_SESION_CSRF][$identificador] = $tokenInfo;
        
        return $token;
    }
    
    /**
     * Obtener un token CSRF existente para un formulario específico
     * 
     * Si no existe un token para el identificador, se genera uno nuevo.
     * Esto es útil para mostrar el token en formularios sin generar uno nuevo cada vez.
     * 
     * @param string $identificador Identificador único del formulario
     * @return string Token CSRF existente o generado
     */
    public function obtenerToken(string $identificador): string {
        // Si ya existe un token para este identificador, devolverlo
        if (isset($_SESSION[self::CLAVE_SESION_CSRF][$identificador])) {
            $_SESSION[self::CLAVE_SESION_CSRF][$identificador]['exposicion']++;
            return $_SESSION[self::CLAVE_SESION_CSRF][$identificador]['token'];
        }
        
        // Si no existe, generar uno nuevo
        return $this->generarToken($identificador);
    }
    
    /**
     * Validar un token CSRF enviado en una petición
     * 
     * Este es el método principal de protección. Verifica que:
     * 1. El token existe en la sesión
     * 2. El token no ha expirado
     * 3. El token coincide exactamente (usando hash_equals para prevención de timing)
    * 4. El token tiene una antigüedad válida
     * 
     * @param string $token Token CSRF recibido del formulario
     * @param string $identificador Identificador del formulario
     * @return bool true si el token es válido, false si no es válido
     * @throws \InvalidArgumentException Si los parámetros son inválidos
     */
    public function validarToken(string $token, string $identificador): bool {
        // Validación de entrada
        if (empty($token) || empty($identificador)) {
            throw new \InvalidArgumentException("Token e identificador no pueden estar vacíos");
        }
        
        // Verificar si existe el token en la sesión
        if (!isset($_SESSION[self::CLAVE_SESION_CSRF][$identificador])) {
            return false;
        }
        
        $tokenInfo = $_SESSION[self::CLAVE_SESION_CSRF][$identificador];
        
        // Verificar si el token ha expirado
        if (time() - $tokenInfo['creacion'] > self::TIEMPO_VIDA_TOKEN) {
            $this->eliminarToken($identificador);
            return false;
        }
        
        // Verificar que el token coincide exactamente
        // Usamos hash_equals() en lugar de == para prevención de ataques de timing
        return hash_equals($tokenInfo['token'], $token);
    }
    
    /**
     * Validar token CSRF en peticiones POST
     * 
     * Método conveniente para validar tokens en formularios HTML.
     * Verifica si el token fue enviado vía POST y lo valida.
     * 
     * @param string $identificador Identificador del formulario
     * @return bool true si el token POST es válido, false si no es válido
     */
    public function validarTokenPost(string $identificador): bool {
        // Verificar si se envió el token en POST
        if (!isset($_POST[$identificador])) {
            return false;
        }
        
        // Validar el token recibido
        return $this->validarToken($_POST[$identificador], $identificador);
    }
    
    /**
     * Eliminar un token CSRF específico
     * 
     * Útil después de que un formulario ha sido procesado exitosamente
     * para prevenir que se reutilice el mismo token.
     * 
     * @param string $identificador Identificador del formulario
     * @return void
     */
    public function eliminarToken(string $identificador): void {
        if (isset($_SESSION[self::CLAVE_SESION_CSRF][$identificador])) {
            unset($_SESSION[self::CLAVE_SESION_CSRF][$identificador]);
        }
    }
    
    /**
     * Limpiar todos los tokens CSRF expirados
     * 
     * Método de mantenimiento para eliminar tokens que han expirado.
     * Puede ser llamado periódicamente para mantener la sesión limpia.
     * 
     * @return int Número de tokens eliminados
     */
    public function limpiarTokensExpirados(): int {
        $eliminados = 0;
        $tiempoActual = time();
        
        if (isset($_SESSION[self::CLAVE_SESION_CSRF])) {
            foreach ($_SESSION[self::CLAVE_SESION_CSRF] as $identificador => $tokenInfo) {
                if ($tiempoActual - $tokenInfo['creacion'] > self::TIEMPO_VIDA_TOKEN) {
                    unset($_SESSION[self::CLAVE_SESION_CSRF][$identificador]);
                    $eliminados++;
                }
            }
        }
        
        return $eliminados;
    }
    
    /**
     * Obtener información sobre un token específico
     * 
     * Útil para debugging y auditoría de seguridad.
     * Devuelve información como fecha de creación, número de exposiciones, etc.
     * 
     * @param string $identificador Identificador del formulario
     * @return array|null Array con información del token o null si no existe
     */
    public function informacionToken(string $identificador): ?array {
        if (isset($_SESSION[self::CLAVE_SESION_CSRF][$identificador])) {
            return $_SESSION[self::CLAVE_SESION_CSRF][$identificador];
        }
        return null;
    }
    
    /**
     * Generar campo oculto HTML para el token CSRF
     * 
     * Método conveniente para generar el campo input type="hidden"
     * que debe incluirse en todos los formularios que envíen datos vía POST.
     * 
     * @param string $identificador Identificador del formulario
     * @return string HTML del campo oculto del token
     * @throws \RuntimeException Si no se puede generar el token
     */
    public function generarCampoOculto(string $identificador): string {
        $token = $this->obtenerToken($identificador);
        
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            htmlspecialchars($identificador, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($token, ENT_QUOTES, 'UTF-8')
        );
    }
    
    /**
     * Verificar si un identificador de formulario ya tiene un token activo
     * 
     * @param string $identificador Identificador del formulario
     * @return bool true si el token existe y no ha expirado, false si no existe o ha expirado
     */
    public function tieneTokenActivo(string $identificador): bool {
        if (!isset($_SESSION[self::CLAVE_SESION_CSRF][$identificador])) {
            return false;
        }
        
        $tokenInfo = $_SESSION[self::CLAVE_SESION_CSRF][$identificador];
        
        // Verificar si ha expirado
        if (time() - $tokenInfo['creacion'] > self::TIEMPO_VIDA_TOKEN) {
            $this->eliminarToken($identificador);
            return false;
        }
        
        return true;
    }
    
    /**
     * Obtener todos los tokens activos en la sesión
     * 
     * @return array Array con todos los tokens activos
     */
    public function obtenerTokensActivos(): array {
        $this->limpiarTokensExpirados(); // Limpiar antes de devolver
        
        if (!isset($_SESSION[self::CLAVE_SESION_CSRF])) {
            return [];
        }
        
        return $_SESSION[self::CLAVE_SESION_CSRF];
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
        throw new \RuntimeException("No se puede deserializar una instancia de ProteccionCSRF");
    }
}

?>