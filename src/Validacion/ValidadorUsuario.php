<?php
/**
 * Namespace para la capa de Validación
 */
namespace App\Validacion;

// Incluir las clases necesarias
require_once __DIR__ . '/../Repositorios/RepositorioUsuario.php';
require_once __DIR__ . '/../Seguridad/EncriptadorClave.php';
require_once __DIR__ . '/../Seguridad/ProteccionCSRF.php';

/**
 * Clase ValidadorUsuario - Validación y sanitización de datos de usuario
 * 
 * Implementa el principio de Responsabilidad Única (SRP): esta clase se encarga
 * exclusivamente de validar y sanitizar los datos de formularios de usuario.
 * 
 * Características implementadas:
 * - Validación de nombre de usuario (longitud, caracteres permitidos)
 * - Validación y sanitización de email (formato válido, caracteres permitidos)
 * - Validación de contraseña (fortaleza, requisitos de seguridad)
 * - Sanitización de datos para prevenir XSS
 * - Generación de mensajes de error específicos
 * - Validación de campos requeridos vs opcionales
 * 
 * Reglas de validación implementadas:
 * - Nombre: 3-100 caracteres, solo letras, espacios y acentos
 * - Email: formato válido, caracteres estándar, longitud máxima 255
 * - Contraseña: mínimo 8 caracteres, mayúsculas, minúsculas, números, especiales
 * 
 * @package App\Validacion
 */
class ValidadorUsuario {
    
    /**
     * Longitud mínima del nombre de usuario
     * @var int
     */
    private const LONGITUD_MINIMA_NOMBRE = 3;
    
    /**
     * Longitud máxima del nombre de usuario
     * @var int
     */
    private const LONGITUD_MAXIMA_NOMBRE = 100;
    
    /**
     * Longitud máxima del email
     * @var int
     */
    private const LONGITUD_MAXIMA_EMAIL = 255;
    
    /**
     * Patrón regex para validar nombres de usuario
     * Permite letras, espacios, acentos, guiones y apóstrofes
     * @var string
     */
    private const PATRON_NOMBRE = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s\-\']+$/';
    
    /**
     * Errores de validación acumulados
     * @var array
     */
    private array $errores = [];
    
    /**
     * Datos sanitizados después de la validación
     * @var array
     */
    private array $datosSanitizados = [];
    
    /**
     * Constructor de la clase
     */
    public function __construct() {
        $this->errores = [];
        $this->datosSanitizados = [];
    }
    
    /**
     * Validar y sanitizar datos de formulario de registro
     * 
     * Este método coordina la validación completa de los datos de usuario.
     * Primero sanitiza todos los datos, luego valida cada campo.
     * 
     * @param array $datos Array con los datos del formulario ($_POST)
     * @return array Array con 'valido' (bool) y 'datos' (array sanitizado)
     */
    public function validarRegistro(array $datos): array {
        // Limpiar errores de validaciones anteriores
        $this->errores = [];
        $this->datosSanitizados = [];
        
        // Sanitizar todos los datos primero
        $datosSanitizados = $this->sanitizarDatos($datos);
        
        // Validar cada campo específico
        $this->validarNombre($datosSanitizados['nombre'] ?? '');
        $this->validarEmail($datosSanitizados['email'] ?? '');
        $this->validarPassword($datosSanitizados['password'] ?? '');
        $this->validarPasswordConfirmacion($datosSanitizados['confirm_password'] ?? '', $datosSanitizados['password'] ?? '');
        
        return [
            'valido' => empty($this->errores),
            'errores' => $this->errores,
            'datos' => $this->datosSanitizados
        ];
    }
    
    /**
     * Validar y sanitizar datos de formulario de login
     * 
     * Valida email y contraseña para el inicio de sesión.
     * 
     * @param array $datos Array con los datos del formulario ($_POST)
     * @return array Array con 'valido' (bool) y 'datos' (array sanitizado)
     */
    public function validarLogin(array $datos): array {
        // Limpiar errores de validaciones anteriores
        $this->errores = [];
        $this->datosSanitizados = [];
        
        // Sanitizar todos los datos primero
        $datosSanitizados = $this->sanitizarDatos($datos);
        
        // Validar email y contraseña
        $this->validarEmail($datosSanitizados['email'] ?? '');
        $this->validarPasswordLogin($datosSanitizados['password'] ?? '');
        
        return [
            'valido' => empty($this->errores),
            'errores' => $this->errores,
            'datos' => $this->datosSanitizados
        ];
    }
    
    /**
     * Validar y sanitizar datos de formulario de perfil
     * 
     * Valida los datos para actualizar el perfil del usuario.
     * Permite campos opcionales como nombre y nuevo password.
     * 
     * @param array $datos Array con los datos del formulario ($_POST)
     * @return array Array con 'valido' (bool) y 'datos' (array sanitizado)
     */
    public function validarPerfil(array $datos): array {
        // Limpiar errores de validaciones anteriores
        $this->errores = [];
        $this->datosSanitizados = [];
        
        // Sanitizar todos los datos primero
        $datosSanitizados = $this->sanitizarDatos($datos);
        
        // Validar nombre (si se proporciona)
        if (!empty($datosSanitizados['nombre'])) {
            $this->validarNombre($datosSanitizados['nombre']);
        }
        
        // Validar email (si se proporciona)
        if (!empty($datosSanitizados['email'])) {
            $this->validarEmail($datosSanitizados['email']);
        }
        
        // Validar nueva contraseña (si se proporciona)
        if (!empty($datosSanitizados['nueva_password'])) {
            $this->validarPassword($datosSanitizados['nueva_password']);
            $this->validarPasswordConfirmacion($datosSanitizados['nueva_password_confirm'] ?? '', $datosSanitizados['nueva_password']);
        }
        
        // Validar contraseña actual (si se proporciona nueva contraseña)
        if (!empty($datosSanitizados['nueva_password']) && empty($datosSanitizados['password_actual'])) {
            $this->errores['password_actual'] = 'Se requiere la contraseña actual para cambiar la contraseña';
        }
        
        return [
            'valido' => empty($this->errores),
            'errores' => $this->errores,
            'datos' => $this->datosSanitizados
        ];
    }
    
    /**
     * Validar nombre de usuario
     * 
     * Reglas de validación:
     * - Longitud entre 3 y 100 caracteres
     * - Solo letras, espacios, acentos, guiones y apóstrofes
     * - No puede estar vacío
     * 
     * @param string $nombre Nombre de usuario a validar
     * @return void
     */
    private function validarNombre(string $nombre): void {
        // Verificar si está vacío
        if (empty($nombre)) {
            $this->errores['nombre'] = 'El nombre no puede estar vacío';
            return;
        }
        
        // Verificar longitud
        $longitud = strlen(trim($nombre));
        if ($longitud < self::LONGITUD_MINIMA_NOMBRE) {
            $this->errores['nombre'] = sprintf(
                'El nombre debe tener al menos %d caracteres',
                self::LONGITUD_MINIMA_NOMBRE
            );
            return;
        }
        
        if ($longitud > self::LONGITUD_MAXIMA_NOMBRE) {
            $this->errores['nombre'] = sprintf(
                'El nombre no puede tener más de %d caracteres',
                self::LONGITUD_MAXIMA_NOMBRE
            );
            return;
        }
        
        // Verificar formato con regex
        if (!preg_match(self::PATRON_NOMBRE, $nombre)) {
            $this->errores['nombre'] = 'El nombre solo puede contener letras, espacios, acentos, guiones y apóstrofes';
            return;
        }
        
        // Sanitizar y almacenar
        $this->datosSanitizados['nombre'] = $this->sanitizarNombre($nombre);
    }
    
    /**
     * Validar email
     * 
     * Reglas de validación:
     * - Formato de email válido
     * - Longitud máxima 255 caracteres
     * - No puede estar vacío (en registro y login)
     * 
     * @param string $email Email a validar
     * @return void
     */
    private function validarEmail(string $email): void {
        // Verificar si está vacío
        if (empty($email)) {
            $this->errores['email'] = 'El email no puede estar vacío';
            return;
        }
        
        // Verificar longitud
        if (strlen($email) > self::LONGITUD_MAXIMA_EMAIL) {
            $this->errores['email'] = sprintf(
                'El email no puede tener más de %d caracteres',
                self::LONGITUD_MAXIMA_EMAIL
            );
            return;
        }
        
        // Verificar formato con filter_var (más robusto que regex)
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errores['email'] = 'El formato del email no es válido';
            return;
        }
        
        // Sanitizar y almacenar
        $this->datosSanitizados['email'] = $this->sanitizarEmail($email);
    }
    
    /**
     * Validar contraseña para registro
     * 
     * Reglas de validación:
     * - Longitud mínima 8 caracteres
     * - Al menos 1 letra mayúscula
     * - Al menos 1 letra minúscula
     * - Al menos 1 número
     * - Al menos 1 carácter especial
     * 
     * @param string $password Contraseña a validar
     * @return void
     */
    private function validarPassword(string $password): void {
        // Verificar si está vacío
        if (empty($password)) {
            $this->errores['password'] = 'La contraseña no puede estar vacía';
            return;
        }
        
        // Verificar longitud
        if (strlen($password) < 8) {
            $this->errores['password'] = 'La contraseña debe tener al menos 8 caracteres';
            return;
        }
        
        // Verificar mayúsculas
        if (!preg_match('/[A-Z]/', $password)) {
            $this->errores['password'] = 'La contraseña debe contener al menos 1 letra mayúscula';
            return;
        }
        
        // Verificar minúsculas
        if (!preg_match('/[a-z]/', $password)) {
            $this->errores['password'] = 'La contraseña debe contener al menos 1 letra minúscula';
            return;
        }
        
        // Verificar números
        if (!preg_match('/[0-9]/', $password)) {
            $this->errores['password'] = 'La contraseña debe contener al menos 1 número';
            return;
        }
        
        // Verificar caracteres especiales
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{}|;:,.<>?]/', $password)) {
            $this->errores['password'] = 'La contraseña debe contener al menos 1 carácter especial (!@#$%^&* etc.)';
            return;
        }
        
        // Almacenar la contraseña sin sanitizar (se encriptará después)
        $this->datosSanitizados['password'] = $password;
    }
    
    /**
     * Validar contraseña para login
     * 
     * Reglas de validación:
     * - No puede estar vacía
     * 
     * @param string $password Contraseña a validar
     * @return void
     */
    private function validarPasswordLogin(string $password): void {
        // Verificar si está vacío
        if (empty($password)) {
            $this->errores['password'] = 'La contraseña no puede estar vacía';
            return;
        }
        
        // Almacenar la contraseña sin sanitizar (se verificará con hash)
        $this->datosSanitizados['password'] = $password;
    }
    
    /**
     * Validar confirmación de contraseña
     * 
     * Verifica que la contraseña y su confirmación coincidan.
     * 
     * @param string $confirmacion Contraseña de confirmación
     * @param string $password Contraseña original
     * @return void
     */
    private function validarPasswordConfirmacion(string $confirmacion, string $password): void {
        // Verificar si está vacía
        if (empty($confirmacion)) {
            $this->errores['confirm_password'] = 'La confirmación de contraseña no puede estar vacía';
            return;
        }
        
        // Verificar que coincidan
        if ($confirmacion !== $password) {
            $this->errores['confirm_password'] = 'Las contraseñas no coinciden';
            return;
        }
        
        // Almacenar la confirmación
        $this->datosSanitizados['confirm_password'] = $confirmacion;
    }
    
    /**
     * Sanitizar todos los datos del formulario
     * 
     * Aplica diferentes métodos de sanitización según el tipo de dato.
     * 
     * @param array $datos Array con los datos a sanitizar
     * @return array Array con datos sanitizados
     */
    private function sanitizarDatos(array $datos): array {
        $datosSanitizados = [];
        
        foreach ($datos as $campo => $valor) {
            if (is_string($valor)) {
                // Eliminar espacios en blanco al inicio y final
                $valor = trim($valor);
                
                // Convertir caracteres especiales a entidades HTML
                $valor = htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
                
                // Eliminar caracteres de control no permitidos
                $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $valor);
                
                $datosSanitizados[$campo] = $valor;
            } else {
                $datosSanitizados[$campo] = $valor;
            }
        }
        
        return $datosSanitizados;
    }
    
    /**
     * Sanitizar nombre de usuario
     * 
     * Convierte a minúsculas y normaliza espacios.
     * 
     * @param string $nombre Nombre a sanitizar
     * @return string Nombre sanitizado
     */
    private function sanitizarNombre(string $nombre): string {
        // Convertir a minúsculas
        $nombre = strtolower($nombre);
        
        // Normalizar espacios (múltiples espacios a uno solo)
        $nombre = preg_replace('/\s+/', ' ', $nombre);
        
        // Eliminar espacios al inicio y final
        $nombre = trim($nombre);
        
        return $nombre;
    }
    
    /**
     * Sanitizar email
     * 
     * Convierte a minúsculas y normaliza.
     * 
     * @param string $email Email a sanitizar
     * @return string Email sanitizado
     */
    private function sanitizarEmail(string $email): string {
        // Convertir a minúsculas
        $email = strtolower($email);
        
        // Normalizar puntos y otros caracteres
        $email = preg_replace('/\.{2,}/', '.', $email);
        
        return $email;
    }
    
    /**
     * Obtener los errores de validación
     * 
     * @return array Array con los errores de validación
     */
    public function getErrores(): array {
        return $this->errores;
    }
    
    /**
     * Obtener los datos sanitizados
     * 
     * @return array Array con los datos sanitizados
     */
    public function getDatosSanitizados(): array {
        return $this->datosSanitizados;
    }
    
    /**
     * Verificar si la validación fue exitosa
     * 
     * @return bool true si no hay errores, false si hay errores
     */
    public function esValido(): bool {
        return empty($this->errores);
    }
    
    /**
     * Obtener el primer error encontrado
     * 
     * @return string|null Mensaje del primer error o null si no hay errores
     */
    public function getPrimerError(): ?string {
        return empty($this->errores) ? null : reset($this->errores);
    }
    
    /**
     * Obtener errores por campo específico
     * 
     * @param string $campo Nombre del campo
     * @return string|null Error del campo o null si no hay error
     */
    public function getErrorPorCampo(string $campo): ?string {
        return $this->errores[$campo] ?? null;
    }
}

?>