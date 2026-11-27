# 🤖 Ecosistema de Integraciones MCP e Inteligencia Artificial

**IA Ticket (Asiste)** trasciende la mesa de ayuda convencional actuando como nodo central de orquestación de herramientas, agentes autónomos y protocolos de contexto para modelos de lenguaje (**Model Context Protocol - MCP**).

---

## 🔌 Centro de Mando MCP Hub (`?view=mcphub`)

La vista `mcphub-view.php` constituye el catálogo corporativo de servidores MCP integrados con agentes autónomos (como Google Antigravity, Claude o agentes locales):

```mermaid
flowchart TD
    Agent["Agente Autónomo / LLM (Antigravity)"] <--> Protocol["Model Context Protocol (MCP)"]
    Protocol <--> Hub["MCP Hub (IA Ticket)"]
    
    subgraph Servidores_MCP ["Servidores MCP Conectados"]
        Hub <--> GitHub["GitHub MCP Server\n(Repos, Commits, PRs, Wiki)"]
        Hub <--> Superset["Apache Superset MCP\n(SQL, Métricas, Reportes)"]
        Hub <--> N8N["n8n Neolpharma MCP\n(Workflows & Webhooks)"]
        Hub <--> NesCode["NesCode Sandbox MCP\n(Ejecución Segura PHP/Python)"]
        Hub <--> OCI["Oracle Cloud (OCI) MCP\n(Infraestructura & DBs)"]
        Hub <--> Cloudflare["Cloudflare MCP\n(Bindings & Observability)"]
        Hub <--> GDrive["Google Drive MCP\n(Dossiers & Archivos)"]
        Hub <--> Vercel["Vercel MCP\n(Deployments & Dominios)"]
    end
```

### Catálogo de Herramientas MCP Integradas

| Servidor MCP | Herramientas Principales | Aplicación en Psicofarma |
| :--- | :--- | :--- |
| **GitHub MCP Server** | `create_or_update_file`, `push_files`, `create_issue`, `create_pull_request`, `list_commits` | Automatización de código, gobernanza de repositorios y documentación de Wiki. |
| **Apache Superset MCP** | `execute_sql`, `generate_pdf_report`, `generate_excel_report`, `generate_powerpoint_presentation` | Generación autónoma de tableros de BI y reportes ejecutivos de ahorro. |
| **n8n Neolpharma MCP** | `search_workflows`, `execute_workflow`, `get_workflow_execution` | Orquestación de pipelines automatizados de cotejo documental y alertas. |
| **NesCode Sandbox MCP** | `nescode_execute`, `nescode_eval`, `nescode_health` | Entorno de pruebas y ejecución segura de código sin riesgo al servidor base. |
| **Oracle Cloud (OCI) MCP**| `oci_list_instances`, `oci_list_autonomous_databases`, `oci_list_buckets` | Gestión de infraestructura cloud y bases de datos autónomas farmacéuticas. |
| **Cloudflare MCP** | Observabilidad de tráfico, DNS, proxies de alta disponibilidad y bindings serverless. | Protección, aceleración y balanceo de los portales públicos. |
| **Google Drive MCP** | `search_drive_files`, `copy_file`, `get_file_info` | Consulta y resguardo de expedientes regulatorios y dossiers técnicos. |

---

## 🧪 NesCode Sandbox Studio (`?view=nescode`)

Módulo interactivo de desarrollo y pruebas en vivo:
- **Ejecución Segura de Scripts:** Permite a los desarrolladores y agentes de IA probar lógica de negocio, cálculos de conversión y snippets PHP en un entorno aislado.
- **Guardrails de Antigravity:** Aplica filtros contra llamadas inseguras al sistema de archivos, ejecución de comandos directos y consumo no acotado de memoria.
- **Historial de Pruebas:** Registro de ejecuciones para auditoría y validación de algoritmos.

---

## 🪟 Visualizador de Aplicaciones del Ecosistema (`embed-view.php`)

Para evitar la dispersión de pestañas, el sistema provee visores embebidos y lanzadores directos con autenticación contextual para las principales herramientas del grupo:
- **Superset (`?view=superset`):** Cuadros de mando y analítica predictiva.
- **Agent Platform (`?view=embed&app=agentplatform`):** Consola de agentes de IA corporativos.
- **WhatsApp API (`?view=whatsappapi`):** Centro de notificaciones automatizadas al personal operativo.
- **DeepSeek Platform (`?view=deepseek`):** Plataforma de inferencia y prompting con modelos de razonamiento profundo.
- **Cloudflare Dashboard (`?view=cloudflare`):** Panel de red perimetral y seguridad.
