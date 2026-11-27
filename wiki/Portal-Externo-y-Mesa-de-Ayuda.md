# 🌐 Portal Externo y Mesa de Ayuda

El **Portal Externo de Asiste** (`?view=externalreport`) es el punto de contacto entre las áreas de negocio de Psicofarma / Neolpharma y la célula técnica. Permite capturar solicitudes de software, requerimientos de IA e incidentes de forma estructurada, así como dar seguimiento en tiempo real.

---

## 🎨 Personalización Visual del Portal (`legteam_portal_config`)

Cada equipo puede personalizar completamente su portal público desde `?view=portalsettings` sin modificar una sola línea de código:

```mermaid
flowchart LR
    Config["Configuración en Portal Settings"] --> DB[("Tabla legteam_portal_config")]
    DB --> PublicPortal["Portal Público (?view=externalreport&team=slug)"]
    PublicPortal --> Client["Área Solicitante (Regulatorio, Calidad, etc.)"]
```

### Atributos Configurables
- **Identidad:** Título del portal (`portal_title`), subtítulo explicativo (`portal_subtitle`) y logotipo (`portal_logo`).
- **Paleta de Colores & Gradientes:** Color de acento primario (`primary_color`) y degradado hero en 3 puntos (`hero_bg_start`, `hero_bg_mid`, `hero_bg_end`).
- **Sección de Tarjetas:** Título de categorías (`cards_section_title`) y catálogo visual de tipos de solicitud (`categories_config`).
- **Campos Dinámicos:** Personalización del texto del problema (`desc_field_title`, `desc_field_placeholder`) y campo personalizado adicional configurable (`custom_field_enabled`, `custom_field_label`, `custom_field_placeholder`).

---

## 📝 Flujo de Captura y Registro de Tickets

1. **Acceso al Portal:** El solicitante entra al enlace corporativo directo (ej. `http://.../?view=externalreport&team=soluciones-ia`).
2. **Selección del Tipo de Solicitud:** Escoge entre categorías predefinidas (ej. Solución Digital / IA, Automatización de Procesos, Integración de Datos, Soporte Técnico).
3. **Formulario Estructurado:**
   - Nombre y correo corporativo del solicitante (crea o actualiza registro en tabla `person`).
   - Título e impacto de la necesidad.
   - Justificación de horas y ahorro estimado.
   - Carga de archivos adjuntos (dossiers, especificaciones, capturas).
4. **Generación de Folio Único:** El sistema genera un código alfanumérico (ej. `REQ-2026-0042`) y emite una confirmación con enlace directo de consulta.

---

## 💬 Comunicación Bidireccional (`legticket_message`)

Cada ticket incluye una línea de tiempo colaborativa donde el equipo técnico y el usuario externo dialogan sin necesidad de cadenas de correos:

```mermaid
sequenceDiagram
    autonumber
    actor Solicitante as Área Solicitante
    participant Portal as Portal Externo
    participant BD as legticket_message
    participant Dev as Dev Cockpit (Ingeniería)

    Solicitante->>Portal: Publica duda o envía archivo adjunto
    Portal->>BD: Inserta mensaje (author_type='client')
    Dev->>BD: Lee mensaje en la mesa técnica
    Dev->>BD: Responde con avance técnico (author_type='team')
    BD->>Portal: Refleja mensaje en vivo para el usuario
```

### Características del Hilo de Mensajería
- **Diferenciación de Autor:** Distingue si el mensaje proviene del solicitante (`client`) o del equipo técnico (`team`).
- **Archivos Adjuntos:** Soporte para subir evidencias, PDFs, documentos técnicos y diagramas.
- **Control de Lectura:** Marca temporal de lectura (`is_read`) para supervisión de tiempos de respuesta y SLAs.
