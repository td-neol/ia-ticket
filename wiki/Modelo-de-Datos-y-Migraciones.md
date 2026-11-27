# 🗄️ Modelo de Datos y Migraciones

La base de datos de **IA Ticket (Asiste)** está diseñada en **MariaDB / MySQL** optimizada bajo el juego de caracteres `utf8mb4` para admitir caracteres internacionales, formatos técnicos y emojis.

---

## 📊 Diagrama de Entidad-Relación (DER)

```mermaid
erDiagram
    user ||--o{ legticket : "posee / asigna"
    user ||--o{ legteam_member : "administra"
    user ||--o{ legteam_portal_config : "configura"
    person ||--o{ legticket : "solicita"
    legproject ||--o{ legticket : "agrupa"
    legcategory ||--o{ legticket : "clasifica"
    legpriority ||--o{ legticket : "prioriza"
    legstatus ||--o{ legticket : "estado"
    legkind ||--o{ legticket : "tipo"
    
    legticket ||--o{ legticket_message : "historial de chat"
    legticket ||--o| legproject_doc : "documentacion tecnica"
    legteam_member ||--o{ legticket : "responsable directo"

    user {
        int id PK
        string username
        string name
        string email
        string password
        int is_team
        string avatar
    }

    legteam_member {
        int id PK
        int team_id FK
        string name
        string email
        string role_title
        string photo
        int is_active
    }

    legticket {
        int id PK
        string code
        int team_id FK
        string title
        text description
        int person_id FK
        int user_id FK
        int asigned_id FK
        int assigned_member_id FK
        int project_id FK
        int category_id FK
        int priority_id FK
        int status_id FK
        int kind_id FK
        datetime created_at
        datetime updated_at
    }

    legticket_message {
        int id PK
        int ticket_id FK
        string author_name
        string author_type
        text message
        string attachment
        int is_read
        datetime created_at
    }

    legproject_doc {
        int id PK
        int ticket_id FK
        string tech_stack
        string repo_url
        string prod_url
        string server_host
        string version_tag
        text architecture_notes
        text deploy_steps
    }

    legteam_portal_config {
        int id PK
        int team_id FK
        string portal_title
        string portal_subtitle
        string portal_logo
        string primary_color
        string hero_bg_start
        string hero_bg_mid
        string hero_bg_end
    }
```

---

## 📋 Diccionario de Tablas Principales

| Tabla | Registros / Función | Claves Foráneas Relevantes |
| :--- | :--- | :--- |
| `user` | Cuentas del sistema y cuentas raíz de equipo (`is_team = 1`). | - |
| `legteam_member` | Directorio de especialistas internos de cada equipo. | `team_id` -> `user(id)` |
| `person` | Solicitantes externos (personal de plantas, laboratorio, oficinas). | - |
| `legticket` | Entidad central de requerimientos e iniciativas de desarrollo. | `team_id`, `person_id`, `assigned_member_id`, `project_id`, `status_id` |
| `legticket_message` | Hilo de conversación y evidencias del ticket. | `ticket_id` -> `legticket(id)` |
| `legproject_doc` | Metadatos DevOps y de ingeniería de software. | `ticket_id` -> `legticket(id)` |
| `legteam_portal_config` | Parametrización gráfica y funcional del portal externo. | `team_id` -> `user(id)` |
| `legproject` | Macro-proyectos y sistemas padre. | - |
| `legcategory` | Categorías de clasificación técnica. | - |
| `legpriority` | Niveles de prioridad (Baja, Media, Alta, Crítica). | - |
| `legstatus` | Estados del ticket (Pendiente, En Proceso, Resuelto, etc.). | - |

---

## 🛠️ Procedimiento de Migraciones SQL

La carpeta `migrations/` contiene parches incrementales seguros que no borran información existente:

1. **`20261120_team_ticket_isolation.sql`**:
   - Agrega la columna `team_id` a `legticket` con índice para búsqueda rápida.
   - Aplica valor por defecto `0` para resguardar compatibilidad con tickets preexistentes.
2. **`20261120_team_settings.sql`**:
   - Crea la tabla `legteam_member` para el directorio interno de perfiles.
   - Agrega campos de personalización de equipo (`avatar`, `team_name`) a `user`.
3. **`20261120_team_member_assignment.sql`**:
   - Agrega `assigned_member_id` en `legticket`.
   - Habilita la foto y estado en `legteam_member`.

> [!CAUTION]
> El archivo `schema.sql` contiene sentencias `DROP TABLE IF EXISTS`. Debe utilizarse **únicamente** para instalaciones desde cero en bases de datos nuevas. Para entornos en producción con datos reales, deben aplicarse siempre los scripts de `migrations/`.
