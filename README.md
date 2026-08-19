# Sistema de Autenticación en PHP

## Descripción
Un sistema completo de autenticación en PHP 8 con seguridad avanzada, siguiendo principios SOLID y diseño minimalista profesional.

## Características
- ✅ Autenticación segura con hash de contraseñas (Argon2id/Bcrypt)
- ✅ Gestión de sesiones activas con auditoría
- ✅ Funcionalidad "Recordarme" con tokens seguros
- ✅ Protección CSRF completa
- ✅ Validación de datos robusta
- ✅ Diseño minimalista con Tailwind CSS
- ✅ Responsive y accesible
- ✅ Gestión de sesiones detallada
- ✅ Auditoría completa de actividades

## Estructura del Proyecto
```
C:\MAMP\htdocs\Autenticacion_en_PHP\
├── base_datos/                    # Esquemas y scripts de base de datos
├── configuracion/                 # Configuración del sistema
│   └── conexion.php              # Configuración de conexión a BD
├── public/                        # Páginas públicas (controladores)
│   ├── index.html                # Página raíz con redirección
│   ├── index.php                 # Dashboard principal
│   ├── login.php                  # Formulario de inicio de sesión
│   ├── registro.php               # Formulario de registro
│   ├── perfil.php                 # Panel de perfil del usuario
│   ├── sesiones.php               # Gestión de sesiones activas
│   └── cerrar_sesion.php          # Cierre de sesión seguro
├── src/                          # Código fuente
│   ├── BaseDatos/                # Capa de acceso a datos
│   │   └── ConexionBD.php         # Conexión PDO singleton
│   ├── Repositorios/             # Repositorios de datos
│   │   └── RepositorioUsuario.php # CRUD de usuarios y sesiones
│   ├── Seguridad/                # Componentes de seguridad
│   │   ├── EncriptadorClave.php   # Hash seguro de contraseñas
│   │   └── ProteccionCSRF.php    # Protección CSRF
│   ├── Servicios/                # Lógica de negocio
│   │   ├── ServicioAutenticacion.php # Autenticación y registro
│   │   ├── ServicioRecordame.php     # Gestión de "Recordarme"
│   │   └── ServicioSesion.php       # Gestión de sesiones
│   └── Validacion/               # Validación de datos
│       └── ValidadorUsuario.php   # Validación de formularios
├── vistas/                       # Vista y componentes
│   ├── componentes/
│   │   └── alertas.php           # Sistema de mensajes
│   └── plantillas/
│       ├── cabecera.php          # Plantilla de encabezado
│       └── pie.php              # Plantilla de pie de página
├── prueba_sistema.php            # Script de prueba del sistema
└── README.md                     # Este archivo
```

## Requisitos
- PHP 8.0 o superior
- Base de datos MySQL/MariaDB
- Servidor web (MAMP/WAMP/XAMPP)
- Extensiones PHP: PDO, OpenSSL, Session

## Instalación

### 1. Configurar Base de Datos
1. Inicia MAMP
2. Crea una base de datos llamada `Autenticacion_PHP`
3. Importa el script: `script_completo_mysql.sql`

### 2. Configuración de Conexión
Edita `configuracion/conexion.php` con tus datos de conexión:
```php
define('DB_HOST', 'localhost');
define('DB_PORT', 3306); // Puerto MySQL de MAMP; 8080 es el puerto HTTP
define('DB_USER', 'root');
define('DB_PASS', 'root');  // Cambiar según tu configuración MAMP
define('DB_NAME', 'Autenticacion_PHP');
```

### 3. Probar el Sistema
Abre en tu navegador: `http://localhost:8080/Autenticacion_en_PHP/public/login.php`

Si todos los tests están en verde, el sistema está listo.

## Uso

### Acceso al Sistema
- Página principal: `http://localhost:8080/Autenticacion_en_PHP/`
- Login: `http://localhost:8080/Autenticacion_en_PHP/public/login.php`
- Registro: `http://localhost:8080/Autenticacion_en_PHP/public/registro.php`

### Flujo de Usuario
1. **Registro**: Nuevo usuario crea cuenta con validación completa
2. **Login**: Inicia sesión con "Recordarme" opcional
3. **Dashboard**: Vista principal con información y acciones rápidas
4. **Perfil**: Gestiona información personal y sesiones activas
5. **Sesiones**: Control detallado de todas las sesiones activas
6. **Cierre**: Salida segura con limpieza de datos

## Seguridad Implementada

### Autenticación
- Hash seguro de contraseñas con Argon2id/Bcrypt
- Validación de datos de entrada
- Prevención de SQL Injection
- Sanitización de datos

### Sesiones
- Gestión segura de sesiones en base de datos
- Auditoría completa de actividades
- Prevención de session fixation
- Revocación remota de sesiones

### Protección
- CSRF protection completa
- "Recordarme" con tokens selector/validator
- Detección de accesos no autorizados
- Limpieza automática de sesiones inactivas

## Diseño
- Minimalista y profesional con Tailwind CSS
- Responsive y accesible
- Animaciones suaves
- Feedback visual claro

## Pruebas
El sistema incluye un script de prueba (`prueba_sistema.php`) que verifica:
- Conexión a la base de datos
- Existencia de tablas
- Componentes principales
- Funcionalidad de hash
- Archivos requeridos

## Soporte
Para soporte o preguntas, revisa la documentación en los archivos:
- `arquitectura.md` - Arquitectura del sistema
- `seguridad.md` - Detalles de seguridad
- `esquema_base_datos.md` - Esquema de la base de datos

## Licencia
Este proyecto es para uso educativo y de aprendizaje.