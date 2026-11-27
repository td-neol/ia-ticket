# 💻 Dev Cockpit y Gobernanza del Backlog

El **Dev Cockpit** (`?view=devcockpit`) es el centro de mando operativo de la Célula de Soluciones Digitales & IA. Transforma un listado pasivo de tickets en una mesa de desarrollo ágil con control de fases, documentación de arquitectura y cálculo del retorno de inversión.

---

## 🔄 Fases de Desarrollo del Backlog

Cada iniciativa transita por un flujo de estados claramente definido:

```mermaid
stateDiagram-v2
    [*] --> Backlog: Solicitud Recibida
    Backlog --> Analisis: Viabilidad & Estimación de Ahorro
    Analisis --> Desarrollo: Aprobado & Asignado a Especialista
    Desarrollo --> QA_Validacion: Pruebas con Usuarios Clave
    QA_Validacion --> Produccion: Despliegue en Servidor
    Produccion --> [*]: Medición de Impacto & Cierre
```

1. **Backlog:** Iniciativas recibidas pendientes de análisis y priorización.
2. **Análisis & Viabilidad:** Definición de requerimientos técnicos, arquitectura y cálculo de horas hombre vs ahorro proyectado.
3. **Desarrollo:** Construcción de modelos, integraciones MCP, pipelines n8n o interfaces web.
4. **QA & Validación:** Cotejo documental con áreas clave (Regulatorio, Calidad, Operaciones) y ajuste de algoritmos.
5. **Producción & Despliegue:** Entrega de la solución, puesta en marcha y documentación final.

---

## 📚 Motor de Documentación Técnica Integrada (`legproject_doc`)

Para erradicar la deuda técnica y la pérdida de conocimiento, cada iniciativa cuenta con su ficha técnica persistente directamente vinculada al ticket:

| Campo en Base de Datos | Etiqueta en Cockpit | Descripción |
| :--- | :--- | :--- |
| `tech_stack` | **Stack Tecnológico** | Lenguajes, frameworks y librerías utilizadas (ej. `PHP 8, Python 3.11, Superset, n8n`). |
| `repo_url` | **Repositorio Git** | Enlace directo al código fuente en GitHub / GitLab corporativo. |
| `prod_url` | **URL de Producción** | Enlace al microservicio o dashboard desplegado. |
| `server_host` | **Servidor / Host** | Servidor, contenedor Docker o IP de alojamiento. |
| `version_tag` | **Versión / Tag** | Etiqueta semántica de release (ej. `v1.2.0`). |
| `architecture_notes` | **Notas de Arquitectura** | Decisiones de diseño, diagramas de flujo y modelos de datos. |
| `deploy_steps` | **Guía de Despliegue** | Pasos exactos para compilar, migrar o desplegar el proyecto. |

---

## ⚖️ Balanceo de Carga y Asignación de Especialistas

El Cockpit permite visualizar de inmediato la saturación de trabajo por integrante:
- Indicadores visuales de tickets activos por desarrollador (`assigned_member_id`).
- Identificación de cuellos de botella por fase.
- Reasignación rápida mediante modales interactivos sin salir de la vista principal.

---

## 📈 Trazabilidad del Ahorro y Rentabilidad

En sintonía con la **Evolución Estratégica de la Célula de IA**, el Cockpit consolida:
- **Horas Estimadas vs Horas Reales** de desarrollo.
- **Ahorro Cuantificable en Dinero ($ MXN)** aportado al negocio.
- **Categorización de Impacto:** Regulatorio, Productividad, Automatización de Procesos o Cumplimiento Normativo.
