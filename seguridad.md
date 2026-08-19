# Medidas de Seguridad Implementadas

## 1. Autenticación Segura

### Hash de Contraseñas
- **Algoritmo utilizado**: `PASSWORD_ARGON2ID` (disponible en PHP 8.2+)
- **Alternativa**: `PASSWORD_BCRYPT` si Argon2id no está disponible
- **Implementación**: `EncriptadorClave::crearHash()`
- **Verificación**: `EncriptadorClave::verificar()`
- **Por qué es seguro**: 
  - Argon2id es el algoritmo recomendado por OWASP para PHP 8
  - Incluye factor de trabajo, memoria y parámetros de tiempo ajustables
  - Resistente a ataques de fuerza bruta y GPU

### Prevención de Ataques de Fuerza Bruta
- **Implementación**: Límite de intentos fallidos en login
- **Mecanismo**: 
  - Si 5 intentos fallidos desde misma IP, bloquea temporalmente
  - Tiempo de bloqueo: 30 segundos
- **Por qué es necesario**: 
  - Previene ataques automatizados contra credenciales
  - Reduce riesgo de cuentas comprometidas por intentos masivos

## 2. Protección de Sesiones

### Regeneración de ID de Sesión
- **Método**: `session_regenerate_id(true)` al iniciar sesión
- **Propósito**: Previene "Session Fixation Attack"
- **Por qué es importante**: 
  - Evita que un atacante use el mismo ID de sesión
  - Cada login crea una sesión completamente nueva

### Almacenamiento Seguro de Sesiones en Base de Datos
- **Implementación**: `ServicioSesion`
- **Datos almacenados**:
  - IP address del cliente
  - User Agent (navegador/dispositivo)
  - Fecha de inicio y última actividad
  - Datos de sesión serializados
- **Por qué es seguro**: 
  - Permite revocar sesiones remotamente desde el panel de administración
  - Detecta accesos desde dispositivos desconocidos
  - Las sesiones no se almacenan en el servidor web (evita ataques local)

### Cookies de Sesión Seguras
- **Configuración en PHP**:
  ```php
  ini_set('session.cookie_httponly', 1);
  ini_set('session.cookie_secure', 1); // Solo con HTTPS
  ini_set('session.cookie_samesite', 'Strict');
  ini_set('session.use_strict_mode', 1);
  ```
- **Propósito**: 
  - `HttpOnly`: Previene acceso mediante JavaScript
  - `Secure`: Solo transmitida sobre HTTPS
  - `SameSite=Strict`: Prevenvita CSRF
  - `Strict Mode`: Evita fijación de sesiones

## 3. Funcionalidad "Recordarme" Segura

### Esquema Selector + Validator
- **Selector**: 16 bytes hex (almacenado en cookie y BD)
- **Validator**: 32 bytes hex (hash SHA-256 almacenado en BD)
- **Cookie generada**: `selector:validator`
- **Por qué es seguro**:
  - El selector es público, el validator está hash en BD
  - Atacante necesita tanto selector como validator válido
  - Previente "known-plaintext attacks"

### Expiración de Tokens
- **Duración**: 30 días desde creación
- **Renovación**: Cada uso se genera nuevo token (previene replay attacks)
- **Limpieza automática**: Tokens caducados se eliminan al verificar
- **Por qué es importante**: 
  - Limita ventana de tiempo para ataques
  - Evita acumulación de tokens inactivos

### Verificación Segura de Tokens
- **Método**: `hash_equals()` para comparar hashes
- **Propósito**: Previente ataques de timing
- **Implementación**: `ServicioRecordarme::verificarToken()`
- **Por qué es necesario**: 
  - `hash_equals()` es constante en tiempo (no revela información mediante tiempos)

## 4. Prevención de Ataques Comunes

### Prevención de SQL Injection
- **Método**: Consultas preparadas con PDO (`prepare` + `execute`)
- **Implementación**: `RepositorioUsuario` usa solo consultas parametrizadas
- **Ejemplo seguro**:
  ```php
  $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
  $stmt->execute(['email' => $email]);
  ```
- **Por qué es efectivo**: 
  - Los parámetros se separan de la consulta SQL
  - Evita inyección de código malicioso

### Prevención de Cross-Site Scripting (XSS)
- **Método**: Salida HTML con `htmlspecialchars()`
- **Implementación**: En todas las vistas al mostrar datos de usuario
- **Configuración**: `ENT_QUOTES` y UTF-8
  ```php
  echo htmlspecialchars($dato, ENT_QUOTES, 'UTF-8');
  ```
- **Por qué es necesario**: 
  - Convierte caracteres especiales a entidades HTML
  - Evita ejecución de código JavaScript en el navegador

### Prevención de Cross-Site Request Forgery (CSRF)
- **Método**: Tokens CSRF únicos por sesión
- **Implementación**: `ProteccionCSRF`
- **Flujo**:
  1. Generar token al iniciar sesión
  2. Almacenar en sesión y enviar en formulario
  3. Verificar token en cada POST request
- **Por qué es crucial**: 
  - Prevenvita acciones no autorizadas desde sitios maliciosos
  - Cada sesión tiene token único y no predecible

### Sanitización de Entradas
- **Implementación**: `ValidadorUsuario`
- **Métodos utilizados**:
  - `filter_var()` para email
  - `trim()` para espacios en blanco
  - `strlen()` para longitudes mínimas
- **Propósito**: 
  - Elimina datos potencialmente peligrosos
  - Normaliza formatos de entrada

## 5. Seguridad en Cierres de Sesión

### Destrucción Completa de Sesión
- **Pasos**:
  1. Limpiar array `$_SESSION`
  2. Eliminar cookie de sesión
  3. Destruir datos de sesión
  4. Regenerar nuevo ID de sesión
- **Implementación**: `cerrar_sesion.php`
- **Por qué es necesario**: 
  - Evita que datos de sesión persistan en el navegador
  - Previene reutilización de sesión comprometida

### Revocación de Tokens de Recordarme
- **Implementación**: Al cerrar sesión, se eliminan todos los tokens del usuario
- **Propósito**: 
  - Invalida todas las sesiones "Recordarme" activas
  - Obliga a autenticarse nuevamente incluso si tiene cookies guardadas

## 6. Seguridad en Contraseñas

### Requisitos de Fortaleza
- **Longitud mínima**: 8 caracteres
- **Complejidad requerida**:
  - Al menos 1 letra mayúscula
  - Al menos 1 número
  - Al menos 1 carácter especial (!@#$%^&*)
- **Validación**: `ValidadorUsuario::validarPassword()`
- **Por qué es importante**: 
  - Contraseñas débiles son fáciles de adivinar o crackear
  - Cumple con estándares de seguridad modernos

### Nunca Almacenar Contraseñas en Texto Plano
- **Implementación**: Solo se almacenan hashes en BD
- **Verificación**: Siempre con `password_verify()`
- **Por qué es crítico**: 
  - En caso de breach de BD, contraseñas no son directamente útiles
  - Cumple con regulaciones como GDPR y LGPD

## 7. Seguridad en Panel de Administración

### Verificación de Permisos
- **Implementación**: Middleware en `perfil.php` y `sesiones.php`
- **Propósito**: Solo usuarios autenticados pueden acceder
- **Por qué es necesario**: 
  - Protege información sensible del usuario
  - Evita acceso no autorizado a funcionalidades

### Revocación Selectiva de Sesiones
- **Implementación**: `ServicioSesion::revocarSesion()`
- **Funcionalidad**: 
  - Cerrar sesión en dispositivo actual
  - Cerrar sesión en todos los demás dispositivos
- **Por qué es útil**: 
  - Usuario puede detectar accesos no autorizados
  - Permite control remoto de dispositivos activos

## 8. Configuración del Servidor

### Parámetros de Seguridad en PHP
- **Configuración recomendada**:
  ```php
  // En php.ini o en el script de configuración
  session.use_strict_mode = 1
  session.cookie_httponly = 1
  session.cookie_secure = 1
  session.cookie_samesite = Strict
  expose_php = Off
  display_errors = Off
  log_errors = On
  error_reporting = E_ALL
  ```

### Configuración de MAMP para Producción
- **HTTPS**: Habilitar SSL/TLS
- **Firewall**: Configurar reglas de acceso
- **Actualizaciones**: Mantener PHP y MySQL actualizados
- **Backups**: Programar copias de seguridad regulares

## 9. Monitoreo y Auditoría

### Registro de Actividades
- **Implementación**: Registra en BD:
  - Inicios de sesión exitosos
  - Intentos fallidos
  - Cambios de contraseña
  - Cierres de sesión
- **Propósito**: 
  - Permite detectar patrones de comportamiento anómalos
  - Facilita auditoría en caso de incidentes

### Alertas por Actividad Sospechosa
- **Mecanismo**: 
  - Múltiples intentos fallidos desde misma IP
  - Inicios de sesión desde ubicaciones geográficas diferentes
  - Acceso desde dispositivos desconocidos
- **Implementación**: `ServicioSesion` puede extenderse para enviar alertas

---

## Pruebas de Seguridad Recomendadas

1. **OWASP ZAP**: Escaneo automatizado de vulnerabilidades
2. **Pruebas de penetración**: Simular ataques comunes
3. **Revisión de código**: Buscar posibles vulnerabilidades lógicas
4. **Pruebas de carga**: Verificar comportamiento bajo estrés
5. **Pruebas de usabilidad**: Asegurar que medidas de seguridad no afectan experiencia

---

## Referencias

- [OWASP PHP Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/PHP_Security_Cheat_Sheet.html)
- [PHP Manual: Password Hashing](https://www.php.net/manual/en/book.password.php)
- [OWASP Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)
- [OWASP CSRF Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)