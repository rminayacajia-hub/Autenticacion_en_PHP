## Orden de grabación

### 1. Presentación

Explica brevemente:

> Este proyecto es un sistema de autenticación completo en PHP 8. Permite registrar usuarios, iniciar sesión, proteger páginas privadas, recordar usuarios mediante cookies, gestionar sesiones activas y cerrar sesión de forma segura.

### 2. Estructura del proyecto

Muestra estas carpetas en VS Code:

```text
Autenticacion_en_PHP/
├── index.php
├── configuracion/
├── public/
├── src/
├── base_datos/
└── vistas/
```

Explica:

- `public/`: páginas que visita el usuario.
- `src/`: lógica interna del sistema.
- `configuracion/`: conexión con MySQL.
- `base_datos/`: tablas y scripts SQL.
- `vistas/`: componentes visuales.
- `index.php`: punto de entrada que redirige al login.

### 3. Acceso sin autenticación

1. Abre la URL principal.
2. Muestra que redirige a `public/login.php`.
3. Intenta abrir `public/index.php` sin iniciar sesión.
4. Intenta abrir `public/perfil.php` y `public/sesiones.php`.
5. Muestra que las páginas privadas redirigen al login.

### 4. Registro

1. Abre `public/registro.php`.
2. Muestra brevemente una validación fallida.
3. Completa el formulario correctamente.
4. Muestra el resultado del registro.
5. Explica el recorrido del código:

```text
public/registro.php
    -> src/Validacion/ValidadorUsuario.php
    -> src/Servicios/ServicioAutenticacion.php
    -> src/Seguridad/EncriptadorClave.php
    -> src/Repositorios/RepositorioUsuario.php
    -> MySQL
```

Explica que la contraseña se guarda como hash, no en texto plano.

### 5. Inicio de sesión

1. Abre `public/login.php`.
2. Prueba una contraseña incorrecta.
3. Prueba las credenciales correctas.
4. Muestra el dashboard en `public/index.php`.
5. Explica que se valida el usuario, se verifica el hash, se regenera el ID de sesión y se registra la sesión en la base de datos.

### 6. Perfil protegido

1. Abre `public/perfil.php` después del login.
2. Muestra los datos del usuario.
3. Explica que el archivo comprueba la autenticación antes de mostrar información.
4. Muestra las sesiones activas disponibles.

### 7. Sesiones activas

1. Abre una segunda sesión con otro perfil del navegador.
2. Inicia sesión con el mismo usuario.
3. Regresa al primer navegador.
4. Abre `public/sesiones.php`.
5. Muestra la sesión actual y la segunda sesión.
6. Revoca una sesión específica.
7. Explica que la sesión se elimina de la tabla `sesiones_usuario`.

### 8. Recordarme

1. Cierra la sesión.
2. Abre `public/login.php`.
3. Marca "Recordarme".
4. Inicia sesión.
5. Explica que se crea una cookie con selector y validator.
6. Explica que el validator se almacena como hash SHA-256 en la base de datos.
7. Cierra la ventana o elimina la sesión del navegador sin usar el botón de logout.
8. Vuelve a abrir el login y demuestra la autenticación automática.

No expongas el valor completo de la cookie en la grabación.

### 9. Cierre de sesión

1. Usa la opción de cerrar sesión.
2. Muestra la redirección al login.
3. Intenta abrir `public/index.php` nuevamente.
4. Explica que se destruye la sesión PHP, se elimina la sesión de la base de datos y se revocan los tokens de Recordarme.

## Archivos clave para mostrar

| Archivo | Función |
|---|---|
| `index.php` | Redirección inicial |
| `public/registro.php` | Formulario y proceso de registro |
| `public/login.php` | Formulario y proceso de login |
| `public/index.php` | Dashboard protegido |
| `public/perfil.php` | Perfil del usuario |
| `public/sesiones.php` | Sesiones activas y revocación |
| `public/cerrar_sesion.php` | Cierre de sesión |
| `src/Servicios/ServicioAutenticacion.php` | Coordina registro, login y logout |
| `src/Servicios/ServicioSesion.php` | Gestiona sesiones activas |
| `src/Servicios/ServicioRecordame.php` | Gestiona cookies Recordarme |
| `src/Repositorios/RepositorioUsuario.php` | Ejecuta consultas SQL |
| `src/Seguridad/EncriptadorClave.php` | Hash y verificación de contraseñas |
| `src/Seguridad/ProteccionCSRF.php` | Protección de formularios |
| `src/Validacion/ValidadorUsuario.php` | Validación de entradas |
| `configuracion/conexion.php` | Conexión a MySQL |
| `script_completo_mysql.sql` | Estructura de la base de datos |

## Verificación antes de grabar

Ejecuta en PowerShell desde la raíz del proyecto:

```powershell
$php = 'C:\MAMP\bin\php\php8.3.1\php.exe'
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object { & $php -l $_.FullName }
```

Confirma que existan estas tablas:

- `usuarios`
- `sesiones_usuario`
- `tokens_recordame`
- `auditoria_sesiones`

## Cierre del video

Finaliza indicando que el proyecto implementa los seis requisitos solicitados y que la demostración se realizó en MAMP usando Apache en `8080` y MySQL en `3306`.
