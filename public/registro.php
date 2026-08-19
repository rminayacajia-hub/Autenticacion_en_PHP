<?php
/**
 * Formulario de Registro de Usuarios
 * 
 * Esta página maneja tanto la visualización del formulario de registro como el
 * procesamiento de los datos enviados.
 * 
 * Características:
 * - Validación completa de datos del formulario
 * - Verificación de disponibilidad de email
 * - Creación segura de usuario con hash de contraseña
 * - Protección CSRF
 * - Manejo de errores y mensajes de éxito
 * - Diseño minimalista y responsive
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir clases necesarias
require_once __DIR__ . '/../src/BaseDatos/ConexionBD.php';
require_once __DIR__ . '/../src/Servicios/ServicioAutenticacion.php';
require_once __DIR__ . '/../src/Seguridad/ProteccionCSRF.php';
require_once __DIR__ . '/../src/Validacion/ValidadorUsuario.php';

// Inicializar servicios
$servicioAutenticacion = new \App\Servicios\ServicioAutenticacion();
$proteccionCSRF = \App\Seguridad\ProteccionCSRF::getInstance();
$validadorUsuario = new \App\Validacion\ValidadorUsuario();

// Variables para el formulario
$errores = [];
$datos = [];
$exito = false;
$mensaje = '';

// Si el usuario ya está autenticado, redirigir al dashboard
if ($servicioAutenticacion->estaAutenticado()) {
    header('Location: index.php');
    exit;
}

// Procesar formulario si se envía por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar token CSRF
        if (!$proteccionCSRF->validarTokenPost('registro_token')) {
            throw new \Exception('Token de seguridad inválido');
        }
        
        // Validar datos del formulario
        $validacion = $validadorUsuario->validarRegistro($_POST);
        
        if (!$validacion['valido']) {
            $errores = $validacion['errores'];
            $datos = $validacion['datos'];
        } else {
            // Verificar si el email ya existe
            if ($servicioAutenticacion->emailExiste($validacion['datos']['email'])) {
                $errores['email'] = 'Este email ya está registrado en el sistema';
                $datos = $validacion['datos'];
            } else {
                // Registrar el nuevo usuario
                $resultado = $servicioAutenticacion->registrarUsuario($validacion['datos']);
                
                if ($resultado['exito']) {
                    $exito = true;
                    $mensaje = $resultado['mensaje'];
                    
                    // Limpiar datos del formulario
                    $datos = [];
                    
                    // Redirigir al login después de un breve delay
                    header('Refresh: 3; url=login.php');
                } else {
                    $errores = $resultado['errores'];
                    $datos = $validacion['datos'];
                }
            }
        }
    } catch (\Exception $e) {
        $errores['general'] = 'Error en el procesamiento del formulario: ' . $e->getMessage();
    }
}

// Título de la página
$titulo = 'Registrarse - Sistema de Autenticación';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Configuración personalizada de Tailwind -->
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
        
        /* Animaciones suaves */
        .fade-in {
            animation: fadeIn 0.3s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Estilo para inputs con focus */
        .input-focus {
            transition: all 0.2s ease;
        }
        
        .input-focus:focus {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        /* Indicador de fortaleza de contraseña */
        .password-strength {
            height: 4px;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
        
        .strength-weak { background-color: #ef4444; width: 33%; }
        .strength-medium { background-color: #f59e0b; width: 66%; }
        .strength-strong { background-color: #10b981; width: 100%; }
    </style>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Logo y título -->
        <div class="text-center">
            <div class="mx-auto h-12 w-12 bg-primary-600 rounded-full flex items-center justify-center">
                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                </svg>
            </div>
            <h2 class="mt-6 text-3xl font-bold text-gray-900">Crear Cuenta</h2>
            <p class="mt-2 text-sm text-gray-600">
                ¿Ya tienes una cuenta? 
                <a href="login.php" class="font-medium text-primary-600 hover:text-primary-500">
                    Inicia sesión
                </a>
            </p>
        </div>

        <!-- Formulario de registro -->
        <form class="mt-8 space-y-6 validate-on-submit" id="registroForm" method="POST" action="registro.php">
            <!-- Token CSRF -->
            <?php echo $proteccionCSRF->generarCampoOculto('registro_token'); ?>
            
            <!-- Campos del formulario -->
            <div class="space-y-4">
                <!-- Nombre completo -->
                <div>
                    <label for="nombre" class="block text-sm font-medium text-gray-700">
                        Nombre Completo
                    </label>
                    <div class="mt-1">
                        <input
                            id="nombre"
                            name="nombre"
                            type="text"
                            autocomplete="name"
                            required
                            class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-primary-500 focus:border-primary-500 input-focus"
                            placeholder="Juan Pérez"
                            value="<?php echo htmlspecialchars($datos['nombre'] ?? ''); ?>"
                        >
                    </div>
                    <?php if (isset($errores['nombre'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errores['nombre']; ?></p>
                    <?php endif; ?>
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">
                        Email
                    </label>
                    <div class="mt-1">
                        <input
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            required
                            class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-primary-500 focus:border-primary-500 input-focus"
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
                    <div class="mt-1">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-primary-500 focus:border-primary-500 input-focus"
                            placeholder="••••••••"
                        >
                        <div class="mt-2">
                            <div class="password-strength bg-gray-200" id="password-strength"></div>
                            <p class="mt-1 text-xs text-gray-500">
                                <span id="password-strength-text">Mínimo 8 caracteres</span>
                            </p>
                        </div>
                    </div>
                    <?php if (isset($errores['password'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errores['password']; ?></p>
                    <?php endif; ?>
                </div>

                <!-- Confirmar contraseña -->
                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">
                        Confirmar Contraseña
                    </label>
                    <div class="mt-1">
                        <input
                            id="confirm_password"
                            name="confirm_password"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-primary-500 focus:border-primary-500 input-focus"
                            placeholder="••••••••"
                        >
                    </div>
                    <?php if (isset($errores['confirm_password'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errores['confirm_password']; ?></p>
                    <?php endif; ?>
                </div>

                <!-- Términos y condiciones -->
                <div class="flex items-start">
                    <div class="flex items-center h-5">
                        <input
                            id="terminos"
                            name="terminos"
                            type="checkbox"
                            required
                            class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                        >
                    </div>
                    <div class="ml-3 text-sm">
                        <label for="terminos" class="text-gray-600">
                            Acepto los 
                            <a href="#" class="text-primary-600 hover:text-primary-500">términos y condiciones</a>
                            y la 
                            <a href="#" class="text-primary-600 hover:text-primary-500">política de privacidad</a>
                        </label>
                    </div>
                </div>
                <?php if (isset($errores['terminos'])): ?>
                    <p class="text-sm text-red-600"><?php echo $errores['terminos']; ?></p>
                <?php endif; ?>

                <!-- Mensajes de error -->
                <?php if (!empty($errores)): ?>
                    <div class="bg-red-50 border border-red-200 rounded-md p-4 fade-in">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">Error en el registro</h3>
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

                <!-- Mensaje de éxito -->
                <?php if ($exito): ?>
                    <div class="bg-green-50 border border-green-200 rounded-md p-4 fade-in">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-green-800"><?php echo $mensaje; ?></h3>
                                <p class="mt-1 text-sm text-green-700">Serás redirigido al formulario de inicio de sesión...</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Botón de envío -->
            <div>
                <button
                    type="submit"
                    class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 btn-hover"
                >
                    Crear Cuenta
                </button>
            </div>
        </form>
    </div>

    <!-- Script para funcionalidades del formulario -->
    <script>
        // Función para mostrar/ocultar contraseña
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

        // Función para evaluar fortaleza de contraseña
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('password-strength');
            const strengthText = document.getElementById('password-strength-text');
            
            let strength = 0;
            
            // Longitud mínima
            if (password.length >= 8) strength++;
            
            // Letras mayúsculas
            if (/[A-Z]/.test(password)) strength++;
            
            // Letras minúsculas
            if (/[a-z]/.test(password)) strength++;
            
            // Números
            if (/[0-9]/.test(password)) strength++;
            
            // Caracteres especiales
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Actualizar barra de fortaleza
            strengthBar.className = 'password-strength bg-gray-200';
            
            if (strength <= 2) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Contraseña débil';
                strengthText.className = 'text-xs text-red-600';
            } else if (strength <= 4) {
                strengthBar.classList.add('strength-medium');
                strengthText.textContent = 'Contraseña media';
                strengthText.className = 'text-xs text-yellow-600';
            } else {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = 'Contraseña fuerte';
                strengthText.className = 'text-xs text-green-600';
            }
        }

        // Validación de coincidencia de contraseñas
        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const confirmField = document.getElementById('confirm_password');
            
            if (confirmPassword && password !== confirmPassword) {
                confirmField.classList.add('border-red-500');
                confirmField.classList.remove('border-green-500');
            } else if (confirmPassword) {
                confirmField.classList.remove('border-red-500');
                confirmField.classList.add('border-green-500');
            }
        }

        // Inicializar validaciones cuando el DOM esté cargado
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            // Validar fortaleza de contraseña en tiempo real
            passwordInput.addEventListener('input', function() {
                checkPasswordStrength(this.value);
                validatePasswordMatch();
            });
            
            // Validar coincidencia de contraseñas
            confirmPasswordInput.addEventListener('input', validatePasswordMatch);
        });
    </script>
</body>
</html>