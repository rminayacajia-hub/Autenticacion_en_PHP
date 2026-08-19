<?php
/**
 * Script de Cierre de Sesión Seguro
 * 
 * Este script maneja el cierre de sesión del usuario de forma segura,
 * realizando las siguientes acciones:
 * - Destruir la sesión actual
 * - Revocar el token "Recordarme" si existe
 * - Actualizar la auditoría de sesiones
 * - Redirigir al formulario de login
 * 
 * Seguridad:
 * - Limpieza completa de datos sensibles
 * - Auditoría de la acción
 * - Prevención de session fixation
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir clases necesarias
require_once __DIR__ . '/../src/BaseDatos/ConexionBD.php';
require_once __DIR__ . '/../src/Servicios/ServicioAutenticacion.php';
require_once __DIR__ . '/../src/Servicios/ServicioRecordame.php';

// Inicializar servicios
$servicioAutenticacion = new \App\Servicios\ServicioAutenticacion();
$servicioRecordame = new \App\Servicios\ServicioRecordame();

// Variables para el mensaje de confirmación
$mensaje = '';
$tipo = 'success';

// Verificar si el usuario está autenticado
if (!$servicioAutenticacion->estaAutenticado()) {
    // Si no está autenticado, redirigir al login
    header('Location: login.php');
    exit;
}

try {
    // Obtener datos del usuario antes de cerrar sesión
    $usuarioId = $_SESSION['usuario_id'] ?? null;
    $usuarioNombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
    
    // Cerrar sesión de forma segura
    $resultado = $servicioAutenticacion->cerrarSesion();
    
    if ($resultado['exito']) {
        $mensaje = 'Sesión cerrada correctamente';
        
        // Eliminar siempre la cookie real de "Recordarme"
        try {
            $servicioRecordame->eliminarCookie();
        } catch (\Exception $e) {
            error_log('Error al eliminar cookie recordame: ' . $e->getMessage());
        }
        
        // Redirigir al login después de un breve delay
        header('Refresh: 2; url=login.php');
    } else {
        $mensaje = $resultado['mensaje'] ?? 'Error al cerrar sesión';
        $tipo = 'error';
        
        // A pesar del error, intentar redirigir
        header('Refresh: 3; url=login.php');
    }
} catch (\Exception $e) {
    $mensaje = 'Error inesperado al cerrar sesión: ' . $e->getMessage();
    $tipo = 'error';
    
    // Registrar el error
    error_log('Error en cierre de sesión: ' . $e->getMessage());
    
    // Redirigir al login
    header('Refresh: 3; url=login.php');
}

// Título de la página
$titulo = 'Cerrando Sesión - Sistema de Autenticación';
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
        
        /* Animación de fade-in */
        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Animación de spinner */
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3b82f6;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full space-y-8">
        <!-- Contenedor principal -->
        <div class="text-center fade-in">
            <!-- Icono de carga -->
            <div class="mx-auto flex items-center justify-center h-16 w-16 bg-primary-100 rounded-full mb-6">
                <div class="spinner"></div>
            </div>
            
            <!-- Título -->
            <h2 class="text-3xl font-bold text-gray-900 mb-2">
                Cerrando Sesión
            </h2>
            
            <!-- Mensaje de estado -->
            <div class="mt-6">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center justify-center mb-4">
                        <?php if ($tipo === 'success'): ?>
                            <svg class="h-12 w-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        <?php else: ?>
                            <svg class="h-12 w-12 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        <?php endif; ?>
                    </div>
                    
                    <p class="text-lg text-gray-900 mb-2">
                        <?php echo htmlspecialchars($mensaje); ?>
                    </p>
                    
                    <p class="text-sm text-gray-600">
                        <?php if ($tipo === 'success'): ?>
                            Serás redirigido al formulario de inicio de sesión...
                        <?php else: ?>
                            Serás redirigido igualmente al formulario de inicio de sesión.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <!-- Detalles adicionales -->
            <div class="mt-6 space-y-2">
                <div class="flex items-center justify-center space-x-2 text-sm text-gray-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Cerrando sesión de <?php echo htmlspecialchars($usuarioNombre); ?></span>
                </div>
                
                <?php if ($tipo === 'success'): ?>
                    <div class="flex items-center justify-center space-x-2 text-sm text-green-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Todos tus datos han sido limpiados de forma segura</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Script para manejar la redirección -->
    <script>
        // Si hay un error, mostrar un mensaje adicional
        <?php if ($tipo === 'error'): ?>
            console.log('Advertencia: <?php echo addslashes($mensaje); ?>');
        <?php endif; ?>
        
        // Forzar redirección si no ocurre automáticamente
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 3000);
    </script>
</body>
</html>