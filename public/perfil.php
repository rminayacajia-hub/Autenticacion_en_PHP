<?php
/**
 * Página de Perfil del Usuario
 * 
 * Esta página permite al usuario ver y gestionar su información personal,
 * ver sus sesiones activas y realizar acciones de seguridad.
 * 
 * Características:
 * - Visualización de información del usuario
 * - Gestión de sesiones activas
 * - Opciones de seguridad
 * - Diseño minimalista y responsive
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir clases necesarias
require_once __DIR__ . '/../src/BaseDatos/ConexionBD.php';
require_once __DIR__ . '/../src/Servicios/ServicioAutenticacion.php';
require_once __DIR__ . '/../src/Servicios/ServicioSesion.php';
require_once __DIR__ . '/../src/Seguridad/ProteccionCSRF.php';

// Inicializar servicios
$servicioAutenticacion = new \App\Servicios\ServicioAutenticacion();
$servicioSesion = new \App\Servicios\ServicioSesion();
$proteccionCSRF = \App\Seguridad\ProteccionCSRF::getInstance();

// Verificar si el usuario está autenticado
if (!$servicioAutenticacion->estaAutenticado()) {
    header('Location: login.php');
    exit;
}

// Obtener datos del usuario actual
$usuario = $servicioAutenticacion->obtenerUsuarioActual();

// Obtener sesiones activas
$sesionesActivas = $servicioSesion->obtenerSesionesActivas();

// Variables para mensajes
$mensaje = '';
$tipo = '';

// Procesar acciones del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$proteccionCSRF->validarTokenPost('perfil_token')) {
            throw new \Exception('Token de seguridad inválido');
        }

        $accion = $_POST['accion'] ?? '';
        
        switch ($accion) {
            case 'revocar_actual':
                // Revocar solo la sesión actual
                $resultado = $servicioSesion->revocarSesionActual();
                if ($resultado['exito']) {
                    $mensaje = 'Sesión actual revocada. Debes iniciar sesión nuevamente.';
                    $tipo = 'success';
                    // Forzar cierre de sesión
                    session_destroy();
                    header('Refresh: 2; url=login.php');
                    exit;
                } else {
                    $mensaje = $resultado['mensaje'] ?? 'Error al revocar sesión';
                    $tipo = 'error';
                }
                break;
                
            case 'revocar_todas':
                // Revocar todas las sesiones
                $resultado = $servicioSesion->revocarTodasSesiones();
                if ($resultado['exito']) {
                    $mensaje = 'Todas las sesiones han sido revocadas. Debes iniciar sesión nuevamente.';
                    $tipo = 'success';
                    // Forzar cierre de sesión
                    session_destroy();
                    header('Refresh: 2; url=login.php');
                    exit;
                } else {
                    $mensaje = $resultado['mensaje'] ?? 'Error al revocar sesiones';
                    $tipo = 'error';
                }
                break;
                
            case 'revocar_otras':
                // Revocar otras sesiones (mantener la actual)
                $resultado = $servicioSesion->revocarOtrasSesiones();
                if ($resultado['exito']) {
                    $mensaje = 'Otras sesiones han sido revocadas por seguridad.';
                    $tipo = 'success';
                    // Actualizar la lista de sesiones
                    $sesionesActivas = $servicioSesion->obtenerSesionesActivas();
                } else {
                    $mensaje = $resultado['mensaje'] ?? 'Error al revocar otras sesiones';
                    $tipo = 'error';
                }
                break;
        }
    } catch (\Exception $e) {
        $mensaje = 'Error al procesar la acción: ' . $e->getMessage();
        $tipo = 'error';
    }
}

// Actualizar actividad de la sesión actual
$servicioSesion->actualizarActividad();

// Título de la página
$titulo = 'Mi Perfil - Sistema de Autenticación';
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
        
        /* Hover effects */
        .card-hover {
            transition: all 0.2s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        /* Botones con efectos */
        .btn-hover {
            transition: all 0.2s ease;
        }
        
        .btn-hover:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
    </style>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-8 w-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h1 class="text-xl font-semibold text-gray-900">Sistema de Autenticación</h1>
                        <p class="text-sm text-gray-500">Panel de Control</p>
                    </div>
                </div>
                
                <nav class="flex items-center space-x-4">
                    <span class="text-sm text-gray-700">
                        Bienvenido, <span class="font-medium text-gray-900"><?php echo htmlspecialchars($usuario['nombre']); ?></span>
                    </span>
                    <a href="index.php" class="text-sm text-primary-600 hover:text-primary-700 transition-colors">
                        Dashboard
                    </a>
                    <a href="cerrar_sesion.php" class="text-sm text-gray-600 hover:text-gray-900 transition-colors">
                        Cerrar Sesión
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Contenido principal -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Mensajes de alerta -->
        <?php if (!empty($mensaje)): ?>
            <div class="mb-6 <?php echo $tipo === 'success' ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'; ?> border rounded-lg p-4 fade-in">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <?php if ($tipo === 'success'): ?>
                            <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                        <?php else: ?>
                            <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium <?php echo $tipo === 'success' ? 'text-green-800' : 'text-red-800'; ?>">
                            <?php echo htmlspecialchars($mensaje); ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Información del usuario -->
        <div class="bg-white rounded-lg shadow-sm p-6 mb-8 card-hover">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Información de la Cuenta</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Datos Personales</h3>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Nombre Completo</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($usuario['nombre']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Email</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($usuario['email']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Fecha de Registro</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_creacion'])); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Estado</dt>
                            <dd class="mt-1">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Activa
                                </span>
                            </dd>
                        </div>
                    </dl>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Información de Seguridad</h3>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Contraseña</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <span class="text-green-600">●●●●●●●●</span>
                                <a href="#" class="ml-2 text-primary-600 hover:text-primary-700 text-sm">Cambiar</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Última Actividad</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?php echo date('d/m/Y H:i:s'); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Navegador</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?php echo $_SERVER['HTTP_USER_AGENT'] ? substr($_SERVER['HTTP_USER_AGENT'], 0, 50) . '...' : 'Desconocido'; ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">IP Actual</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?php echo $_SERVER['REMOTE_ADDR'] ?? 'Desconocida'; ?></dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Gestión de Sesiones -->
        <div class="bg-white rounded-lg shadow-sm p-6 card-hover">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Gestión de Sesiones</h2>
            
            <?php if (empty($sesionesActivas)): ?>
                <div class="text-center py-8">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No hay sesiones activas</h3>
                    <p class="mt-1 text-sm text-gray-500">Actualmente no hay otras sesiones activas en tu cuenta.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <!-- Sesión actual -->
                    <div class="border border-green-200 rounded-lg p-4 bg-green-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <svg class="h-5 w-5 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <div>
                                    <h4 class="text-sm font-medium text-green-800">Sesión Actual</h4>
                                    <p class="text-sm text-green-600">Esta es tu sesión activa actual</p>
                                </div>
                            </div>
                            <span class="text-xs text-green-600 bg-green-100 px-2 py-1 rounded">Activa</span>
                        </div>
                    </div>
                    
                    <!-- Otras sesiones -->
                    <?php foreach ($sesionesActivas as $sesion): ?>
                        <?php if ($sesion['id'] != session_id()): ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <svg class="h-5 w-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <div>
                                            <h4 class="text-sm font-medium text-gray-900">Sesión activa</h4>
                                            <p class="text-sm text-gray-600">
                                                <?php echo htmlspecialchars($sesion['ip_address'] ?? 'IP desconocida'); ?> -
                                                <?php echo date('d/m/Y H:i', strtotime($sesion['fecha_actividad'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded">Otra Sesión</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
                <!-- Acciones de seguridad -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Acciones de Seguridad</h3>
                    <form method="POST" class="space-y-3">
                        <?php echo $proteccionCSRF->generarCampoOculto('perfil_token'); ?>
                        <input type="hidden" name="accion" value="revocar_otras">
                        <button type="submit" class="w-full md:w-auto px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700 btn-hover">
                            Revocar Otras Sesiones
                        </button>
                    </form>
                    <form method="POST" class="mt-3">
                        <?php echo $proteccionCSRF->generarCampoOculto('perfil_token'); ?>
                        <input type="hidden" name="accion" value="revocar_todas">
                        <button type="submit" class="w-full md:w-auto px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 btn-hover">
                            Revocar Todas las Sesiones
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Acciones rápidas -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="index.php" class="flex items-center justify-center px-4 py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700 btn-hover">
                <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                </svg>
                Volver al Dashboard
            </a>
            
            <a href="sesiones.php" class="flex items-center justify-center px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 btn-hover">
                <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Ver Todas las Sesiones
            </a>
            
            <a href="cerrar_sesion.php" class="flex items-center justify-center px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 btn-hover">
                <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                Cerrar Sesión
            </a>
        </div>
    </main>
</body>
</html>