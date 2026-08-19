# Esquema de Base de Datos para Sistema de Autenticación

## Tabla: `usuarios`

Almacena la información básica de los usuarios registrados en el sistema.

```sql
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    cuenta_activa BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Campos:**
- `id`: Identificador único del usuario
- `nombre`: Nombre completo del usuario
- `email`: Email único del usuario (para login)
- `password_hash`: Hash seguro de la contraseña (Argon2id/Bcrypt)
- `fecha_creacion`: Fecha de registro del usuario
- `fecha_actualizacion`: Última modificación de datos
- `cuenta_activa`: Indica si la cuenta está activa o desactivada

---

## Tabla: `sesiones_usuario`

Registra las sesiones activas de los usuarios en la base de datos para permitir su gestión remota.

```sql
CREATE TABLE sesiones_usuario (
    id VARCHAR(128) PRIMARY KEY,
    usuario_id INT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT NOT NULL,
    fecha_inicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actividad DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    datos_session TEXT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Campos:**
- `id`: ID de sesión de PHP (session_id)
- `usuario_id`: Referencia al usuario dueño de la sesión
- `ip_address`: Dirección IP desde donde se inició la sesión
- `user_agent`: Información del navegador/dispositivo
- `fecha_inicio`: Cuándo se inició la sesión
- `fecha_actividad`: Última actividad en la sesión
- `datos_session`: Datos almacenados en la sesión (serializados)

---

## Tabla: `tokens_recordame`

Gestiona los tokens de "Recordarme" para permitir el inicio de sesión automático y seguro.

```sql
CREATE TABLE tokens_recordame (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    selector VARCHAR(16) NOT NULL UNIQUE,
    hashed_token VARCHAR(64) NOT NULL,
    fecha_expiracion DATETIME NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX (selector),
    INDEX (fecha_expiracion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Campos:**
- `id`: Identificador del token
- `usuario_id`: Usuario asociado al token
- `selector`: Parte pública del token (almacenado en cookie)
- `hashed_token`: Hash SHA-256 del token completo (para verificación segura)
- `fecha_expiracion`: Cuándo expira el token
- `ip_address`: IP donde se creó el token (opcional para mayor seguridad)
- `user_agent`: Navegador donde se creó el token (opcional)
- `fecha_creacion`: Cuándo se generó el token

---

## Índices y Optimización

- **Índice único en `usuarios.email`**: Para búsquedas rápidas por email
- **Índice en `sesiones_usuario.usuario_id`**: Para listar sesiones por usuario
- **Índice en `tokens_recordame.selector`**: Para búsqueda rápida del token en la cookie
- **Índice en `tokens_recordame.fecha_expiracion`**: Para limpiar tokens caducados automáticamente

---

## Relaciones entre Tablas

```
usuarios (1) ←→ (N) sesiones_usuario
usuarios (1) ←→ (N) tokens_recordame
```

- Un usuario puede tener múltiples sesiones activas
- Un usuario puede tener múltiples tokens de "Recordarme"
- Si un usuario es eliminado, sus sesiones y tokens se eliminan automáticamente (ON DELETE CASCADE)

---

## Consideraciones de Seguridad

- **Contraseñas**: Nunca almacenar en texto plano, siempre hash con Argon2id
- **Session IDs**: Generados por PHP, almacenados en BD para gestión remota
- **Tokens de Recordarme**: Usar esquema selector + validator para prevenir ataques
- **IP y User Agent**: Registrar para identificar dispositivos y posibles accesos no autorizados
- **Expiración**: Tokens y sesiones deben tener fecha de expiración clara
- **Limpieza automática**: Implementar tareas para eliminar sesiones y tokens caducados