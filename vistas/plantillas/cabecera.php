<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Autenticación Seguro</title>
    
    <!-- Tailwind CSS CDN para diseño minimalista y moderno -->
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
                        },
                        success: {
                            500: '#10b981',
                            600: '#059669'
                        },
                        error: {
                            500: '#ef4444',
                            600: '#dc2626'
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif']
                    }
                }
            }
        }
    </script>
    
    <!-- Fuente Inter para tipografía profesional -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Estilos personalizados para animaciones suaves -->
    <style>
        /* Animaciones suaves para mejor UX */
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
        
        /* Estilo para botones con hover */
        .btn-hover {
            transition: all 0.2s ease;
        }
        
        .btn-hover:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        /* Estilo para cards minimalistas */
        .card-shadow {
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            transition: box-shadow 0.2s ease;
        }
        
        .card-shadow:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        /* Scrollbar personalizada */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <!-- Contenedor principal -->
    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="bg-white shadow-sm border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <!-- Logo y título -->
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-8 w-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h1 class="text-xl font-semibold text-gray-900">Sistema de Autenticación</h1>
                            <p class="text-sm text-gray-500">Seguro y Minimalista</p>
                        </div>
                    </div>
                    
                    <!-- Navegación -->
                    <nav class="flex space-x-4">
                        <?php if (isset($_SESSION['usuario_id'])): ?>
                            <!-- Usuario autenticado -->
                            <div class="flex items-center space-x-4">
                                <span class="text-sm text-gray-700">
                                    Bienvenido, <span class="font-medium text-gray-900"><?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario'); ?></span>
                                </span>
                                <a href="perfil.php" class="text-sm text-primary-600 hover:text-primary-700 transition-colors">
                                    Perfil
                                </a>
                                <a href="cerrar_sesion.php" class="text-sm text-gray-600 hover:text-gray-900 transition-colors">
                                    Cerrar Sesión
                                </a>
                            </div>
                        <?php else: ?>
                            <!-- Usuario no autenticado -->
                            <div class="flex items-center space-x-4">
                                <a href="login.php" class="text-sm text-primary-600 hover:text-primary-700 transition-colors">
                                    Iniciar Sesión
                                </a>
                                <a href="registro.php" class="text-sm text-gray-600 hover:text-gray-900 transition-colors">
                                    Registrarse
                                </a>
                            </div>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>
        </header>
        
        <!-- Contenido principal -->
        <main class="flex-grow">
            <?php
            // Incluir componente de alertas si hay mensajes
            if (file_exists(__DIR__ . '/../componentes/alertas.php')) {
                include __DIR__ . '/../componentes/alertas.php';
            }
            ?>
            
            <!-- El contenido específico de cada página se insertará aquí -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <!-- Contenido dinámico -->