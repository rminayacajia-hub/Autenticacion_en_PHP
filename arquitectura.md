# Arquitectura del Sistema de Autenticación

## Visión General

Este proyecto sigue una arquitectura limpia y modular basada en principios SOLID, especialmente en el **Principio de Responsabilidad Única (SRP)**. La separación de responsabilidades permite un código mantenible, testable y seguro.

---

## Principios Aplicados

### 1. Single Responsibility Principle (SRP)

Cada clase tiene una única responsabilidad bien definida:

| Clase | Responsabilidad | Por qué es importante |
|-------|----------------|----------------------|
| `ConexionBD` | Gestiona la conexión a la base de datos | Si cambia el motor de BD, solo esta clase se modifica |
| `ValidadorUsuario` | Valida datos de formularios | La lógica de validación está aislada y reutilizable |
| `EncriptadorClave` | Maneja hash y verificación de contraseñas | Si cambia el algoritmo de cifrado, solo esta clase se afecta |
| `ProteccionCSRF` | Genera y valida tokens anti-CSRF | La protección CSRF está centralizada y consistente |
| `RepositorioUsuario` | Ejecuta operaciones CRUD en la BD | Separación clara entre lógica de negocio y acceso a datos |
| `ServicioSesion` | Gestiona sesiones activas en BD | Permite listar y revocar sesiones remotamente |
| `ServicioRecordarme` | Maneja cookies de "Recordarme" | La lógica de cookies está encapsulada y segura |
| `ServicioAutenticacion` | Coordina el flujo de autenticación | Centraliza la lógica de negocio de login/registro |

### 2. Separation of Concerns

- **Capa de Presentación**: Vistas HTML y controladores (`public/`)
- **Capa de Lógica de Negocio**: Servicios (`src/Servicios/`)
- **Capa de Acceso a Datos**: Repositorios (`src/Repositorios/`)
- **Capa de Modelo**: Entidades (`src/Modelos/`)
- **Capa de Utilidades**: Seguridad y Validación (`src/Seguridad/`, `src/Validacion/`)

### 3. Inyección de Dependencias

Las clases dependen de abstracciones (interfaces) en lugar de implementaciones concretas, lo que facilita:

- **Cambio de implementación**: Por ejemplo, cambiar el gestor de sesiones
- **Pruebas unitarias**: Se pueden usar mocks en lugar de dependencias reales
- **Desacoplamiento**: Las clases no dependen directamente unas de otras

---

## Estructura de Carpetas Detallada

### `configuracion/`
- **`conexion.php`**: Configuración inicial de parámetros de conexión a MAMP
- **Propósito**: Centraliza datos sensibles como host, usuario, contraseña

### `base_datos/`
- **`esquema.sql`**: Script completo para crear tablas en MySQL/MariaDB
- **Propósito**: Facilita la replicación del entorno de desarrollo

### `src/`
Carpeta principal con la lógica del aplicativo.

#### `src/BaseDatos/`
- **`ConexionBD.php`**: Singleton para obtener conexión PDO segura
  - Implementa UTF-8 para soporte de caracteres especiales
  - Maneja errores de conexión de forma controlada

#### `src/Modelos/`
- **`Usuario.php`**: Entidad con propiedades tipadas
  - Representa un usuario del sistema
  - Validación básica de datos en el constructor

#### `src/Repositorios/`
- **`RepositorioUsuario.php`**: Métodos CRUD puros
  - Solo contiene SQL preparado y operaciones de BD
  - No contiene lógica de negocio

#### `src/Servicios/`
- **`ServicioAutenticacion.php`**: Flujo completo de autenticación
  - Coordina validación, repositorio y sesiones
  - Implementa patrón Command para acciones complejas

- **`ServicioRecordarme.php`**: Gestión de cookies seguras
  - Implementa el patrón Selector + Validator
  - Genera tokens SHA-256 para verificación segura

- **`ServicioSesion.php`**: Control de sesiones en BD
  - Permite listar y revocar sesiones remotas
  - Registra IP y User Agent para seguridad

#### `src/Seguridad/`
- **`ProteccionCSRF.php`**: Prevención de ataques CSRF
  - Genera tokens únicos por sesión
  - Usa `hash_equals()` para comparación segura

- **`EncriptadorClave.php`**: Cifrado de contraseñas
  - Utiliza `password_hash()` con Argon2id
  - Verificación segura con `password_verify()`

#### `src/Validacion/`
- **`ValidadorUsuario.php`**: Reglas de validación
  - Verifica formato de email
  - Valida fuerza de contraseña
  - Sanitiza entradas para prevenir XSS

### `public/`
Punto de entrada y vistas del sistema.

- **`index.php`**: Enrutador básico y página principal
- **`login.php`**: Vista y controlador de inicio de sesión
- **`registro.php`**: Vista y controlador de registro
- **`perfil.php`**: Vista de perfil con gestión de sesiones
- **`sesiones.php`**: Panel de administración de sesiones
- **`eliminar_cuenta.php`**: Confirmación y eliminación de cuenta
- **`cerrar_sesion.php`**: Proceso de cierre de sesión

### `vistas/`
Plantillas reutilizables y componentes.

- **`plantillas/cabecera.php`**: HTML con Tailwind CSS
- **`plantillas/pie.php`**: Cierre de HTML
- **`componentes/alertas.php`**: Componente para mensajes flash

---

## Flujo de Datos

### Registro de Usuario
1. **Vista**: `registro.php` muestra formulario
2. **Validación**: `ValidadorUsuario` verifica datos
3. **Hash**: `EncriptadorClave` crea hash de contraseña
4. **Persistencia**: `RepositorioUsuario` guarda en BD
5. **Sesión**: `ServicioAutenticacion` inicia sesión

### Inicio de Sesión
1. **Vista**: `login.php` muestra formulario
2. **Verificación**: `ServicioAutenticacion` valida credenciales
3. **Sesión**: `ServicioSesion` registra sesión en BD
4. **Cookie**: Si activa "Recordarme", `ServicioRecordarme` crea token

### Perfil de Usuario
1. **Autenticación**: `ServicioAutenticacion` verifica sesión activa
2. **Datos**: `RepositorioUsuario` obtiene información del usuario
3. **Sesiones**: `ServicioSesion` lista sesiones activas
4. **Vista**: `perfil.php` muestra información y opciones

---

## Patrones de Diseño Utilizados

### 1. Singleton
- **`ConexionBD`**: Garantiza una única instancia de conexión a BD

### 2. Repository
- **`RepositorioUsuario`**: Encapsula acceso a datos, separándolo de la lógica de negocio

### 3. Service Layer
- **Servicios**: Centralizan la lógica de negocio y coordinan múltiples componentes

### 4. Command Pattern
- **ServicioAutenticacion**: Ejecuta acciones complejas (login, registro) de forma controlada

---

## Ventajas de esta Arquitectura

1. **Mantenibilidad**: Cada clase tiene una responsabilidad clara
2. **Testabilidad**: Las clases son fácilmente mockeables para pruebas unitarias
3. **Seguridad**: Medidas de seguridad implementadas en capas específicas
4. **Extensibilidad**: Nuevo funcionalidad se añade sin modificar código existente
5. **Reutilización**: Componentes se pueden usar en otros proyectos
6. **Legibilidad**: Código estructurado y bien documentado en español

---

## Posibles Extensiones Futuras

- **OAuth 2.0**: Integración con proveedores externos (Google, GitHub)
- **Restablecimiento de contraseña**: Sistema de recuperación por email
- **Roles y permisos**: Sistema de control de acceso basado en roles
- **API REST**: Crear endpoints para aplicaciones móviles
- **Pruebas unitarias**: Implementar PHPUnit para verificar funcionalidad
- **Docker**: Contenedorización del entorno de desarrollo