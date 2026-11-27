<?php
// mcphub-view.php
// Centro de Mando, Catalogo y Documentacion de Model Context Protocol (MCP)

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}

// Directorio local de esquemas MCP
$mcp_local_dir = "C:/Users/nsalinas/.gemini/antigravity-ide/mcp";

// Servidores MCP base con metadatos de alto nivel
$mcp_servers = [
    "n8n-neolpharma" => [
        "id"           => "n8n-neolpharma",
        "name"         => "n8n Neolpharma MCP",
        "category"     => "Automatizacion & Agentes",
        "badge_bg"     => "#ffedd5",
        "badge_color"  => "#c2410c",
        "border_color" => "#fb923c",
        "icon"         => "cil-sitemap",
        "icon_color"   => "#ea580c",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Orquestacion avanzada de workflows, pipelines de integracion, gobierno de agentes autonomos y tablas de datos corporativas.",
        "repo_url"     => "https://github.com/n8n-io/n8n",
        "doc_url"      => "https://docs.n8n.io/",
        "tools"        => []
    ],
    "superset-mcp" => [
        "id"           => "superset-mcp",
        "name"         => "Apache Superset MCP",
        "category"     => "Business Intelligence & SQL",
        "badge_bg"     => "#e0f2fe",
        "badge_color"  => "#0369a1",
        "border_color" => "#38bdf8",
        "icon"         => "cil-chart-line",
        "icon_color"   => "#0284c7",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Ejecucion de consultas SQL analiticas, metadatos de datasets, extraccion de metricas y generacion de reportes ejecutivos en Excel, PDF y PowerPoint.",
        "repo_url"     => "https://github.com/apache/superset",
        "doc_url"      => "https://superset.apache.org/docs/intro",
        "tools"        => []
    ],
    "oci-mcp" => [
        "id"           => "oci-mcp",
        "name"         => "Oracle Cloud (OCI) MCP",
        "category"     => "Infraestructura Cloud & IAM",
        "badge_bg"     => "#fee2e2",
        "badge_color"  => "#991b1b",
        "border_color" => "#f87171",
        "icon"         => "cil-cloud",
        "icon_color"   => "#dc2626",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Monitoreo y gestion de instancias de computo (VMs), Autonomous Databases, Object Storage Buckets, VCNs, subredes y politicas de seguridad IAM.",
        "repo_url"     => "https://github.com/oracle/oci-python-sdk",
        "doc_url"      => "https://docs.oracle.com/en-us/iaas/",
        "tools"        => []
    ],
    "vercel-mcp" => [
        "id"           => "vercel-mcp",
        "name"         => "Vercel Platform MCP",
        "category"     => "DevOps & Despliegues",
        "badge_bg"     => "#f1f5f9",
        "badge_color"  => "#0f172a",
        "border_color" => "#94a3b8",
        "icon"         => "cil-terminal",
        "icon_color"   => "#0f172a",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Supervision de proyectos, historial de despliegues (Deployments), logs de construccion en tiempo real, variables de entorno y asignacion de dominios.",
        "repo_url"     => "https://github.com/vercel/vercel",
        "doc_url"      => "https://vercel.com/docs",
        "tools"        => []
    ],
    "gdrive-mcp" => [
        "id"           => "gdrive-mcp",
        "name"         => "Google Drive MCP",
        "category"     => "Gestion Documental",
        "badge_bg"     => "#dcfce7",
        "badge_color"  => "#15803d",
        "border_color" => "#4ade80",
        "icon"         => "cil-folder",
        "icon_color"   => "#16a34a",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Exploracion jerarquica de carpetas, busqueda estructurada de archivos, copia de recursos y lectura de metadatos corporativos en Google Workspace.",
        "repo_url"     => "https://developers.google.com/drive",
        "doc_url"      => "https://developers.google.com/drive/api/guides/about-sdk",
        "tools"        => []
    ],
    "cloudflare-observability" => [
        "id"           => "cloudflare-observability",
        "name"         => "Cloudflare Observability MCP",
        "category"     => "Telemetria & Red Perimetral",
        "badge_bg"     => "#fff7ed",
        "badge_color"  => "#c2410c",
        "border_color" => "#fdba74",
        "icon"         => "cil-speedometer",
        "icon_color"   => "#f38020",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Monitoreo de metricas de trafico perimetral, latencia de resolucion DNS, analiticas de seguridad WAF y registro de eventos globales.",
        "repo_url"     => "https://github.com/cloudflare",
        "doc_url"      => "https://developers.cloudflare.com/analytics/",
        "tools"        => []
    ],
    "cloudflare-bindings" => [
        "id"           => "cloudflare-bindings",
        "name"         => "Cloudflare Bindings MCP",
        "category"     => "Edge Computing & Storage",
        "badge_bg"     => "#fef3c7",
        "badge_color"  => "#b45309",
        "border_color" => "#fcd34d",
        "icon"         => "cil-link",
        "icon_color"   => "#d97706",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Integracion con microservicios Cloudflare Workers, bases de datos D1 en el borde y almacenamiento de clave-valor KV distribuido.",
        "repo_url"     => "https://github.com/cloudflare/workers-sdk",
        "doc_url"      => "https://developers.cloudflare.com/workers/configuration/bindings/",
        "tools"        => []
    ],
    "pwautomate-mcp" => [
        "id"           => "pwautomate-mcp",
        "name"         => "Power Automate & RPA MCP",
        "category"     => "RPA & Automatizacion Local",
        "badge_bg"     => "#e0e7ff",
        "badge_color"  => "#3730a3",
        "border_color" => "#818cf8",
        "icon"         => "cil-laptop",
        "icon_color"   => "#4f46e5",
        "protocol"     => "STDIO / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Disparo de flujos roboticos en Power Automate Desktop, ejecucion de pipelines de Tableau Prep, monitoreo de OneDrive corporativo y despacho via Outlook.",
        "repo_url"     => "https://learn.microsoft.com/power-automate/desktop-flows",
        "doc_url"      => "https://learn.microsoft.com/power-automate/",
        "tools"        => []
    ],
    "nescode-mcp" => [
        "id"           => "nescode-mcp",
        "name"         => "NesCode Sandbox MCP",
        "category"     => "Ejecucion Efimera & Sandbox",
        "badge_bg"     => "#ede9fe",
        "badge_color"  => "#5b21b6",
        "border_color" => "#a78bfa",
        "icon"         => "cil-terminal",
        "icon_color"   => "#6366f1",
        "protocol"     => "HTTP / JSON-RPC 2.0",
        "status"       => "Conectado",
        "summary"      => "Motor de aislamiento y ejecucion segura en OCI Queretaro (Deno V8 Isolates y contenedores Python 3.12) para pruebas previas de codigo y automatizaciones.",
        "repo_url"     => "http://163.192.152.225/docs",
        "doc_url"      => "./?view=nescode",
        "tools"        => []
    ]
];

$all_tools = [];

// Escanear esquemas locales si el directorio esta disponible
if (is_dir($mcp_local_dir)) {
    foreach ($mcp_servers as $server_id => &$server_info) {
        $server_path = $mcp_local_dir . "/" . $server_id;
        if (is_dir($server_path)) {
            $files = scandir($server_path);
            foreach ($files as $f) {
                if ($f === '.' || $f === '..' || substr($f, -5) !== '.json' || $f === 'mcp_config.json') {
                    continue;
                }
                $json_content = @file_get_contents($server_path . "/" . $f);
                if ($json_content) {
                    $tool_data = json_decode($json_content, true);
                    if ($tool_data && isset($tool_data['name'])) {
                        $tool_item = [
                            "server_id"   => $server_id,
                            "server_name" => $server_info['name'],
                            "name"        => $tool_data['name'],
                            "desc"        => isset($tool_data['description']) ? $tool_data['description'] : 'Sin descripcion',
                            "schema"      => isset($tool_data['parameters']) ? $tool_data['parameters'] : [],
                            "raw_json"    => $json_content
                        ];
                        $server_info['tools'][] = $tool_item;
                        $all_tools[] = $tool_item;
                    }
                }
            }
        }
    }
    unset($server_info);
}



// Fallback complementario si no habia herramientas leidas
if (empty($all_tools)) {
    $fallback_tools = [
        ["server_id" => "superset-mcp", "name" => "execute_sql", "desc" => "Ejecuta consultas SQL en datasets o bases de datos de Superset."],
        ["server_id" => "superset-mcp", "name" => "generate_excel_report", "desc" => "Genera reportes formales en formato XLSX con formato ejecutivo."],
        ["server_id" => "superset-mcp", "name" => "generate_pdf_report", "desc" => "Genera reportes PDF ejecutivos con identidad visual corporativa."],
        ["server_id" => "superset-mcp", "name" => "generate_powerpoint_presentation", "desc" => "Genera presentaciones PPTX ejecutivas en formato 16:9."],
        ["server_id" => "n8n-neolpharma", "name" => "search_workflows", "desc" => "Busca y lista flujos de trabajo en n8n segun filtros."],
        ["server_id" => "n8n-neolpharma", "name" => "execute_workflow", "desc" => "Dispara la ejecucion de un workflow por su ID."],
        ["server_id" => "oci-mcp", "name" => "oci_list_instances", "desc" => "Lista las maquinas virtuales de computo en el Tenancy de OCI."],
        ["server_id" => "oci-mcp", "name" => "oci_list_autonomous_databases", "desc" => "Consulta las bases de datos autonomas de Oracle."],
        ["server_id" => "vercel-mcp", "name" => "vercel_list_deployments", "desc" => "Lista los despliegues de aplicaciones web en Vercel."],
        ["server_id" => "gdrive-mcp", "name" => "search_drive_files", "desc" => "Busca expedientes y documentos en Google Drive corporativo."]
    ];
    foreach ($fallback_tools as $fb) {
        $sid = $fb["server_id"];
        if (isset($mcp_servers[$sid])) {
            $item = [
                "server_id"   => $sid,
                "server_name" => $mcp_servers[$sid]["name"],
                "name"        => $fb["name"],
                "desc"        => $fb["desc"],
                "schema"      => ["type" => "object", "properties" => []],
                "raw_json"    => json_encode($fb, JSON_PRETTY_PRINT)
            ];
            $mcp_servers[$sid]["tools"][] = $item;
            $all_tools[] = $item;
        }
    }
}

$total_servers = count($mcp_servers);
$total_tools   = count($all_tools);
?>

<div class="container-fluid px-0 px-md-3 py-2">

  <!-- Header Banner -->
  <div class="card mb-4 border-0 shadow-sm" style="border-radius: 14px; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff;">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 16px;">
        
        <div>
          <div class="d-flex align-items-center mb-2" style="gap: 10px;">
            <div class="d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 12px; background-color: rgba(255,255,255,0.12); border: 1.5px solid rgba(255,255,255,0.2);">
              <svg class="c-icon text-warning" style="width: 24px; height: 24px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-layers"></use>
              </svg>
            </div>
            <div>
              <h2 class="font-weight-bold mb-0" style="font-size: 1.45rem; letter-spacing: -0.02em;">Model Context Protocol (MCP) Hub</h2>
              <small style="color: #94a3b8; font-size: 0.85rem;">Centro de Mando de Servidores, Herramientas & Extensiones de IA</small>
            </div>
          </div>
          <p class="mb-0 text-light opacity-75" style="max-width: 720px; font-size: 0.88rem; line-height: 1.5;">
            El protocolo estandar abierto de Anthropic permite a los modelos y agentes de IA conectarse de forma segura con bases de datos, flujos de n8n, infraestructura OCI y herramientas operativas de Neolpharma.
          </p>
        </div>

        <div class="d-flex flex-column align-items-md-end" style="gap: 10px;">
          <!-- Indicadores de Metricas -->
          <div class="d-flex flex-wrap" style="gap: 8px;">
            <span class="badge px-3 py-2" style="background-color: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15); color: #f8fafc; font-size: 0.8rem; font-weight: 600; border-radius: 8px;">
              Servidores: <strong class="text-warning ml-1"><?php echo $total_servers; ?></strong>
            </span>
            <span class="badge px-3 py-2" style="background-color: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15); color: #f8fafc; font-size: 0.8rem; font-weight: 600; border-radius: 8px;">
              Herramientas: <strong class="text-info ml-1"><?php echo $total_tools; ?></strong>
            </span>
            <span class="badge px-3 py-2" style="background-color: #064e3b; border: 1px solid #059669; color: #6ee7b7; font-size: 0.8rem; font-weight: 600; border-radius: 8px;">
              Protocolo: JSON-RPC 2.0
            </span>
          </div>

          <!-- Acciones Externas -->
          <div class="d-flex" style="gap: 8px;">
            <a href="https://modelcontextprotocol.io" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light btn-sm font-weight-bold" style="border-radius: 8px; font-size: 0.78rem;">
              Doc Oficial MCP
            </a>
            <a href="https://github.com/modelcontextprotocol/servers" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light btn-sm font-weight-bold" style="border-radius: 8px; font-size: 0.78rem;">
              GitHub Registry
            </a>
            <button type="button" class="btn btn-warning btn-sm font-weight-bold text-dark" data-toggle="modal" data-target="#modalConfigSnippet" style="border-radius: 8px; font-size: 0.78rem;">
              mcp_config.json
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Navegacion por Pestanas del Modulo -->
  <ul class="nav nav-tabs font-weight-bold mb-4" id="mcpHubTabs" role="tablist" style="border-bottom: 2px solid #e2e8f0;">
    <li class="nav-item">
      <a class="nav-link active px-3 py-2" id="tab-servers-link" data-toggle="tab" href="#tab-servers" role="tab" style="font-size: 0.9rem; color: #334155;">
        Servidores Activos (<?php echo $total_servers; ?>)
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link px-3 py-2" id="tab-tools-link" data-toggle="tab" href="#tab-tools" role="tab" style="font-size: 0.9rem; color: #334155;">
        Directorio de Herramientas (<?php echo $total_tools; ?>)
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link px-3 py-2" id="tab-architecture-link" data-toggle="tab" href="#tab-architecture" role="tab" style="font-size: 0.9rem; color: #334155;">
        Arquitectura & Snippets
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link px-3 py-2" id="tab-repos-link" data-toggle="tab" href="#tab-repos" role="tab" style="font-size: 0.9rem; color: #334155;">
        Repositorios & SDKs
      </a>
    </li>
  </ul>

  <!-- Contenido de las Pestanas -->
  <div class="tab-content" id="mcpHubTabsContent">

    <!-- PESTANA 1: SERVIDORES MCP -->
    <div class="tab-pane fade show active" id="tab-servers" role="tabpanel">
      <div class="row">
        <?php foreach ($mcp_servers as $server_key => $srv): ?>
          <div class="col-12 col-md-6 col-xl-3 mb-4">
            <div class="card h-100 shadow-sm border-0" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important; transition: transform 0.15s ease, box-shadow 0.15s ease;">
              <div class="card-body p-3 d-flex flex-column">
                
                <!-- Encabezado de la Tarjeta -->
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <div class="d-flex align-items-center">
                    <div class="mr-2 d-flex align-items-center justify-content-center flex-shrink-0" 
                         style="width: 38px; height: 38px; border-radius: 10px; background-color: <?php echo $srv['badge_bg']; ?>; border: 1.5px solid <?php echo $srv['border_color']; ?>;">
                      <svg class="c-icon" style="width: 20px; height: 20px; color: <?php echo $srv['icon_color']; ?>;">
                        <use xlink:href="vendors/@coreui/icons/svg/free.svg#<?php echo $srv['icon']; ?>"></use>
                      </svg>
                    </div>
                    <div>
                      <h5 class="font-weight-bold mb-0 text-truncate" style="font-size: 0.96rem; color: #0f172a; max-width: 170px;" title="<?php echo htmlspecialchars($srv['name']); ?>">
                        <?php echo htmlspecialchars($srv['name']); ?>
                      </h5>
                      <small class="text-muted" style="font-size: 0.72rem;"><?php echo htmlspecialchars($srv['category']); ?></small>
                    </div>
                  </div>
                  <span class="badge" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.68rem; font-weight: 700; border-radius: 6px; padding: 3px 6px;">
                    <?php echo $srv['status']; ?>
                  </span>
                </div>

                <!-- Resumen Funcional -->
                <p class="text-muted mb-3 flex-grow-1" style="font-size: 0.8rem; line-height: 1.45;">
                  <?php echo htmlspecialchars($srv['summary']); ?>
                </p>

                <!-- Metadatos de Herramientas & Protocolo -->
                <div class="p-2 mb-3 rounded" style="background-color: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.75rem;">
                  <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Herramientas:</span>
                    <strong style="color: #0f172a;"><?php echo count($srv['tools']); ?> disponibles</strong>
                  </div>
                  <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Protocolo:</span>
                    <span class="text-secondary font-weight-bold"><?php echo htmlspecialchars($srv['protocol']); ?></span>
                  </div>
                </div>

                <!-- Botones de Accion -->
                <div class="d-flex justify-content-between align-items-center" style="gap: 6px;">
                  <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold flex-grow-1 btn-filter-tools" data-server-id="<?php echo $srv['id']; ?>" style="border-radius: 6px; font-size: 0.76rem;">
                    Ver Herramientas (<?php echo count($srv['tools']); ?>)
                  </button>
                  <a href="<?php echo htmlspecialchars($srv['doc_url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light border" style="border-radius: 6px; font-size: 0.76rem;" title="Documentacion oficial">
                    <svg class="c-icon" style="width: 12px; height: 12px;">
                      <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
                    </svg>
                  </a>
                </div>

              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- PESTANA 2: DIRECTORIO DE HERRAMIENTAS -->
    <div class="tab-pane fade" id="tab-tools" role="tabpanel">
      <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
        <div class="card-body p-3">
          
          <!-- Filtros y Buscador en Tiempo Real -->
          <div class="row align-items-center mb-3">
            <div class="col-12 col-md-5 mb-2 mb-md-0">
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text bg-white border-right-0" style="border-color: #cbd5e1; border-radius: 8px 0 0 8px;">
                    <svg class="c-icon text-muted" style="width: 14px; height: 14px;">
                      <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-magnifying-glass"></use>
                    </svg>
                  </span>
                </div>
                <input type="text" id="toolSearchInput" class="form-control border-left-0" placeholder="Buscar herramienta por nombre o descripcion..." style="border-color: #cbd5e1; border-radius: 0 8px 8px 0; font-size: 0.85rem;">
              </div>
            </div>
            
            <div class="col-12 col-md-7">
              <div class="d-flex flex-wrap align-items-center justify-content-md-end" style="gap: 6px;" id="serverPillsFilter">
                <button type="button" class="btn btn-sm btn-dark font-weight-bold pill-filter active" data-filter="all" style="border-radius: 16px; font-size: 0.74rem;">
                  Todos (<?php echo $total_tools; ?>)
                </button>
                <?php foreach ($mcp_servers as $s_id => $s_data): ?>
                  <button type="button" class="btn btn-sm btn-light border font-weight-bold pill-filter" data-filter="<?php echo $s_id; ?>" style="border-radius: 16px; font-size: 0.74rem;">
                    <?php echo htmlspecialchars($s_data['name']); ?> (<?php echo count($s_data['tools']); ?>)
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Contador de Resultados -->
          <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <small class="text-muted font-weight-bold" id="toolsMatchCount">Mostrando <?php echo $total_tools; ?> herramientas registradas</small>
            <button type="button" class="btn btn-sm btn-link text-muted p-0" id="resetToolFilters" style="font-size: 0.75rem; text-decoration: none;">
              Restablecer filtros
            </button>
          </div>

          <!-- Tabla / Lista de Herramientas -->
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="toolsTable" style="border: 1px solid #e2e8f0; border-radius: 8px;">
              <thead style="background-color: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                <tr>
                  <th style="width: 25%;">Herramienta</th>
                  <th style="width: 22%;">Servidor MCP</th>
                  <th style="width: 43%;">Descripcion Funcional</th>
                  <th style="width: 10%; text-align: center;">Esquema</th>
                </tr>
              </thead>
              <tbody style="font-size: 0.84rem;">
                <?php foreach ($all_tools as $idx => $t): ?>
                  <tr class="tool-row" data-server="<?php echo htmlspecialchars($t['server_id']); ?>" data-tool-name="<?php echo strtolower(htmlspecialchars($t['name'])); ?>" data-tool-desc="<?php echo strtolower(htmlspecialchars($t['desc'])); ?>">
                    
                    <!-- Nombre de Herramienta -->
                    <td>
                      <div class="d-flex align-items-center">
                        <code class="px-2 py-1 text-primary font-weight-bold rounded" style="background-color: #eff6ff; border: 1px solid #bfdbfe; font-size: 0.8rem;">
                          <?php echo htmlspecialchars($t['name']); ?>
                        </code>
                      </div>
                    </td>

                    <!-- Servidor MCP -->
                    <td>
                      <span class="badge" style="background-color: <?php echo isset($mcp_servers[$t['server_id']]) ? $mcp_servers[$t['server_id']]['badge_bg'] : '#f1f5f9'; ?>; color: <?php echo isset($mcp_servers[$t['server_id']]) ? $mcp_servers[$t['server_id']]['badge_color'] : '#334155'; ?>; font-size: 0.74rem; font-weight: 600; border-radius: 6px; padding: 4px 8px;">
                        <?php echo htmlspecialchars($t['server_name']); ?>
                      </span>
                    </td>

                    <!-- Descripcion -->
                    <td>
                      <span class="text-secondary" style="line-height: 1.4;">
                        <?php echo htmlspecialchars($t['desc']); ?>
                      </span>
                    </td>

                    <!-- Accion Esquema JSON -->
                    <td class="text-center">
                      <button type="button" class="btn btn-sm btn-outline-secondary btn-view-schema" data-tool-name="<?php echo htmlspecialchars($t['name']); ?>" data-server-name="<?php echo htmlspecialchars($t['server_name']); ?>" data-schema="<?php echo htmlspecialchars(json_encode($t['schema']), ENT_QUOTES, 'UTF-8'); ?>" style="border-radius: 6px; font-size: 0.72rem; padding: 3px 8px;">
                        JSON
                      </button>
                    </td>

                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>

    <!-- PESTANA 3: ARQUITECTURA & SNIPPETS -->
    <div class="tab-pane fade" id="tab-architecture" role="tabpanel">
      <div class="row">
        
        <!-- Tarjeta de Diagrama de Arquitectura -->
        <div class="col-12 col-lg-6 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4">
              <h5 class="font-weight-bold mb-3" style="color: #0f172a;">Arquitectura Model Context Protocol (MCP)</h5>
              <p class="text-muted" style="font-size: 0.85rem; line-height: 1.5;">
                MCP resuelve el problema de integracion M x N. En lugar de escribir un conector especifico para cada LLM o modelo, cada sistema expone un servidor MCP estandarizado bajo JSON-RPC 2.0.
              </p>

              <!-- Diagrama Conceptual en Bloques -->
              <div class="p-3 my-3 rounded" style="background-color: #f8fafc; border: 1.5px solid #e2e8f0;">
                
                <!-- Nivel 1: Modelos & Agentes -->
                <div class="text-center p-2 mb-2 rounded font-weight-bold" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc; font-size: 0.82rem;">
                  Clientes MCP: DeepSeek / Claude / Antigravity / Agent Platform
                </div>

                <div class="text-center text-muted my-1 font-weight-bold" style="font-size: 0.8rem;">
                  | JSON-RPC 2.0 (STDIO / HTTP-SSE) |
                </div>

                <!-- Nivel 2: Servidores MCP Neolpharma -->
                <div class="row no-gutters mb-2" style="gap: 4px;">
                  <div class="col text-center p-2 rounded" style="background-color: #ffedd5; color: #c2410c; border: 1px solid #fdba74; font-size: 0.74rem; font-weight: 700;">
                    n8n MCP
                  </div>
                  <div class="col text-center p-2 rounded" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc; font-size: 0.74rem; font-weight: 700;">
                    Superset MCP
                  </div>
                  <div class="col text-center p-2 rounded" style="background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; font-size: 0.74rem; font-weight: 700;">
                    OCI Cloud MCP
                  </div>
                  <div class="col text-center p-2 rounded" style="background-color: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; font-size: 0.74rem; font-weight: 700;">
                    Vercel MCP
                  </div>
                </div>

                <div class="text-center text-muted my-1 font-weight-bold" style="font-size: 0.8rem;">
                  | Autenticacion Segura & APIs Nativas |
                </div>

                <!-- Nivel 3: Sistemas de Informacion -->
                <div class="text-center p-2 rounded font-weight-bold" style="background-color: #ecfdf5; color: #047857; border: 1px solid #86efac; font-size: 0.82rem;">
                  Sistemas Empresariales: PostgreSQL, Oracle DB, APIs Internas, Cloudflare, Drive
                </div>

              </div>

              <div class="alert alert-info py-2 px-3 mb-0 border-0" style="background-color: #f0fdf4; color: #166534; border-left: 4px solid #16a34a !important; font-size: 0.8rem;">
                <strong>Seguridad Garantizada:</strong> Las credenciales y llaves de acceso residen exclusivamente en el servidor local o gateway; el modelo de lenguaje solo recibe el contexto solicitado y nunca las llaves maestras.
              </div>

            </div>
          </div>
        </div>

        <!-- Tarjeta de Snippet mcp_config.json -->
        <div class="col-12 col-lg-6 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="font-weight-bold mb-0" style="color: #0f172a;">Configuracion mcp_config.json</h5>
                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" id="btnCopySnippet" style="border-radius: 6px; font-size: 0.76rem;">
                  Copiar Configuracion
                </button>
              </div>
              <p class="text-muted mb-3" style="font-size: 0.82rem;">
                Fragmento listo para incorporar en clientes MCP (Claude Desktop, Antigravity IDE, Cursor o gateway de agentes).
              </p>

              <!-- Bloque de Codigo Pre -->
              <pre class="p-3 rounded flex-grow-1 mb-0" id="codeSnippetBox" style="background-color: #0f172a; color: #38bdf8; font-family: monospace; font-size: 0.78rem; border: 1px solid #334155; overflow-x: auto; max-height: 380px;"><code>{
  "mcpServers": {
    "n8n-neolpharma": {
      "command": "node",
      "args": ["C:/mcp-servers/n8n/dist/index.js"],
      "env": {
        "N8N_API_URL": "https://neolpharma.app.n8n.cloud/api/v1",
        "N8N_API_KEY": "TU_API_KEY_N8N"
      }
    },
    "superset-mcp": {
      "command": "python",
      "args": ["-m", "superset_mcp"],
      "env": {
        "SUPERSET_BASE_URL": "https://bi.psicofarma.tech",
        "SUPERSET_DATABASE_ID": "5"
      }
    },
    "oci-mcp": {
      "command": "python",
      "args": ["-m", "oci_mcp"],
      "env": {
        "OCI_CONFIG_FILE": "~/.oci/config",
        "OCI_PROFILE": "DEFAULT"
      }
    },
    "vercel-mcp": {
      "command": "npx",
      "args": ["-y", "@vercel/mcp-server"],
      "env": {
        "VERCEL_API_TOKEN": "TU_VERCEL_TOKEN"
      }
    }
  }
}</code></pre>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- PESTANA 4: REPOSITORIOS & SDKS -->
    <div class="tab-pane fade" id="tab-repos" role="tabpanel">
      <div class="row">
        
        <!-- Repo 1: Especificacion Oficial MCP -->
        <div class="col-12 col-md-6 col-lg-4 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-center mb-2">
                <div class="mr-3 p-2 rounded" style="background-color: #f1f5f9; border: 1px solid #cbd5e1;">
                  <svg class="c-icon text-dark" style="width: 24px; height: 24px;">
                    <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-code"></use>
                  </svg>
                </div>
                <div>
                  <h6 class="font-weight-bold mb-0" style="color: #0f172a;">MCP Specification</h6>
                  <small class="text-muted">modelcontextprotocol/specification</small>
                </div>
              </div>
              <p class="text-muted flex-grow-1" style="font-size: 0.82rem; line-height: 1.45;">
                Especificacion formal del estandar Model Context Protocol creada por Anthropic, documentando el ciclo de vida de conexion, primitivas (Tools, Resources, Prompts) y esquemas JSON-RPC.
              </p>
              <a href="https://github.com/modelcontextprotocol/specification" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark font-weight-bold" style="border-radius: 6px;">
                Ver en GitHub
              </a>
            </div>
          </div>
        </div>

        <!-- Repo 2: Repositorio Oficial de Servidores -->
        <div class="col-12 col-md-6 col-lg-4 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-center mb-2">
                <div class="mr-3 p-2 rounded" style="background-color: #e0f2fe; border: 1px solid #7dd3fc;">
                  <svg class="c-icon text-primary" style="width: 24px; height: 24px;">
                    <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-layers"></use>
                  </svg>
                </div>
                <div>
                  <h6 class="font-weight-bold mb-0" style="color: #0f172a;">MCP Reference Servers</h6>
                  <small class="text-muted">modelcontextprotocol/servers</small>
                </div>
              </div>
              <p class="text-muted flex-grow-1" style="font-size: 0.82rem; line-height: 1.45;">
                Catalogo oficial de servidores de referencia implementados por la comunidad (PostgreSQL, Filesystem, SQLite, Git, Slack, Memory, Puppeteer, Sentry, Brave Search).
              </p>
              <a href="https://github.com/modelcontextprotocol/servers" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 6px;">
                Ver Servidores Comunitarios
              </a>
            </div>
          </div>
        </div>

        <!-- Repo 3: Python SDK -->
        <div class="col-12 col-md-6 col-lg-4 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-center mb-2">
                <div class="mr-3 p-2 rounded" style="background-color: #fef3c7; border: 1px solid #fcd34d;">
                  <svg class="c-icon text-warning" style="width: 24px; height: 24px;">
                    <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-terminal"></use>
                  </svg>
                </div>
                <div>
                  <h6 class="font-weight-bold mb-0" style="color: #0f172a;">Python SDK</h6>
                  <small class="text-muted">modelcontextprotocol/python-sdk</small>
                </div>
              </div>
              <p class="text-muted flex-grow-1" style="font-size: 0.82rem; line-height: 1.45;">
                Libreria oficial en Python (mcp) para construir servidores rapidos con decoradores @mcp.tool() o clientes para conectar modelos de lenguaje a bases de datos y scripts internos.
              </p>
              <a href="https://github.com/modelcontextprotocol/python-sdk" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-warning text-dark font-weight-bold" style="border-radius: 6px;">
                Ver SDK Python
              </a>
            </div>
          </div>
        </div>

        <!-- Repo 4: TypeScript SDK -->
        <div class="col-12 col-md-6 col-lg-4 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-center mb-2">
                <div class="mr-3 p-2 rounded" style="background-color: #eff6ff; border: 1px solid #bfdbfe;">
                  <svg class="c-icon text-info" style="width: 24px; height: 24px;">
                    <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-code"></use>
                  </svg>
                </div>
                <div>
                  <h6 class="font-weight-bold mb-0" style="color: #0f172a;">TypeScript SDK</h6>
                  <small class="text-muted">modelcontextprotocol/typescript-sdk</small>
                </div>
              </div>
              <p class="text-muted flex-grow-1" style="font-size: 0.82rem; line-height: 1.45;">
                SDK en TypeScript/Node.js para crear herramientas corporativas con soporte completo de tipos e integracion con Express, Fastify o CLI.
              </p>
              <a href="https://github.com/modelcontextprotocol/typescript-sdk" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info font-weight-bold" style="border-radius: 6px;">
                Ver SDK TypeScript
              </a>
            </div>
          </div>
        </div>

        <!-- Repo 5: Documentacion Oficial -->
        <div class="col-12 col-md-6 col-lg-4 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-center mb-2">
                <div class="mr-3 p-2 rounded" style="background-color: #dcfce7; border: 1px solid #86efac;">
                  <svg class="c-icon text-success" style="width: 24px; height: 24px;">
                    <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-description"></use>
                  </svg>
                </div>
                <div>
                  <h6 class="font-weight-bold mb-0" style="color: #0f172a;">Guia & Arquitectura</h6>
                  <small class="text-muted">modelcontextprotocol.io</small>
                </div>
              </div>
              <p class="text-muted flex-grow-1" style="font-size: 0.82rem; line-height: 1.45;">
                Portal con tutoriales paso a paso, integracion con Claude Desktop, transporte SSE sobre HTTP y estandares de desarrollo seguro para servidores empresariales.
              </p>
              <a href="https://modelcontextprotocol.io/introduction" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success font-weight-bold" style="border-radius: 6px;">
                Visitar Documentacion
              </a>
            </div>
          </div>
        </div>

        <!-- Repo 6: Plantilla Interna Neolpharma -->
        <div class="col-12 col-md-6 col-lg-4 mb-4">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-center mb-2">
                <div class="mr-3 p-2 rounded" style="background-color: #ffedd5; border: 1px solid #fdba74;">
                  <svg class="c-icon" style="width: 24px; height: 24px; color: #ea580c;">
                    <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-puzzle"></use>
                  </svg>
                </div>
                <div>
                  <h6 class="font-weight-bold mb-0" style="color: #0f172a;">Crear Nuevo MCP</h6>
                  <small class="text-muted">Estandar Interno Psicofarma</small>
                </div>
              </div>
              <p class="text-muted flex-grow-1" style="font-size: 0.82rem; line-height: 1.45;">
                Para conectar un nuevo sistema (SAP, ERP, Base de Datos local), crea una carpeta en tu repositorio de extensiones con las definiciones de herramientas en formato JSON Schema y el runtime correspondiente.
              </p>
              <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" data-toggle="modal" data-target="#modalConfigSnippet" style="border-radius: 6px;">
                Consultar Plantilla
              </button>
            </div>
          </div>
        </div>

      </div>
    </div>

  </div>

</div>

<!-- MODAL: DETALLES DE ESQUEMA JSON DE HERRAMIENTA -->
<div class="modal fade" id="modalToolSchema" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="border-radius: 14px; border: 1.5px solid #cbd5e1;">
      <div class="modal-header py-3 px-4" style="background-color: #f8fafc; border-bottom: 1.5px solid #e2e8f0;">
        <div>
          <h5 class="modal-title font-weight-bold mb-0" id="schemaModalTitle" style="color: #0f172a;">Esquema de Herramienta</h5>
          <small class="text-muted" id="schemaModalSubtitle">Parametros de entrada y especificaciones de llamada</small>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="small font-weight-bold text-muted text-uppercase">Parametros JSON Schema</span>
          <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnCopySchema" style="font-size: 0.72rem; border-radius: 4px;">
            Copiar Esquema
          </button>
        </div>
        <pre class="p-3 rounded mb-0" id="schemaModalCode" style="background-color: #0f172a; color: #38bdf8; font-family: monospace; font-size: 0.8rem; max-height: 420px; overflow-y: auto; border: 1px solid #334155;"><code></code></pre>
      </div>
      <div class="modal-footer py-2 px-4" style="background-color: #f8fafc; border-top: 1.5px solid #e2e8f0;">
        <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal" style="border-radius: 6px;">
          Cerrar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: SNIPPET mcp_config.json -->
<div class="modal fade" id="modalConfigSnippet" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="border-radius: 14px; border: 1.5px solid #cbd5e1;">
      <div class="modal-header py-3 px-4" style="background-color: #f8fafc; border-bottom: 1.5px solid #e2e8f0;">
        <div>
          <h5 class="modal-title font-weight-bold mb-0" style="color: #0f172a;">Plantilla mcp_config.json</h5>
          <small class="text-muted">Copia este archivo para enlazar los servidores en tu entorno de desarrollo</small>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
        <p class="text-muted small mb-2">
          Coloca esta configuracion en tu archivo local <code>.gemini/config/mcp_config.json</code>, <code>claude_desktop_config.json</code> o en el ajuste de MCP de tu cliente de IA preferido:
        </p>
        <pre class="p-3 rounded mb-0" style="background-color: #0f172a; color: #38bdf8; font-family: monospace; font-size: 0.8rem; max-height: 400px; overflow-y: auto; border: 1px solid #334155;"><code id="modalSnippetCode">{
  "mcpServers": {
    "n8n-neolpharma": {
      "command": "node",
      "args": ["C:/mcp/n8n/index.js"],
      "env": {
        "N8N_API_URL": "https://neolpharma.app.n8n.cloud/api/v1",
        "N8N_API_KEY": "REEMPLAZAR_CON_TU_KEY"
      }
    },
    "superset-mcp": {
      "command": "python",
      "args": ["-m", "superset_mcp"],
      "env": {
        "SUPERSET_BASE_URL": "https://bi.psicofarma.tech",
        "SUPERSET_DATABASE_ID": "5"
      }
    },
    "oci-mcp": {
      "command": "python",
      "args": ["-m", "oci_mcp"],
      "env": {
        "OCI_CONFIG_FILE": "~/.oci/config",
        "OCI_PROFILE": "DEFAULT"
      }
    },
    "vercel-mcp": {
      "command": "npx",
      "args": ["-y", "@vercel/mcp-server"],
      "env": {
        "VERCEL_API_TOKEN": "REEMPLAZAR_CON_TU_TOKEN"
      }
    },
    "gdrive-mcp": {
      "command": "npx",
      "args": ["-y", "@modelcontextprotocol/server-gdrive"]
    }
  }
}</code></pre>
      </div>
      <div class="modal-footer py-2 px-4" style="background-color: #f8fafc; border-top: 1.5px solid #e2e8f0;">
        <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold" id="btnCopyModalSnippet" style="border-radius: 6px;">
          Copiar al Portapapeles
        </button>
        <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal" style="border-radius: 6px;">
          Cerrar
        </button>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPTS INTERACTIVOS DE BUSQUEDA Y FILTRADO -->
<script>
$(document).ready(function() {

  // Filtro de texto y servidor
  var currentServerFilter = 'all';

  function filterTools() {
    var query = $('#toolSearchInput').val().toLowerCase().trim();
    var visibleCount = 0;

    $('.tool-row').each(function() {
      var row = $(this);
      var rowServer = row.attr('data-server');
      var rowName   = row.attr('data-tool-name') || '';
      var rowDesc   = row.attr('data-tool-desc') || '';

      var matchesServer = (currentServerFilter === 'all' || rowServer === currentServerFilter);
      var matchesQuery  = (query === '' || rowName.indexOf(query) !== -1 || rowDesc.indexOf(query) !== -1);

      if (matchesServer && matchesQuery) {
        row.show();
        visibleCount++;
      } else {
        row.hide();
      }
    });

    $('#toolsMatchCount').text('Mostrando ' + visibleCount + ' herramientas');
  }

  // Busqueda en tiempo real
  $('#toolSearchInput').on('keyup', function() {
    filterTools();
  });

  // Filtro por botones pill
  $('.pill-filter').on('click', function() {
    $('.pill-filter').removeClass('btn-dark active').addClass('btn-light');
    $(this).removeClass('btn-light').addClass('btn-dark active');
    currentServerFilter = $(this).attr('data-filter');
    filterTools();
  });

  // Boton desde tarjeta de servidor hacia pestaña de herramientas
  $('.btn-filter-tools').on('click', function() {
    var targetServer = $(this).attr('data-server-id');
    $('#tab-tools-link').tab('show');
    $('.pill-filter').removeClass('btn-dark active').addClass('btn-light');
    $('.pill-filter[data-filter="' + targetServer + '"]').removeClass('btn-light').addClass('btn-dark active');
    currentServerFilter = targetServer;
    $('#toolSearchInput').val('');
    filterTools();
  });

  // Restablecer filtros
  $('#resetToolFilters').on('click', function() {
    $('#toolSearchInput').val('');
    currentServerFilter = 'all';
    $('.pill-filter').removeClass('btn-dark active').addClass('btn-light');
    $('.pill-filter[data-filter="all"]').removeClass('btn-light').addClass('btn-dark active');
    filterTools();
  });

  // Modal de Esquema JSON
  $('.btn-view-schema').on('click', function() {
    var toolName   = $(this).attr('data-tool-name');
    var serverName = $(this).attr('data-server-name');
    var schemaRaw  = $(this).attr('data-schema');

    $('#schemaModalTitle').text(toolName);
    $('#schemaModalSubtitle').text('Servidor: ' + serverName);

    try {
      var parsed = JSON.parse(schemaRaw);
      $('#schemaModalCode code').text(JSON.stringify(parsed, null, 2));
    } catch(e) {
      $('#schemaModalCode code').text(schemaRaw);
    }

    $('#modalToolSchema').modal('show');
  });

  // Copiar esquema en modal
  $('#btnCopySchema').on('click', function() {
    var textToCopy = $('#schemaModalCode code').text();
    navigator.clipboard.writeText(textToCopy).then(function() {
      var original = $('#btnCopySchema').text();
      $('#btnCopySchema').text('Copiado');
      setTimeout(function() { $('#btnCopySchema').text(original); }, 2000);
    });
  });

  // Copiar Snippet mcp_config.json
  $('#btnCopySnippet, #btnCopyModalSnippet').on('click', function() {
    var btn = $(this);
    var snippetText = $('#codeSnippetBox code').text() || $('#modalSnippetCode').text();
    navigator.clipboard.writeText(snippetText).then(function() {
      var original = btn.text();
      btn.text('Copiado');
      setTimeout(function() { btn.text(original); }, 2000);
    });
  });

});
</script>
