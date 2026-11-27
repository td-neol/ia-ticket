# 🚀 Guía de Despliegue y Configuración

Esta guía describe el procedimiento paso a paso para levantar **IA Ticket (Asiste)** en un entorno local de desarrollo (Windows con MariaDB / PHP) y su posterior despliegue en un servidor de producción (cPanel / Apache / Linux).

---

## 💻 Entorno Local (Windows)

El repositorio incluye el script automatizado `iniciar_local.bat` para iniciar el entorno en segundos.

### Requisitos Previos
1. **PHP 7.4 o PHP 8.x** instalado en el sistema (por ejemplo, en `C:\xampp\php\php.exe`).
2. **MariaDB / MySQL** configurado para escuchar en el puerto **3307** (o ajustado en `Database.php`).
3. Base de datos creada llamada `iaticket`.

### Pasos de Arranque
1. Abre una terminal de comandos en la raíz del proyecto `C:\Users\nsalinas\Documents\ia-ticket`.
2. Ejecuta el archivo de arranque:
   ```cmd
   iniciar_local.bat
   ```
3. El script realizará automáticamente:
   - Verificación del demonio MariaDB en puerto `3307`. Si está detenido, lo levanta en segundo plano.
   - Inicio del servidor web integrado de PHP en `http://127.0.0.1:8088`.
   - Apertura automática del navegador predeterminado.

---

## 🌐 Configuración de Conexión a Base de Datos (`Database.php`)

El archivo `core/controller/Database.php` implementa el patrón de conexión conmutada:

```php
function __construct(){
    // Entorno Local (XAMPP MariaDB Puerto 3307)
    $this->user = "root";
    $this->pass = "";
    $this->host = "127.0.0.1";
    $this->ddbb = "iaticket";
    $this->port = 3307;

    // Entorno Producción (cPanel psicofarma.tech) - Descomentar al migrar:
    // $this->user = "biogente_psicofar2";
    // $this->pass = "ContraseñaProduccion";
    // $this->host = "localhost";
    // $this->ddbb = "biogente_vcard";
    // $this->port = 3306;
}
```

---

## 📦 Gestión de Dependencias (Composer)

El sistema utiliza librerías modernas para la exportación de informes analíticos y generación de hojas de cálculo:
- `phpoffice/phpspreadsheet` (^1.29)
- `maennchen/zipstream-php` (^2.1)

Para instalar o actualizar dependencias:
```bash
composer install --no-dev --optimize-autoloader
```

---

## ☁️ Despliegue en Producción (cPanel / Apache)

1. **Subida de Archivos:**
   - Clona el repositorio o sube el paquete ZIP al directorio `public_html/` o subdominio asignado (ej. `asiste.psicofarma.tech`).
2. **Permisos de Archivos:**
   - Asigna permisos `755` a carpetas y `644` a archivos.
   - Asegura permisos de escritura (`775` o `777`) en la carpeta `assets/` para permitir la carga de logotipos y avatares.
3. **Importación de Base de Datos:**
   - En phpMyAdmin o mediante línea de comandos, crea la base de datos con cotejamiento `utf8mb4_unicode_ci`.
   - Si es instalación nueva, importa `schema.sql`.
   - Si es actualización sobre base existente, corre en orden los scripts de la carpeta `migrations/`.
4. **Ajuste de Variables:**
   - Descomenta las credenciales de producción en `core/controller/Database.php`.
   - En `index.php`, cambia la variable `$debug = false;` para deshabilitar la muestra de advertencias internas a usuarios finales.
