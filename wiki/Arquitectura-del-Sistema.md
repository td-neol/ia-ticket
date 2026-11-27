# 🏗️ Arquitectura del Sistema

**IA Ticket (Asiste)** está construido sobre el framework ligero modular **Legobox (LB Admin 4)** en lenguaje **PHP** con interfaz gráfica desacoplada basada en **CoreUI 4** y **Bootstrap 5**.

---

## 📐 Patrón de Diseño y Componentes

El sistema sigue una arquitectura estricta **Modelo-Vista-Controlador (MVC)** ligera orientada a micro-módulos:

```mermaid
flowchart TD
    Req["Petición HTTP (GET / POST)"] --> Index["index.php (Bootstrap & Session)"]
    Index --> Lb["Lb::start() (Routing Core)"]
    
    subgraph Controller_Action ["Controlador & Acciones"]
        Lb -->|?action=xxx| ActionRunner["core/controller/Action.php"]
        ActionRunner --> ActionFile["core/app/action/{name}-action.php"]
    end
    
    subgraph Presentation_View ["Capa de Presentación"]
        Lb -->|?view=xxx| Layout["core/app/layouts/layout.php"]
        Layout --> ViewFile["core/app/view/{name}-view.php"]
    end
    
    subgraph Data_Layer ["Capa de Datos (DAO / Active Record)"]
        ActionFile --> ModelClass["core/app/model/{Entity}Data.php"]
        ViewFile --> ModelClass
        ModelClass --> Executor["Executor::doit()"]
        Executor --> Database["Database::getCon() (MySQLi utf8mb4)"]
    end
```

---

## 📂 Estructura de Directorios

```text
ia-ticket/
├── assets/                     # Recursos estáticos corporativos (logos, iconos)
├── css/                        # Estilos personalizados y sobreescrituras CSS
├── js/                         # Scripts frontend interactivos
├── vendors/                    # Dependencias frontend (CoreUI 4, Bootstrap 5, SVG Icons)
├── fpdf/                       # Motor clásico de renderizado de reportes PDF
├── migrations/                 # Scripts SQL de evolución de base de datos
├── core/                       # Núcleo del Framework Legobox
│   ├── autoload.php            # Registro y carga dinámica de clases
│   ├── controller/             # Motores de routing, BD y sesiones
│   │   ├── Action.php          # Despachador de acciones POST/AJAX
│   │   ├── Bootload.php        # Gestión de ciclo de inicialización
│   │   ├── Database.php        # Conexión Singleton MySQLi y charset
│   │   ├── Executor.php        # Ejecutor seguro de sentencias SQL
│   │   ├── Get.php / Post.php  # Sanitización de variables de entrada
│   │   ├── Lb.php              # Punto de orquestación de la app
│   │   ├── Model.php           # Capa base para ORM / Active Record
│   │   ├── Session.php         # Manejo de sesiones HTTP
│   │   └── View.php            # Cargador de vistas
│   └── app/                    # Aplicación de Negocio
│       ├── action/             # Controladores de lógica y persistencia
│       ├── layouts/            # Plantilla maestra (layout.php)
│       ├── model/              # Clases de acceso a datos (*Data.php)
│       └── view/               # Plantillas visuales (UI)
├── composer.json               # Dependencias modernas (PhpSpreadsheet, ZipStream)
├── index.php                   # Punto de entrada HTTP único
├── iniciar_local.bat           # Script de arranque en Windows (MariaDB 3307 / PHP 8088)
└── schema.sql                  # Estructura DDL completa para nuevas instalaciones
```

---

## 🔄 Ciclo de Vida de una Petición (Request Lifecycle)

1. **Entrada Única (`index.php`):**
   - Se activan directivas de error acordes a `$debug`.
   - Se establece codificación `UTF-8` en cabeceras y en funciones multibyte (`mb_internal_encoding`).
   - Se incluye `core/autoload.php` para resolver clases automáticamente sin `require` manuales.
   - Se inicializa el búfer de salida (`ob_start()`) y la sesión (`session_start()`).
2. **Enrutamiento:**
   - Si existe parámetro `$_GET['action']`, el sistema deriva a `core/app/action/{action}-action.php` a través de `Action::load()`. Suele terminar con redirección HTTP (`Core::redir()`) o respuesta JSON.
   - Si no hay acción, carga la plantilla principal `core/app/layouts/layout.php`, que resuelve la vista correspondiente en `core/app/view/{view}-view.php`. Si no se especifica vista, por defecto carga `home-view.php` (o la landing page si el usuario no está autenticado).
3. **Capa de Persistencia:**
   - Las clases de modelo extienden utilidades estáticas como `Model::many()` y `Model::one()`.
   - El singleton `Database::getCon()` reutiliza una única conexión MySQLi persistente durante el request con soporte completo de caracteres y emojis (`utf8mb4`).
