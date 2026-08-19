# Guion explicado para principiantes

## Introducción

Puedes comenzar diciendo:

> Hola. En este video voy a explicar y demostrar un sistema de autenticación desarrollado en PHP 8. El sistema permite registrar usuarios, iniciar sesión, proteger páginas privadas, recordar el acceso, administrar sesiones activas y cerrar sesión de forma segura.

La aplicación funciona localmente con MAMP:

- Apache: `localhost:8080`.
- MySQL: `localhost:3306`.

## Cómo entender el proyecto

La idea principal es separar responsabilidades:

- Las páginas de `public/` reciben las acciones del usuario.
- Los servicios de `src/Servicios/` coordinan los procesos.
- Las clases de `src/Seguridad/` protegen contraseñas y formularios.
- El repositorio ejecuta consultas contra MySQL.

Puedes decir:

> La carpeta public representa la parte visible de la aplicación. La carpeta src contiene la lógica que decide qué debe ocurrir con los datos.

## Mapa rápido de archivos

### Páginas visibles

- `index.php`: redirige al login.
- `public/login.php`: permite iniciar sesión.
- `public/registro.php`: permite crear una cuenta.
- `public/index.php`: muestra el dashboard privado.
- `public/perfil.php`: muestra el perfil del usuario.
- `public/sesiones.php`: muestra y revoca sesiones activas.
- `public/cerrar_sesion.php`: cierra la sesión.

### Lógica interna

- `ServicioAutenticacion.php`: coordina registro, login y logout.
- `ServicioSesion.php`: crea y elimina sesiones activas.
- `ServicioRecordame.php`: gestiona la cookie Recordarme.
- `RepositorioUsuario.php`: ejecuta consultas SQL.
- `ValidadorUsuario.php`: valida los formularios.
- `EncriptadorClave.php`: crea y verifica hashes.
- `ProteccionCSRF.php`: protege formularios contra solicitudes externas.
- `conexion.php`: configura la conexión a MySQL.

## Explicación del registro

Abre `public/registro.php`.

Di lo siguiente:

> Este archivo muestra el formulario y recibe los datos enviados. Sin embargo, no hace todo el trabajo por sí solo. Delega cada responsabilidad a una clase especializada.

El recorrido es:

```text
El usuario completa el formulario
    ↓
public/registro.php recibe los datos
    ↓
ValidadorUsuario.php revisa los campos
    ↓
ServicioAutenticacion.php coordina el registro
    ↓
EncriptadorClave.php crea el hash
    ↓
RepositorioUsuario.php ejecuta el INSERT
    ↓
MySQL guarda el usuario
```

Explica los campos:

- El nombre debe tener un formato válido.
- El email debe tener formato correcto.
- La contraseña debe cumplir los requisitos.
- La confirmación debe coincidir.
- El token CSRF protege el formulario.

Después registra un usuario y muestra el resultado.

## Explicación de la contraseña

Abre `src/Seguridad/EncriptadorClave.php`.

Puedes decir:

> La contraseña original no se guarda en la base de datos. PHP crea un hash usando Argon2id cuando está disponible o Bcrypt como alternativa. En el login se verifica la contraseña utilizando el hash almacenado.

No muestres contraseñas reales en el video.

## Explicación del login

Abre `public/login.php`.

Di:

> En esta página el usuario introduce su email y contraseña. El sistema valida los datos, busca el usuario y compara la contraseña recibida con el hash almacenado.

El recorrido es:

```text
public/login.php
    ↓
ValidadorUsuario.php
    ↓
ServicioAutenticacion.php
    ↓
RepositorioUsuario.php busca el email
    ↓
EncriptadorClave.php verifica la contraseña
    ↓
ServicioSesion.php registra la sesión
    ↓
public/index.php muestra el dashboard
```

Muestra primero credenciales incorrectas y luego credenciales correctas.

## Explicación del dashboard y perfil

Abre `public/index.php`.

Puedes decir:

> Esta página es privada. Antes de mostrar el contenido, verifica que exista un usuario autenticado en la sesión PHP. Si no existe, redirige al login.

Después abre `public/perfil.php` y explica que allí se muestran los datos personales y las sesiones activas del usuario.

## Explicación de sesiones activas

Abre una ventana incógnito o un segundo perfil del navegador.

1. Inicia sesión con el mismo usuario.
2. Regresa al primer navegador.
3. Abre `public/sesiones.php`.

Di:

> Cada inicio de sesión crea un registro en la tabla sesiones_usuario. El sistema guarda información como el ID de sesión, la IP, el navegador y la fecha de actividad.

Después revoca una sesión y explica:

> Al revocar una sesión, se elimina de la base de datos. Esa sesión deja de estar autorizada para continuar usando el sistema.

## Explicación de Recordarme

Abre `src/Servicios/ServicioRecordame.php`.

Di:

> Recordarme utiliza una cookie para reconocer al usuario en una visita posterior. El sistema genera un selector y un validator. El validator no se guarda directamente en la base de datos; se almacena su hash SHA-256.

Demostración:

1. Cierra sesión.
2. Marca "Recordarme" en el login.
3. Inicia sesión.
4. Cierra la ventana sin pulsar logout.
5. Abre nuevamente el login.
6. Muestra la autenticación automática.

Explica las protecciones visibles:

- `HttpOnly`: JavaScript no puede leer la cookie.
- `SameSite=Strict`: reduce solicitudes cruzadas no autorizadas.
- Expiración: limita el tiempo de validez.

No muestres el valor completo del token.

## Explicación del logout

Abre `public/cerrar_sesion.php`.

Puedes decir:

> El logout elimina la sesión actual, elimina los registros relacionados en la base de datos, revoca los tokens Recordarme y elimina las cookies correspondientes.

Demostración:

1. Pulsa cerrar sesión.
2. Comprueba que vuelve al login.
3. Intenta abrir `public/index.php`.
4. Muestra que vuelve a ser redirigido al login.

## Frase para explicar CSRF

Si necesitas explicar CSRF de forma sencilla:

> CSRF es un ataque que intenta enviar formularios desde otro sitio. Para evitarlo, el sistema genera un token aleatorio, lo guarda en la sesión y exige que el formulario devuelva el mismo token.

El archivo encargado es:

`src/Seguridad/ProteccionCSRF.php`

## Frase para explicar PDO

> El repositorio utiliza PDO y consultas preparadas. Esto separa los datos de la consulta SQL y ayuda a prevenir inyección SQL.

El archivo principal es:

`src/Repositorios/RepositorioUsuario.php`

## Cierre sugerido

> Como resultado, el sistema cumple con el registro de usuarios, inicio de sesión, perfil protegido, funcionalidad Recordarme, gestión de sesiones activas y cierre seguro. Además, utiliza hash de contraseñas, protección CSRF, consultas preparadas y auditoría de acciones.

## Recomendaciones para grabar

- Habla despacio y explica una sola idea por vez.
- Muestra primero la pantalla y después el archivo que la controla.
- No leas archivos completos.
- Muestra solo las funciones importantes.
- Usa datos de prueba.
- Oculta contraseñas, tokens, cookies e información personal.
- Mantén abiertos VS Code y el navegador para cambiar entre explicación y demostración.
- Si ocurre un error, explica qué validación lo produjo en lugar de ocultarlo.
