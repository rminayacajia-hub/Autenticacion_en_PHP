<?php
/**
 * Formulario de Inicio de Sesion
 * 
 * Esta pagina maneja tanto la visualizacion del formulario de login como el
 * procesamiento de los datos enviados.
 */

// Iniciar sesion si no esta iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir clases necesarias
require_once '../src/BaseDatos/ConexionBD.php';
require_once '../src/Servicios/ServicioAutenticacion.php';
require_once '../src/Servicios/ServicioRecordame.php';
require_once '../src/Seguridad/ProteccionCSRF.php';
require_once '../src/Validacion/ValidadorUsuario.php';

// Inicializar servicios
$servicioAutenticacion = new \App\Servicios\ServicioAutenticacion();
$servicioRecordame = new \App\Servicios\ServicioRecordame();
$proteccionCSRF = \App\Seguridad\ProteccionCSRF::getInstance();
$validadorUsuario = new \App\Validacion\ValidadorUsuario();

// Variables para el formulario
$errores = [];
$datos = [];
$exito = false;
$mensaje = '';

// Si el usuario ya esta autenticado, redirigir al dashboard
if ($servicioAutenticacion->estaAutenticado()) {
    header('Location: index.php');
    exit;
}

// Procesar formulario si se envia por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar token CSRF
        if (!$proteccionCSRF->validarTokenPost('login_token')) {
            throw new Exception('Token de seguridad invalido');
        }
        
        // Validar datos del formulario
        $validacion = $validadorUsuario->validarLogin($_POST);
        
        if (!$validacion['valido']) {
            $errores = $validacion['errores'];
            $datos = $validacion['datos'];
        } else {
            // Verificar si se activo "Recordarme"
            $recordame = isset($_POST['recordame']) && $_POST['recordame'] === 'on';
            
            // Intentar iniciar sesion
            $resultado = $servicioAutenticacion->iniciarSesion($validacion['datos'], $recordame);
            
            if ($resultado['exito']) {
                $exito = true;
                $mensaje = $resultado['mensaje'];
                
                // Redirigir al dashboard despues de un breve delay
                header('Refresh: 2; url=index.php');
            } else {
                $errores = $resultado['errores'];
                $datos = $validacion['datos'];
            }
        }
    } catch (Exception $e) {
        $errores['general'] = 'Error en el procesamiento del formulario: ' . $e->getMessage();
    }
} else {
    // Verificar si hay cookie "Recordarme" valida
    $servicioRecordame->verificarCookie();
}

// Titulo de la pagina
$titulo = 'Iniciar Sesion - Sistema de Autenticacion';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Configuracion personalizada de Tailwind -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a'
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Fuente Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Logo y titulo -->
        <div class="text-center">
            <div class="mx-auto h-12 w-12 bg-primary-600 rounded-full flex items-center justify-center">
                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
            </div>
            <h2 class="mt-6 text-3xl font-bold text-gray-900">Iniciar Sesion</h2>
            <p class="mt-2 text-sm text-gray-600">
                ¿No tienes una cuenta? 
                <a href="registro.php" class="font-medium text-primary-600 hover:text-primary-500">
                    Registrate ahora
                </a>
            </p>
        </div>

        <!-- Formulario de login -->
        <form class="mt-8 space-y-6" id="loginForm" method="POST" action="login.php">
            <!-- Token CSRF -->
            <?php echo $proteccionCSRF->generarCampoOculto('login_token'); ?>
            
            <!-- Campos del formulario -->
            <div class="space-y-4">
                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">
                        Email
                    </label>
                    <div class="mt-1 relative">
                        <input
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            required
                            class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-primary-500 focus:border-primary-500"
                            placeholder="tu@email.com"
                            value="<?php echo htmlspecialchars($datos['email'] ?? ''); ?>"
                        >
                    </div>
                    <?php if (isset($errores['email'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errores['email']; ?></p>
                    <?php endif; ?>
                </div>

                <!-- Contraseña -->
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">
                        Contraseña
                    </label>
                    <div class="mt-1 relative">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-primary-500 focus:border-primary-500"
                            placeholder="••••••••"
                        >
                        <button
                            type="button"
                            onclick="togglePassword('password', 'toggle-password')"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center"
                        >
                            <svg id="toggle-password" class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </button>
                    </div>
                    <?php if (isset($errores['password'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errores['password']; ?></p>
                    <?php endif; ?>
                </div>

                <!-- Recordarme -->
                <div class="flex items-center">
                    <input
                        id="recordame"
                        name="recordame"
                        type="checkbox"
                        class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                    >
                    <label for="recordame" class="ml-2 block text-sm text-gray-900">
                        Recordarme en este dispositivo
                    </label>
                </div>

                <!-- Mensajes de error -->
                <?php if (!empty($errores)): ?>
                    <div class="bg-red-50 border border-red-200 rounded-md p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">Error en el inicio de sesion</h3>
                                <div class="mt-2 text-sm text-red-700">
                                    <ul class="list-disc pl-5 space-y-1">
                                        <?php foreach ($errores as $error): ?>
                                            <li><?php echo htmlspecialchars($error); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Mensaje de exito -->
                <?php if ($exito): ?>
                    <div class="bg-green-50 border border-green-200 rounded-md p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-green-800"><?php echo $mensaje; ?></h3>
                                <p class="mt-1 text-sm text-green-700">Seras redirigido al panel de control...</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Boton de envio -->
            <div>
                <button
                    type="submit"
                    class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500"
                >
                    Iniciar Sesion
                </button>
            </div>

            <!-- Enlace de recuperacion de contraseña -->
            <div class="text-center">
                <a href="#" class="text-sm text-primary-600 hover:text-primary-500">
                    ¿Olvidaste tu contraseña?
                </a>
            </div>
        </form>
    </div>

    <!-- Script para mostrar/ocultar contraseña -->
    <script>
        function togglePassword(inputId, buttonId) {
            const input = document.getElementById(inputId);
            const button = document.getElementById(buttonId);
            
            if (input.type === 'password') {
                input.type = 'text';
                button.innerHTML = '<svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>';
            } else {
                input.type = 'password';
                button.innerHTML = '<svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>';
            }
        }
    </script>
</body>
</html>