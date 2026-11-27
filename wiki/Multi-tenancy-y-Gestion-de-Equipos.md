# 🏢 Multi-tenancy y Gestión de Equipos

**IA Ticket (Asiste)** implementa un modelo de **Multi-tenancy por aislamiento lógico** que permite a múltiples áreas, equipos técnicos o dependencias operativas compartir la misma plataforma manteniendo una separación estricta de su información.

---

## 🔒 Principios de Aislamiento por `team_id`

Cada entidad de ticket (`legticket`), configuración de portal (`legteam_portal_config`) y colaborador interno (`legteam_member`) está asociada a un identificador de equipo `team_id`.

```mermaid
erDiagram
    USER ||--o{ LEGTICKET : "crea / administra"
    USER ||--o{ LEGTEAM_MEMBER : "pertenece a equipo"
    USER ||--|| LEGTEAM_PORTAL_CONFIG : "personaliza portal"
    
    USER {
        int id PK
        string username "Nombre único de equipo"
        string password "Hash de acceso compartido"
        int is_team "Flag booleano multi-tenant"
        string avatar "Avatar visual del equipo"
    }

    LEGTEAM_MEMBER {
        int id PK
        int team_id FK "Aislado por equipo"
        string name "Nombre del especialista"
        string email "Correo corporativo"
        string role_title "Puesto / Especialidad"
        string photo "Fotografía de perfil"
        int is_active "Estado"
    }

    LEGTICKET {
        int id PK
        int team_id FK "Filtro obligatorio"
        string code "Folio identificador"
        int assigned_member_id FK "Asignado a integrante"
        string title "Asunto de la iniciativa"
    }
```

### Reglas de Seguridad en Consultas
En `core/app/model/TicketData.php`, todas las operaciones de consulta (`getAll`, `getById`, `update`, `del`) incorporan de forma obligatoria el alcance del equipo mediante el helper:

```php
private static function getTeamScope($alias = "") {
    $teamId = UserData::getCurrentTeamId();
    if ($teamId <= 0) {
        return ""; // Acceso administrativo global
    }
    $prefix = $alias !== "" ? $alias . "." : "";
    return " AND " . $prefix . "team_id = " . $teamId;
}
```

> [!IMPORTANT]
> Un equipo **jamás puede ver, editar ni eliminar tickets** pertenecientes a otro equipo. Los tickets históricos sin equipo asignado (`team_id = 0`) quedan reservados exclusivamente para la cuenta interna global.

---

## 👥 Cuentas de Equipo vs Integrantes Internos

Para facilitar la colaboración ágil sin complejidad de licenciamiento individual, el sistema divide a los usuarios en dos niveles:

| Nivel | Almacenamiento | Propósito | Características |
| :--- | :--- | :--- | :--- |
| **Cuenta de Equipo (Espacio)** | Tabla `user` (`is_team = 1`) | Credencial compartida para ingresar al espacio de trabajo. | Inicia sesión con nombre de equipo y contraseña. Administra la configuración general. |
| **Integrantes del Equipo** | Tabla `legteam_member` | Directorio interno de especialistas y desarrolladores. | No requieren contraseñas individuales; se eligen en selectores para asignar tickets y registrar autoría en el Dev Cockpit. |

### Flujo de Registro y Onboarding
1. **Registro Autónomo:** Desde `?view=teamregister`, cualquier área puede crear su espacio indicando nombre del equipo y contraseña compartida.
2. **Configuración de Perfiles:** En `?view=teamsettings`, el equipo da de alta a sus integrantes con nombre, puesto, foto y correo.
3. **Asignación Granular:** Al recibir solicitudes o crear iniciativas, los tickets se asignan directamente al integrante especializado.
