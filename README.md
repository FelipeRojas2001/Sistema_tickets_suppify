# Suppify – Avance 2 (administración de usuarios y gestión de tickets)

Incluye todo el Avance 1 (BD, login, roles) más lo descrito al final. Si ya importó la base del Avance 1, **no es necesario volver a importarla** (el esquema no cambió); basta con reemplazar la carpeta del proyecto.

## Instalación en XAMPP
1. Iniciar **Apache** y **MySQL** desde el panel de XAMPP.
2. Copiar la carpeta `suppify` dentro de `C:\xampp\htdocs\`.
3. Abrir http://localhost/phpmyadmin → pestaña **Importar** → seleccionar `database/suppify.sql` → **Continuar**
   (crea la base `suppify`, las 4 tablas con claves foráneas, los 3 roles y 3 usuarios de prueba).
4. Abrir http://localhost/suppify/
5. Si su MySQL tiene otra contraseña/puerto, ajustar `config/database.php`.

## Usuarios de prueba
| Rol           | Cédula    | Contraseña    |
|---------------|-----------|---------------|
| Administrador | 111111111 | Admin123*     |
| Empleado      | 222222222 | Empleado123*  |
| Técnico       | 333333333 | Tecnico123*   |

## Estructura
- `config/database.php` conexión PDO · `includes/auth.php` sesión, roles, CSRF
- `login.php`, `logout.php`, `index.php` · `admin/`, `empleado/`, `tecnico/` dashboards
- `assets/css/style.css` estilos (sin librerías externas, funciona sin internet)
- `database/suppify.sql` script de la base de datos

## Pruebas rápidas para las capturas
1. Login válido con cada rol → redirige a su panel (CP-01).
2. Login con contraseña incorrecta → mensaje de error (CP-02).
3. Con sesión de empleado abrir `/suppify/admin/dashboard.php` → 403 (CP-15).

4. En phpMyAdmin, tabla `usuarios`: `password_hash` empieza con `$2y$` (RNF002).
5. `UPDATE usuarios SET activo = 0 WHERE cedula='222222222';` → el empleado ya no entra (CP-06).

## Novedades del Avance 2
**Administrador** (`/admin/`): registrar, consultar (búsqueda, filtro activos/inactivos, paginación), modificar y activar/desactivar empleados y técnicos; consultar todos los tickets con filtros (estado, sin técnico, texto) y ver el detalle.
**Empleado** (`/empleado/`): crear tickets (título y descripción), listar solo sus tickets, ver estado, técnico responsable e historial.

Validaciones adicionales: cédula y correo únicos, contraseña de 8+ caracteres con letra y número, nombre y correo válidos, CSRF en todos los formularios, el admin no puede desactivar su propia cuenta, un empleado no puede abrir tickets ajenos.
