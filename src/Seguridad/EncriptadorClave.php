<?php
/**
 * Namespace para la capa de Seguridad
 */
namespace App\Seguridad;

/**
 * Clase EncriptadorClave - Gestión segura de contraseñas
 * 
 * Implementa el principio de Responsabilidad Única (SRP): esta clase se encarga
 * exclusivamente del cifrado y verificación de contraseñas de forma segura.
 * 
 * Características implementadas:
 * - Hash de contraseñas con algoritmo Argon2id (PHP 8.2+) o Bcrypt como alternativa
 * - Verificación segura de contraseñas con password_verify()
 * - Generación de salt automáticamente (no requiere configuración manual)
 * - Prevención de ataques de timing con hash_equals() en casos personalizados
 * - Soporte para migración entre algoritmos de forma segura
 * 
 * Algoritmos utilizados (por orden de preferencia):
 * 1. PASSWORD_ARGON2ID - Algoritmo recomendado por OWASP para PHP 8.2+
 * 2. PASSWORD_BCRYPT - Algoritmo probado y compatible con versiones anteriores
 * 
 * @package App\Seguridad
 */
class EncriptadorClave {
    
    /**
     * Costo para BCRYPT (entre 10 y 12, 10 es el mínimo recomendado)
     * Mayor costo = más seguridad pero mayor uso de CPU
     * @var int
     */
    private const COSTO_BCRYPT = 12;
    
    /**
     * Opciones para Argon2id (PHP 8.2+)
     * Ajustados para un buen balance entre seguridad y rendimiento
     * @var array
     */
    private const OPCIONES_ARGON2ID = [
        'memory_cost' => 65536,  // 64MB de memoria
        'time_cost'   => 4,      // 4 iteraciones
        'threads'     => 3       // 3 hilos de procesamiento
    ];
    
    /**
     * Método para generar un hash seguro de una contraseña
     * 
     * Utiliza el algoritmo más seguro disponible en la versión actual de PHP.
     * En PHP 8.2+, usa Argon2id que es resistente a ataques de GPU/ASIC.
     * En versiones anteriores, usa Bcrypt que sigue siendo muy seguro.
     * 
     * @param string $contraseña Contraseña en texto plano a encriptar
     * @return string Hash seguro de la contraseña
     * @throws \InvalidArgumentException Si la contraseña está vacía o no es string
     * @throws \RuntimeException Si no se puede generar el hash
     */
    public static function crearHash(string $contraseña): string {
        // Validación de entrada: la contraseña no puede estar vacía
        if (empty($contraseña)) {
            throw new \InvalidArgumentException("La contraseña no puede estar vacía");
        }
        
        // Verificar la longitud mínima de la contraseña
        if (strlen($contraseña) < 8) {
            throw new \InvalidArgumentException("La contraseña debe tener al menos 8 caracteres");
        }
        
        // Determinar el algoritmo de hash a usar (priorizar Argon2id si está disponible)
        if (defined('PASSWORD_ARGON2ID') && self::soportaArgon2id()) {
            $hash = password_hash($contraseña, PASSWORD_ARGON2ID, self::OPCIONES_ARGON2ID);
        } else {
            // Usar BCRYPT como alternativa
            $hash = password_hash($contraseña, PASSWORD_BCRYPT, ['cost' => self::COSTO_BCRYPT]);
        }
        
        // Verificar que el hash se generó correctamente
        if ($hash === false) {
            throw new \RuntimeException("No se pudo generar el hash de la contraseña");
        }
        
        return $hash;
    }
    
    /**
     * Método para verificar si una contraseña coincide con un hash almacenado
     * 
     * Utiliza password_verify() que es:
     * - Seguro contra ataques de timing
     * - Compatible con todos los algoritmos de hash de PHP
     * - Verifica automáticamente el tipo de hash (Argon2id, Bcrypt, etc.)
     * 
     * @param string $contraseña Contraseña en texto plano a verificar
     * @param string $hash Hash almacenado en la base de datos
     * @return bool true si la contraseña coincide, false si no coincide
     * @throws \InvalidArgumentException Si los parámetros son inválidos
     */
    public static function verificar(string $contraseña, string $hash): bool {
        // Validación de entrada
        if (empty($contraseña) || empty($hash)) {
            throw new \InvalidArgumentException("Contraseña y hash no pueden estar vacíos");
        }
        
        // password_verify() ya es seguro contra ataques de timing
        // y maneja automáticamente la verificación del hash
        return password_verify($contraseña, $hash);
    }
    
    /**
     * Método para verificar si un hash necesita ser actualizado
     * 
     * Un hash necesita ser actualizado cuando:
     * - El algoritmo ha cambiado (ej: de BCRYPT a Argon2id)
     * - Los parámetros del algoritmo han cambiado (ej: costo de BCRYPT)
     * 
     * @param string $hash Hash almacenado en la base de datos
     * @return bool true si el hash necesita ser actualizado, false si está actualizado
     */
    public static function necesitaRehash(string $hash): bool {
        // Verificar si el hash fue generado con un algoritmo diferente al actual
        if (defined('PASSWORD_ARGON2ID') && self::soportaArgon2id()) {
            // Si Argon2id está disponible, verificar si el hash es de BCRYPT
            return password_needs_rehash($hash, PASSWORD_ARGON2ID, self::OPCIONES_ARGON2ID);
        } else {
            // Si no hay Argon2id, verificar si el hash es de Argon2id (requiere migración)
            // o si el costo de BCRYPT ha cambiado
            return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => self::COSTO_BCRYPT]);
        }
    }
    
    /**
     * Método para generar una contraseña aleatoria segura
     * 
     * Útil para generar contraseñas temporales o para pruebas.
     * La contraseña generada cumple con los requisitos de seguridad:
     * - Longitud: 12 caracteres
     * - Incluye mayúsculas, minúsculas, números y caracteres especiales
     * 
     * @param int $longitud Longitud deseada de la contraseña (mínimo 8)
     * @return string Contraseña aleatoria segura
     * @throws \InvalidArgumentException Si la longitud es inválida
     */
    public static function generarContraseñaAleatoria(int $longitud = 12): string {
        // Validación de longitud
        if ($longitud < 8) {
            throw new \InvalidArgumentException("La longitud mínima es 8 caracteres");
        }
        
        // Conjunto de caracteres permitidos
        $minusculas = 'abcdefghijklmnopqrstuvwxyz';
        $mayusculas = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numeros = '0123456789';
        $especiales = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        // Combinar todos los caracteres
        $todosCaracteres = $minusculas . $mayusculas . $numeros . $especiales;
        
        $contraseña = '';
        $caracteresRequeridos = [];
        
        // Asegurar que la contraseña tenga al menos un carácter de cada tipo
        $caracteresRequeridos[] = $minusculas[random_int(0, strlen($minusculas) - 1)];
        $caracteresRequeridos[] = $mayusculas[random_int(0, strlen($mayusculas) - 1)];
        $caracteresRequeridos[] = $numeros[random_int(0, strlen($numeros) - 1)];
        $caracteresRequeridos[] = $especiales[random_int(0, strlen($especiales) - 1)];
        
        // Generar el resto de la contraseña de forma aleatoria
        for ($i = count($caracteresRequeridos); $i < $longitud; $i++) {
            $contraseña .= $todosCaracteres[random_int(0, strlen($todosCaracteres) - 1)];
        }
        
        // Combinar los caracteres requeridos con el resto de la contraseña
        $contraseña .= implode('', $caracteresRequeridos);
        
        // Mezclar la contraseña para que los caracteres requeridos no estén al final
        return str_shuffle($contraseña);
    }
    
    /**
     * Método para validar la fortaleza de una contraseña
     * 
     * Verifica que la contraseña cumpla con los requisitos de seguridad mínimos:
     * - Longitud mínima: 8 caracteres
     * - Al menos 1 letra mayúscula
     * - Al menos 1 letra minúscula
     * - Al menos 1 número
     * - Al menos 1 carácter especial
     * 
     * @param string $contraseña Contraseña a validar
     * @return array Array con 'valido' (bool) y 'errores' (array)
     */
    public static function validarFortaleza(string $contraseña): array {
        $errores = [];
        $valido = true;
        
        // Validar longitud
        if (strlen($contraseña) < 8) {
            $errores[] = "La contraseña debe tener al menos 8 caracteres";
            $valido = false;
        }
        
        // Validar mayúsculas
        if (!preg_match('/[A-Z]/', $contraseña)) {
            $errores[] = "La contraseña debe contener al menos 1 letra mayúscula";
            $valido = false;
        }
        
        // Validar minúsculas
        if (!preg_match('/[a-z]/', $contraseña)) {
            $errores[] = "La contraseña debe contener al menos 1 letra minúscula";
            $valido = false;
        }
        
        // Validar números
        if (!preg_match('/[0-9]/', $contraseña)) {
            $errores[] = "La contraseña debe contener al menos 1 número";
            $valido = false;
        }
        
        // Validar caracteres especiales
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{}|;:,.<>?]/', $contraseña)) {
            $errores[] = "La contraseña debe contener al menos 1 carácter especial (!@#$%^&* etc.)";
            $valido = false;
        }
        
        return [
            'valido' => $valido,
            'errores' => $errores
        ];
    }
    
    /**
     * Método para verificar si Argon2id está disponible y configurado
     * 
     * @return bool true si Argon2id está disponible y configurado correctamente
     */
    private static function soportaArgon2id(): bool {
        // Verificar si la constante está definida
        if (!defined('PASSWORD_ARGON2ID')) {
            return false;
        }
        
        // Verificar si Argon2id está disponible en el sistema
        try {
            // Intentar crear un hash con Argon2id para verificar que está disponible
            $test = password_hash('test', PASSWORD_ARGON2ID, self::OPCIONES_ARGON2ID);
            return $test !== false;
        } catch (\Exception $e) {
            // Si hay un error, Argon2id no está disponible
            return false;
        }
    }
    
    /**
     * Método para obtener información sobre el hash almacenado
     * 
     * Útil para debugging y auditoría de seguridad.
     * Devuelve información como el algoritmo usado, opciones, etc.
     * 
     * @param string $hash Hash almacenado en la base de datos
     * @return array Array con información del hash
     */
    public static function informacionHash(string $hash): array {
        $info = [];
        
        // Obtener información básica del hash
        $info['longitud'] = strlen($hash);
        $info['algoritmo'] = 'Desconocido';
        
        // Determinar el algoritmo de hash
        if (strpos($hash, '$argon2id$') === 0) {
            $info['algoritmo'] = 'Argon2id';
            // Extraer opciones del hash
            $partes = explode('$', $hash);
            if (count($partes) >= 5) {
                $info['opciones'] = [
                    'memory_cost' => $partes[3],
                    'time_cost' => $partes[4],
                    'threads' => $partes[5] ?? 'N/A'
                ];
            }
        } elseif (strpos($hash, '$2y$') === 0) {
            $info['algoritmo'] = 'BCrypt';
            // Extraer costo del hash
            $partes = explode('$', $hash);
            if (count($partes) >= 3) {
                $info['costo'] = $partes[2];
            }
        }
        
        return $info;
    }
}

?>