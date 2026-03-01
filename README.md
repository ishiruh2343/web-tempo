# CommissionHub — Sistema de Gestión de Comisiones

## 📋 Requisitos
- XAMPP (PHP 7.4+ con extensión PDO SQLite)
- Navegador moderno

## 🚀 Instalación

1. **Copia la carpeta** `commission-manager` dentro de `htdocs` de XAMPP.
2. **Inicia** Apache en XAMPP.
3. **Accede** en tu navegador a: `http://localhost/commission-manager/`

La base de datos (`database.db`) se crea automáticamente en la primera visita.
¡No necesitas configurar MySQL ni ejecutar ningún script!

## 🔐 Credenciales por Defecto

### Panel de Administración
- URL: `http://localhost/commission-manager/admin/`
- Usuario: `Admin`
- Contraseña: `1234`

> ⚠️ **Cambia la contraseña** en Panel Admin → Ajustes → Cambiar Contraseña Admin

## 📁 Estructura de Archivos

```
commission-manager/
├── index.php                  → Login de usuarios
├── dashboard.php              → Panel principal del usuario
├── request-commission.php     → Formulario de solicitud
├── my-commissions.php         → Historial de comisiones
├── catalog.php                → Catálogo de servicios
├── maintenance.php            → Página de mantenimiento
├── logout.php
├── database.db                → Base de datos SQLite (auto-generada)
│
├── admin/
│   ├── index.php              → Login + Dashboard de Admin
│   ├── orders.php             → Gestor de pedidos con filtros
│   ├── order-detail.php       → Detalle individual de pedido
│   ├── users.php              → Gestión de usuarios
│   ├── catalog.php            → Gestión del catálogo
│   ├── settings.php           → Configuración del sitio
│   ├── logout.php
│   └── ajax/maintenance.php   → API para toggle de mantenimiento
│
├── includes/
│   ├── db.php                 → Conexión y creación de BD
│   ├── functions.php          → Funciones auxiliares
│   └── navbar.php             → Barra de navegación de usuario
│
└── assets/
    ├── css/style.css          → Estilos del sitio usuario
    ├── css/admin.css          → Estilos del panel admin
    ├── js/main.js             → JavaScript
    └── uploads/               → Imágenes de productos
```

## 🎨 Estados de Comisión

| Color   | Estado                    |
|---------|---------------------------|
| 🔵 Azul  | Comisión Solicitada       |
| 🟢 Verde | Comisión en Curso         |
| 🟡 Amarillo | Comisión en Revisión  |
| 🔴 Rojo  | Comisión Cancelada        |
| 🟣 Morado | Comisión Completada      |
| 🟠 Naranja | Comisión Pausada        |

## 💳 Estados de Pago

| Color   | Estado                        |
|---------|-------------------------------|
| 🔵 Azul  | A la Espera de Pago          |
| 🟡 Amarillo | Procesando Pago           |
| 🟢 Verde | Pago Completado               |
| 🔴 Rojo  | Pago Rechazado / Reembolsado  |

## ✅ Características Principales

- ✅ Login de usuarios (sin autoregistro)
- ✅ Panel de administración separado (Admin/1234)
- ✅ Gestión de usuarios (crear, editar, borrar, banear)
- ✅ Mensajes de baneo personalizables
- ✅ Gestor de pedidos con filtros (usuario, ID, estado)
- ✅ Estados de comisión y pago con indicadores de color
- ✅ Detalle de pedido individual editable
- ✅ Registro de cambios / fases por comisión
- ✅ Una comisión activa por usuario
- ✅ Catálogo con precios base y actuales (etiqueta OFERTA)
- ✅ Modo mantenimiento (toggle desde topbar)
- ✅ Textos editables desde el panel de administración
- ✅ Base de datos SQLite (.db) — sin configuración MySQL
- ✅ Diseño profesional y responsivo

## 🛠️ Habilitar PDO SQLite en XAMPP

Si ves un error de base de datos:
1. Abre `php.ini` (en XAMPP → PHP → php.ini)
2. Busca `;extension=pdo_sqlite`
3. Elimina el `;` del inicio para activarlo
4. Reinicia Apache
