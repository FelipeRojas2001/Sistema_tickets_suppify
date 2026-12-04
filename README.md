# 🎫 Suppify – Sistema de Gestión de Tickets (Avance 3)

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)

**Suppify** es una aplicación web diseñada para la gestión, asignación y seguimiento de tickets de soporte técnico interno. Construida de forma nativa con PHP (PDO) y MySQL, cuenta con control de acceso basado en roles y una interfaz ligera que funciona de manera totalmente local sin dependencias de librerías externas.

---

## ✨ Funcionalidades Principales

El sistema cuenta con una **página de inicio** informativa, **autenticación segura** (`login`/`logout`) y paneles personalizados según el perfil del usuario:

### 🛡️ Administrador
* **Panel de control (Dashboard):** Visualización de métricas generales, incluyendo el total de empleados y técnicos registrados.
* **Gestión de usuarios:** Registro de nuevas cuentas para empleados y técnicos.
* **Control de acceso:** Capacidad para activar o desactivar cuentas existentes.
* **Gestión de tickets:** Creación de tickets y asignación directa a un empleado.

### 👤 Empleado
* **Panel personal:** Vista exclusiva de sus propios tickets creados (aislamiento de privacidad frente a tickets de otros usuarios).
* **Creación de solicitudes:** Registro de nuevos tickets a su nombre detallando una descripción del problema o requerimiento.

### 🔧 Técnico
* **Bandeja de trabajo:** Visualización de tickets disponibles (sin asignar) y de los tickets que ya ha asumido.
* **Bitácora de seguimiento:** Registro de comentarios en una línea de tiempo/historial dentro de cada ticket asumido para documentar el progreso.
* **Resolución y liberación:** Capacidad para cerrar tickets marcándolos como *resueltos* o darse de baja de un ticket para liberarlo y permitir que otro técnico lo asuma.

---

## 🚀 Instalación y Configuración en XAMPP

Sigue estos pasos para desplegar el proyecto en un entorno local:

1. **Iniciar servicios:** Abre el panel de control de **XAMPP** e inicia los módulos de **Apache** y **MySQL**.
2. **Ubicar el proyecto:** Copia la carpeta `Sistema_tickets_suppify` dentro del directorio raíz de tu servidor local (`C:\xampp\htdocs\`).
   > *Nota: Asegúrate de que el nombre de la carpeta coincida con la ruta de acceso deseada (por ejemplo, `C:\xampp\htdocs\Sistema_tickets_suppify`).*
3. **Importar la base de datos:**
   * Abre [phpMyAdmin](http://localhost/phpmyadmin) en tu navegador.
   * Dirígete a la pestaña **Importar**.
   * Selecciona el archivo `database/suppify.sql` y haz clic en **Continuar**.
   * *Esto creará automáticamente la base de datos `suppify`, 4 tablas relacionales con sus claves foráneas, los roles y los usuarios de prueba.*
4. **Configurar credenciales (opcional):** Si tu servidor MySQL utiliza un puerto distinto o tiene contraseña configurada, edita los parámetros en `config/database.php`.
5. **Ejecutar:** Abre tu navegador e ingresa a `http://localhost/suppify/`.

---

## 🔑 Usuarios de Prueba

La base de datos incluye credenciales preconfiguradas (encriptadas mediante `password_hash`) para evaluar cada rol del sistema:

| Rol | Cédula (Usuario) | Contraseña |
| :--- | :---: | :---: |
| **Administrador** | `123456789` | `Admin123*` |
| **Empleado 1** | `102030405` | `Empleado123*` |
| **Empleado 2** | `112233445` | `Empleado123*` |
| **Técnico 1** | `112131415` | `Tecnico123*` |
| **Técnico 2** | `122232425` | `Tecnico123*` |

---

## 📁 Estructura del Proyecto

```text
Sistema_tickets_suppify/
├── admin/                        # Módulo del Administrador
│   ├── .htaccess                 # Protección y reglas de acceso del directorio
│   ├── dashboard.php             # Panel principal y métricas
│   ├── ticket_accion.php         # Procesamiento de acciones sobre tickets
│   ├── ticket_form.php           # Formulario de creación/asignación de tickets
│   ├── ticket_ver.php            # Vista detallada de ticket
│   ├── tickets.php               # Listado general de tickets
│   ├── usuario_estado.php        # Activación / desactivación de cuentas
│   ├── usuario_form.php          # Formulario de registro de empleados/técnicos
│   └── usuarios.php              # Listado y gestión de usuarios
├── assets/
│   ├── .htaccess
│   └── css/
│       ├── .htaccess
│       └── style.css             # Estilos nativos (sin librerías externas)
├── config/
│   ├── .htaccess                 # Bloqueo de acceso directo vía web
│   └── database.php              # Conexión a MySQL mediante PDO
├── database/
│   ├── .htaccess                 # Bloqueo de acceso directo vía web
│   └── suppify.sql               # Script SQL con estructura y datos iniciales
├── empleado/                     # Módulo del Empleado
│   ├── .htaccess
│   ├── dashboard.php             # Panel principal del empleado
│   ├── ticket_nuevo.php          # Registro de nuevo ticket
│   ├── ticket_ver.php            # Seguimiento de ticket propio
│   └── tickets.php               # Listado exclusivo de tickets propios
├── includes/                     # Componentes reutilizables y lógica compartida
│   ├── .htaccess
│   ├── acceso_denegado_vista.php # Vista de error por permisos insuficientes
│   ├── atencion.php              # Lógica de atención y seguimiento
│   ├── auth.php                  # Gestión de sesiones, autenticación y roles
│   ├── footer.php                # Pie de página global
│   ├── header.php                # Encabezado y barra de navegación
│   ├── ticket_detalle.php        # Componente de detalle y responsable del ticket
│   ├── tickets.php               # Validaciones y consultas de tickets
│   └── usuarios.php              # Validaciones y consultas de usuarios
├── tecnico/                      # Módulo del Técnico
│   ├── .htaccess
│   ├── dashboard.php             # Panel principal del técnico
│   ├── mis_tickets.php           # Tickets asumidos por el técnico
│   ├── ticket_asumir.php         # Asignación de ticket disponible
│   ├── ticket_liberar.php        # Baja/liberación de ticket asumido
│   ├── ticket_seguimiento.php    # Registro de avances y cierre como resuelto
│   ├── ticket_ver.php            # Vista detallada del ticket
│   └── tickets.php               # Bandeja de tickets disponibles
├── .gitattributes
├── .htaccess                     # Reglas generales del servidor Apache
├── index.php                     # Punto de entrada y redirección por rol
├── inicio.php                    # Página de inicio
├── login.php                     # Formulario de inicio de sesión
├── logout.php                    # Cierre de sesión
└── README.md                     # Documentación del proyecto
```