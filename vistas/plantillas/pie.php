            <!-- Fin del contenido dinámico -->
            </div>
        </main>
        
        <!-- Footer -->
        <footer class="bg-white border-t border-gray-200 mt-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                <div class="flex flex-col sm:flex-row justify-between items-center">
                    <div class="text-sm text-gray-500">
                        © <?php echo date('Y'); ?> Sistema de Autenticación Seguro. Todos los derechos reservados.
                    </div>
                    <div class="mt-4 sm:mt-0">
                        <div class="flex space-x-6">
                            <a href="#" class="text-sm text-gray-500 hover:text-gray-700 transition-colors">
                                Política de Privacidad
                            </a>
                            <a href="#" class="text-sm text-gray-500 hover:text-gray-700 transition-colors">
                                Términos de Servicio
                            </a>
                            <a href="#" class="text-sm text-gray-500 hover:text-gray-700 transition-colors">
                                Contacto
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    
    <!-- Scripts JavaScript para funcionalidades del frontend -->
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
        
        // Función para validar formulario en tiempo real
        function validarFormulario(formId) {
            const form = document.getElementById(formId);
            const submitBtn = form.querySelector('button[type="submit"]');
            
            // Validación básica
            form.addEventListener('submit', function(e) {
                // Verificar que todos los campos requeridos estén llenos
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('border-red-500');
                    } else {
                        field.classList.remove('border-red-500');
                    }
                });
                
                // Si no es válido, mostrar mensaje y prevenir envío
                if (!isValid) {
                    e.preventDefault();
                    mostrarMensaje('Por favor, complete todos los campos requeridos', 'error');
                }
            });
            
            // Limpiar errores al escribir
            const inputs = form.querySelectorAll('input, textarea');
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    if (this.value.trim()) {
                        this.classList.remove('border-red-500');
                    }
                });
            });
        }
        
        // Función para mostrar mensajes (usada por PHP)
        function mostrarMensaje(mensaje, tipo = 'info') {
            const colors = {
                success: 'bg-green-50 border-green-200 text-green-800',
                error: 'bg-red-50 border-red-200 text-red-800',
                info: 'bg-blue-50 border-blue-200 text-blue-800',
                warning: 'bg-yellow-50 border-yellow-200 text-yellow-800'
            };
            
            const alertHtml = `
                <div class="fixed top-4 right-4 z-50 max-w-md">
                    <div class="border-l-4 p-4 rounded-r-lg ${colors[tipo]} fade-in">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                ${tipo === 'success' ? 
                                    '<svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>' :
                                    tipo === 'error' ?
                                    '<svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>' :
                                    '<svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>'
                                }
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium">${mensaje}</p>
                            </div>
                            <div class="ml-auto pl-3">
                                <button onclick="this.closest('.fixed').remove()" class="inline-flex text-gray-400 hover:text-gray-600">
                                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Insertar el alert en el body
            document.body.insertAdjacentHTML('beforeend', alertHtml);
            
            // Auto-eliminar después de 5 segundos
            setTimeout(() => {
                const alert = document.querySelector('.fixed');
                if (alert) alert.remove();
            }, 5000);
        }
        
        // Función para confirmar acciones destructivas
        function confirmarAccion(mensaje, callback) {
            if (confirm(mensaje)) {
                callback();
            }
        }
        
        // Inicializar validaciones cuando el DOM esté cargado
        document.addEventListener('DOMContentLoaded', function() {
            // Validar formularios con la clase 'validate-on-submit'
            const forms = document.querySelectorAll('.validate-on-submit');
            forms.forEach(form => {
                validarFormulario(form.id);
            });
        });
    </script>
</body>
</html>