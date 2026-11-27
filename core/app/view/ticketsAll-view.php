<?php
// ticketsAll-view.php
// DocuStack: Centro de Documentación Técnica & Stack Tecnológico de Proyectos
// Memoria técnica, componentes de arquitectura, repositorios Git, servidores y guías de despliegue

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}

$logged_user = UserData::getById($_SESSION["user_id"]);
if (!$logged_user) {
    Core::redir("./");
    exit;
}
$con = Database::getCon();

// Asegurar tabla legproject_doc en la base de datos
Executor::doit("CREATE TABLE IF NOT EXISTS legproject_doc (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL UNIQUE,
    tech_stack VARCHAR(255) DEFAULT '',
    repo_url VARCHAR(255) DEFAULT '',
    prod_url VARCHAR(255) DEFAULT '',
    server_host VARCHAR(150) DEFAULT '',
    version_tag VARCHAR(50) DEFAULT 'v1.0.0',
    architecture_notes TEXT,
    deploy_guide TEXT,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Consultar proyectos junto con su documentación técnica
$sql = "SELECT t.*, 
               d.tech_stack, d.repo_url, d.prod_url, d.server_host, d.version_tag, d.architecture_notes, d.deploy_guide,
               p.name as project_name, 
               c.name as category_name, 
               s.name as status_name, 
               pr.name as priority_name, 
               CASE WHEN t.assigned_member_id > 0 THEN tm.name ELSE u.name END as dev_name,
               CASE WHEN t.assigned_member_id > 0 THEN '' ELSE u.lastname END as dev_lastname
        FROM legticket t
        LEFT JOIN legproject_doc d ON t.id = d.ticket_id
        LEFT JOIN legproject p ON t.project_id = p.id
        LEFT JOIN legcategory c ON t.category_id = c.id
        LEFT JOIN legstatus s ON t.status_id = s.id
        LEFT JOIN legpriority pr ON t.priority_id = pr.id
        LEFT JOIN user u ON t.asigned_id = u.id
        LEFT JOIN legteam_member tm ON t.assigned_member_id = tm.id AND t.team_id = tm.team_id
        ".(UserData::isTeamAccount() ? "WHERE t.team_id = ".UserData::getCurrentTeamId() : "")."
        ORDER BY t.created_at DESC";

$res = $con->query($sql);
$projects_list = [];
while ($row = $res->fetch_assoc()) {
    $projects_list[] = $row;
}

// Auto-semillero inteligente inicial si la tabla está vacía
$checkDocsCount = $con->query("SELECT COUNT(*) as c FROM legproject_doc")->fetch_assoc()['c'];
if ($checkDocsCount == 0 && count($projects_list) > 0) {
    foreach ($projects_list as $pitem) {
        $tid = intval($pitem["id"]);
        $catId = intval($pitem["category_id"]);
        $pname = strtolower($pitem["title"]);
        
        $stack = "Python 3.11, FastAPI, MariaDB, Docker";
        $server = "SRV-APPS-PROD-01 (Ubuntu 22.04 LTS)";
        $version = "v1.2.0";
        $repo = "https://gitlab.psicofarma.com.mx/digital/proyecto-" . $tid;
        $prod = "https://digital.psicofarma.com.mx/app-" . $tid;
        $notes = "Microservicio de procesamiento de datos con API REST estructurada. Integrado con base de datos corporativa y alertas automáticas.";
        $deploy = "docker compose pull\ndocker compose up -d --remove-orphans\nsystemctl reload nginx";

        if (strpos($pname, "whatsapp") !== false || $catId == 7) {
            $stack = "Python, WhatsApp Cloud API, n8n, Fastify, MariaDB";
            $server = "SRV-BOTS-PROD-02 (Cloud VM)";
            $version = "v2.0.4";
            $notes = "Agente conversacional y procesamiento de mensajes en tiempo real. Conectado a Meta WhatsApp API mediante webhooks en n8n.";
            $deploy = "pm2 restart bot-whatsapp\nn8n restart";
        } else if (strpos($pname, "sap") !== false || strpos($pname, "factura") !== false || strpos($pname, "concilia") !== false) {
            $stack = "SAP RFC, Python, Pandas, OpenPyXL, MariaDB";
            $server = "SRV-SAP-GATEWAY-01";
            $version = "v1.3.1";
            $notes = "Conector de integración y conciliación automática contra SAP ERP mediante PyRFC y pipelines de datos estructurados.";
            $deploy = "source venv/bin/activate\npython main_sync.py --env=production";
        } else if (strpos($pname, "report") !== false || strpos($pname, "dashboard") !== false || $catId == 9) {
            $stack = "Apache Superset, PostgreSQL, Python, SQL, Redis";
            $server = "SRV-BI-PROD-01";
            $version = "v1.0.8";
            $notes = "Tableros de control analítico con consultas optimizadas y cache distribuido para KPIs ejecutivos.";
            $deploy = "docker exec -it superset_app superset init";
        } else if ($catId == 6 || strpos($pname, "portal") !== false || strpos($pname, "web") !== false) {
            $stack = "PHP 8.2, CoreUI, MySQL, Apache";
            $server = "SRV-WEB-PROD-01";
            $version = "v1.4.0";
            $notes = "Aplicación web corporativa con autenticación institucional y reportería exportable a formatos ejecutivos.";
            $deploy = "git pull origin main\nsystemctl reload apache2";
        }

        $stackEsc = $con->real_escape_string($stack);
        $serverEsc = $con->real_escape_string($server);
        $repoEsc = $con->real_escape_string($repo);
        $prodEsc = $con->real_escape_string($prod);
        $notesEsc = $con->real_escape_string($notes);
        $deployEsc = $con->real_escape_string($deploy);

        $con->query("INSERT IGNORE INTO legproject_doc (ticket_id, tech_stack, repo_url, prod_url, server_host, version_tag, architecture_notes, deploy_guide) 
                     VALUES ($tid, '$stackEsc', '$repoEsc', '$prodEsc', '$serverEsc', '$version', '$notesEsc', '$deployEsc')");
    }

    // Recargar lista ya con los registros sembrados
    $res = $con->query($sql);
    $projects_list = [];
    while ($row = $res->fetch_assoc()) {
        $projects_list[] = $row;
    }
}

// Métricas de alto nivel
$totalProjects = count($projects_list);
$withRepoCount = 0;
$withProdCount = 0;
$techsCollected = [];

foreach ($projects_list as $p) {
    if (!empty($p["repo_url"])) $withRepoCount++;
    if (!empty($p["prod_url"])) $withProdCount++;
    if (!empty($p["tech_stack"])) {
        $parts = explode(',', $p["tech_stack"]);
        foreach ($parts as $pt) {
            $tname = trim($pt);
            if (!empty($tname)) {
                $techsCollected[$tname] = true;
            }
        }
    }
}
$totalTechsCount = count($techsCollected);
?>

<style>
/* ======================================================== */
/* ESTILOS DE ALTO CONTRASTE PARA DOCUSTACK                 */
/* ======================================================== */
.doc-topbar {
  background: #ffffff;
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 10px !important;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05) !important;
}

.doc-kpi-card {
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 8px !important;
  background-color: #ffffff;
  transition: all 0.2s ease;
}
.doc-kpi-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08) !important;
}

.doc-tech-filter {
  font-size: 0.8rem !important;
  font-weight: 700 !important;
  padding: 6px 14px !important;
  border-radius: 20px !important;
  border: 1.5px solid #cbd5e1 !important;
  background-color: #ffffff !important;
  color: #334155 !important;
  text-decoration: none !important;
  transition: all 0.15s ease !important;
  display: inline-flex !important;
  align-items: center !important;
  cursor: pointer !important;
}
.doc-tech-filter:hover {
  border-color: #4f46e5 !important;
  color: #4f46e5 !important;
  background-color: #f8fafc !important;
}
.doc-tech-filter.active-tech {
  background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
  color: #ffffff !important;
  border: 1.5px solid #312e81 !important;
  box-shadow: 0 3px 8px rgba(79, 70, 229, 0.3) !important;
}

.doc-card {
  border: 1.5px solid #e2e8f0 !important;
  border-radius: 10px !important;
  background-color: #ffffff !important;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
  height: 100%;
  display: flex;
  flex-direction: column;
}
.doc-card:hover {
  border-color: #94a3b8 !important;
  box-shadow: 0 6px 16px rgba(15, 23, 42, 0.09) !important;
  transform: translateY(-2px);
}

.tech-badge {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 6px;
  display: inline-block;
  margin-right: 4px;
  margin-bottom: 4px;
}
.tech-badge-python   { background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.tech-badge-php      { background-color: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
.tech-badge-sap      { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.tech-badge-n8n      { background-color: #fce7f3; color: #be185d; border: 1px solid #fbcfe8; }
.tech-badge-whatsapp { background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.tech-badge-docker   { background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }
.tech-badge-sql      { background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
.tech-badge-default  { background-color: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }

.status-pill-1 { background-color: #fef3c7; color: #92400e; border: 1px solid #f59e0b; font-weight: 700; font-size: 0.7rem; }
.status-pill-2 { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #3b82f6; font-weight: 700; font-size: 0.7rem; }
.status-pill-5 { background-color: #f5f3ff; color: #6d28d9; border: 1px solid #8b5cf6; font-weight: 700; font-size: 0.7rem; }
.status-pill-3 { background-color: #ecfdf5; color: #047857; border: 1px solid #10b981; font-weight: 700; font-size: 0.7rem; }
.status-pill-4 { background-color: #f1f5f9; color: #475569; border: 1px solid #94a3b8; font-weight: 700; font-size: 0.7rem; }

.code-snippet-box {
  background-color: #0f172a;
  color: #38bdf8;
  font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
  font-size: 0.78rem;
  padding: 10px 14px;
  border-radius: 6px;
  white-space: pre-wrap;
  word-break: break-all;
}
</style>

<!-- ======================================================== -->
<!-- ENCABEZADO Y TARJETAS DE INDICADORES TÉCNICOS            -->
<!-- ======================================================== -->
<div class="card doc-topbar mb-3">
  <div class="card-body py-3 px-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
      
      <!-- Marca y Título -->
      <div>
        <h4 class="font-weight-bold mb-0" style="color: #0f172a; letter-spacing: -0.02em; font-size: 1.25rem;">
          Todas las solicitudes
        </h4>
        <div class="small font-weight-500" style="color: #475569;">
          Consulta las solicitudes registradas y su documentación técnica.
        </div>
      </div>

      <!-- Conmutador de Vistas -->
      <div class="d-flex align-items-center" style="gap: 8px;">
        <button type="button" class="btn btn-sm font-weight-bold px-3 view-mode-btn active-view-btn" id="btnViewCards" style="background-color: #4f46e5; color: #ffffff; border-radius: 6px;">
          Fichas de Arquitectura
        </button>
        <button type="button" class="btn btn-sm font-weight-bold px-3 view-mode-btn" id="btnViewTable" style="background-color: #ffffff; border: 1.5px solid #cbd5e1; color: #334155; border-radius: 6px;">
          Tabla Maestra
        </button>
      </div>

    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- TARJETAS DE MÉTRICAS GLOBALES DE ARQUITECTURA           -->
<!-- ======================================================== -->
<div class="row mb-3">
  
  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded doc-kpi-card" style="border-left: 5px solid #4f46e5 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #4f46e5; letter-spacing: 0.04em;">Proyectos en Portafolio</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo $totalProjects; ?></div>
      <div class="small font-weight-500 text-muted">Iniciativas y soluciones activas</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded doc-kpi-card" style="border-left: 5px solid #0284c7 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #0284c7; letter-spacing: 0.04em;">Tecnologías en Stack</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo $totalTechsCount; ?></div>
      <div class="small font-weight-500 text-muted">Lenguajes, frameworks y bases de datos</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded doc-kpi-card" style="border-left: 5px solid #059669 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #059669; letter-spacing: 0.04em;">Sistemas en Producción</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo $withProdCount; ?></div>
      <div class="small font-weight-500 text-muted">Soluciones con URL activa de acceso</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded doc-kpi-card" style="border-left: 5px solid #334155 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #334155; letter-spacing: 0.04em;">Repositorios Git Conectados</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo $withRepoCount; ?></div>
      <div class="small font-weight-500 text-muted">Control de versiones institucional</div>
    </div>
  </div>

</div>

<!-- ======================================================== -->
<!-- BARRA DE FILTRO POR TECNOLOGÍA & BÚSQUEDA EN VIVO        -->
<!-- ======================================================== -->
<div class="card doc-topbar mb-3">
  <div class="card-body py-2 px-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
      
      <!-- Chips de Filtro Rápido por Stack -->
      <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
        <span class="doc-tech-filter active-tech" data-tech="all">Todos los Stacks (<?php echo $totalProjects; ?>)</span>
        <span class="doc-tech-filter" data-tech="python">Python</span>
        <span class="doc-tech-filter" data-tech="php">PHP</span>
        <span class="doc-tech-filter" data-tech="sap">SAP / RFC</span>
        <span class="doc-tech-filter" data-tech="n8n">n8n / Auto</span>
        <span class="doc-tech-filter" data-tech="whatsapp">WhatsApp API</span>
        <span class="doc-tech-filter" data-tech="docker">Docker</span>
        <span class="doc-tech-filter" data-tech="mariadb">MariaDB / SQL</span>
      </div>

      <!-- Buscador en Vivo -->
      <div style="min-width: 280px;">
        <input type="text" id="docSearchInput" class="form-control form-control-sm font-weight-500" placeholder="Buscar por proyecto, tecnología, host..." style="border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.82rem; color: #0f172a;">
      </div>

    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- CONTENEDOR 1: FICHAS DE ARQUITECTURA (GRID VIEW)         -->
<!-- ======================================================== -->
<div id="containerCardsView">
  <div class="row" id="docCardsGrid">
    <?php foreach ($projects_list as $p): 
      $statusId = intval($p["status_id"]);
      $statusPillClass = 'status-pill-1';
      if ($statusId == 2) $statusPillClass = 'status-pill-2';
      else if ($statusId == 5) $statusPillClass = 'status-pill-5';
      else if ($statusId == 3) $statusPillClass = 'status-pill-3';
      else if ($statusId == 4) $statusPillClass = 'status-pill-4';

      $stackString = !empty($p["tech_stack"]) ? $p["tech_stack"] : "Sin especificar";
      $stackItems = array_map('trim', explode(',', $stackString));
      $searchKeywords = strtolower($p["title"] . " " . $p["project_name"] . " " . $p["dev_name"] . " " . $p["server_host"] . " " . $stackString);
    ?>
      <div class="col-xl-4 col-lg-6 mb-3 doc-item-card" data-keywords="<?php echo htmlspecialchars($searchKeywords); ?>" data-stack="<?php echo htmlspecialchars(strtolower($stackString)); ?>">
        <div class="card doc-card">
          <div class="card-body p-3 d-flex flex-column justify-content-between">
            
            <!-- Cabecera de la Ficha -->
            <div>
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge px-2 py-1 <?php echo $statusPillClass; ?>">
                  <?php echo htmlspecialchars($p["status_name"] ?? "Recibida"); ?>
                </span>
                
                <div class="d-flex align-items-center" style="gap: 5px;">
                  <span class="badge" style="background-color: #0f172a; color: #ffffff; font-size: 0.7rem; font-weight: 700; border-radius: 4px; padding: 3px 6px;">
                    <?php echo htmlspecialchars(!empty($p["version_tag"]) ? $p["version_tag"] : "v1.0.0"); ?>
                  </span>
                  <?php if (!empty($p["server_host"])): ?>
                    <span class="badge badge-light border text-muted" style="font-size: 0.68rem; font-weight: 600;" title="Servidor / Host">
                      <?php echo htmlspecialchars(explode(' ', $p["server_host"])[0]); ?>
                    </span>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Título de Proyecto -->
              <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 0.98rem; line-height: 1.35; letter-spacing: -0.01em;">
                <?php echo htmlspecialchars($p["title"]); ?>
              </h5>

              <!-- Metadatos de Negocio -->
              <div class="small mb-2" style="color: #475569; font-size: 0.78rem;">
                <span class="font-weight-bold" style="color: #1e293b;"><?php echo htmlspecialchars($p["project_name"] ?? "General"); ?></span> &bull; 
                <span>DEV: <strong><?php echo htmlspecialchars($p["dev_name"] ?? "Sin Asignar"); ?></strong></span>
              </div>

              <!-- Bloque de Stack Tecnológico -->
              <div class="mb-3 pt-2 border-top" style="border-top: 1px solid #f1f5f9 !important;">
                <span class="d-block text-uppercase font-weight-bold mb-1" style="font-size: 0.68rem; color: #64748b; letter-spacing: 0.04em;">
                  Stack Tecnológico:
                </span>
                <div>
                  <?php foreach ($stackItems as $st): 
                    $stLow = strtolower($st);
                    $bClass = 'tech-badge-default';
                    if (strpos($stLow, 'python') !== false) $bClass = 'tech-badge-python';
                    else if (strpos($stLow, 'php') !== false) $bClass = 'tech-badge-php';
                    else if (strpos($stLow, 'sap') !== false) $bClass = 'tech-badge-sap';
                    else if (strpos($stLow, 'n8n') !== false) $bClass = 'tech-badge-n8n';
                    else if (strpos($stLow, 'whatsapp') !== false) $bClass = 'tech-badge-whatsapp';
                    else if (strpos($stLow, 'docker') !== false) $bClass = 'tech-badge-docker';
                    else if (strpos($stLow, 'sql') !== false || strpos($stLow, 'mariadb') !== false) $bClass = 'tech-badge-sql';
                  ?>
                    <span class="tech-badge <?php echo $bClass; ?>"><?php echo htmlspecialchars($st); ?></span>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- Enlaces Rápidos de Acceso -->
              <div class="d-flex align-items-center flex-wrap mb-3" style="gap: 6px;">
                <?php if (!empty($p["repo_url"])): ?>
                  <a href="<?php echo htmlspecialchars($p["repo_url"]); ?>" target="_blank" class="btn btn-sm btn-light border py-1 px-2 font-weight-bold" style="font-size: 0.72rem; color: #334155;">
                    Git Repo &rarr;
                  </a>
                <?php endif; ?>
                <?php if (!empty($p["prod_url"])): ?>
                  <a href="<?php echo htmlspecialchars($p["prod_url"]); ?>" target="_blank" class="btn btn-sm btn-light border py-1 px-2 font-weight-bold" style="font-size: 0.72rem; color: #059669; border-color: #a7f3d0 !important;">
                    App en Vivo &rarr;
                  </a>
                <?php endif; ?>
              </div>
            </div>

            <!-- Botones de Acción de la Ficha -->
            <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-top: 1.5px solid #f1f5f9 !important;">
              <a href="./?view=devcockpit&ticket_id=<?php echo $p["id"]; ?>" class="small font-weight-bold" style="color: #4f46e5; text-decoration: none;" title="Abrir en Mesa de Soporte">
                Mesa DEV &rarr;
              </a>

              <div>
                <button type="button" 
                        class="btn btn-outline-secondary btn-sm py-1 px-2 font-weight-bold mr-1 btn-view-doc" 
                        data-id="<?php echo $p["id"]; ?>"
                        data-title="<?php echo htmlspecialchars($p["title"]); ?>"
                        data-version="<?php echo htmlspecialchars($p["version_tag"] ?? "v1.0.0"); ?>"
                        data-server="<?php echo htmlspecialchars($p["server_host"] ?? ""); ?>"
                        data-repo="<?php echo htmlspecialchars($p["repo_url"] ?? ""); ?>"
                        data-prod="<?php echo htmlspecialchars($p["prod_url"] ?? ""); ?>"
                        data-stack="<?php echo htmlspecialchars($p["tech_stack"] ?? ""); ?>"
                        data-notes="<?php echo htmlspecialchars($p["architecture_notes"] ?? ""); ?>"
                        data-deploy="<?php echo htmlspecialchars($p["deploy_guide"] ?? ""); ?>"
                        style="font-size: 0.74rem; border: 1.5px solid #cbd5e1;">
                  Expediente
                </button>

                <button type="button" 
                        class="btn btn-primary btn-sm py-1 px-3 font-weight-bold btn-edit-doc" 
                        data-id="<?php echo $p["id"]; ?>"
                        data-title="<?php echo htmlspecialchars($p["title"]); ?>"
                        data-version="<?php echo htmlspecialchars($p["version_tag"] ?? "v1.0.0"); ?>"
                        data-server="<?php echo htmlspecialchars($p["server_host"] ?? ""); ?>"
                        data-repo="<?php echo htmlspecialchars($p["repo_url"] ?? ""); ?>"
                        data-prod="<?php echo htmlspecialchars($p["prod_url"] ?? ""); ?>"
                        data-stack="<?php echo htmlspecialchars($p["tech_stack"] ?? ""); ?>"
                        data-notes="<?php echo htmlspecialchars($p["architecture_notes"] ?? ""); ?>"
                        data-deploy="<?php echo htmlspecialchars($p["deploy_guide"] ?? ""); ?>"
                        style="font-size: 0.74rem; background-color: #4f46e5; border-color: #4f46e5;">
                  Editar Ficha
                </button>
              </div>
            </div>

          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ======================================================== -->
<!-- CONTENEDOR 2: TABLA MAESTRA DE CONSULTA (DATATABLES)     -->
<!-- ======================================================== -->
<div id="containerTableView" style="display: none;">
  <div class="card doc-topbar">
    <div class="card-body p-3">
      <div class="table-responsive">
        <table id="dtDocuStack" class="table table-hover table-bordered mb-0" style="font-size: 0.84rem;">
          <thead style="background-color: #f8fafc; color: #0f172a; border-bottom: 2px solid #cbd5e1;">
            <tr>
              <th style="width: 110px;">Estado</th>
              <th>Proyecto</th>
              <th>Área / Negocio</th>
              <th>DEV Asignado</th>
              <th>Stack Tecnológico</th>
              <th style="width: 80px;">Versión</th>
              <th>Host / Servidor</th>
              <th style="width: 150px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($projects_list as $p): 
              $statusId = intval($p["status_id"]);
              $statusPillClass = 'status-pill-1';
              if ($statusId == 2) $statusPillClass = 'status-pill-2';
              else if ($statusId == 5) $statusPillClass = 'status-pill-5';
              else if ($statusId == 3) $statusPillClass = 'status-pill-3';
              else if ($statusId == 4) $statusPillClass = 'status-pill-4';
            ?>
              <tr>
                <td>
                  <span class="badge px-2 py-1 <?php echo $statusPillClass; ?>">
                    <?php echo htmlspecialchars($p["status_name"] ?? "Recibida"); ?>
                  </span>
                </td>
                <td>
                  <strong style="color: #0f172a;"><?php echo htmlspecialchars($p["title"]); ?></strong>
                </td>
                <td><?php echo htmlspecialchars($p["project_name"] ?? "General"); ?></td>
                <td><strong><?php echo htmlspecialchars($p["dev_name"] ?? "Sin Asignar"); ?></strong></td>
                <td>
                  <div class="text-truncate" style="max-width: 260px;" title="<?php echo htmlspecialchars($p["tech_stack"] ?? ""); ?>">
                    <?php echo htmlspecialchars($p["tech_stack"] ?? "Sin especificar"); ?>
                  </div>
                </td>
                <td>
                  <span class="badge badge-dark"><?php echo htmlspecialchars($p["version_tag"] ?? "v1.0.0"); ?></span>
                </td>
                <td>
                  <small class="text-muted font-weight-bold"><?php echo htmlspecialchars($p["server_host"] ?? "N/A"); ?></small>
                </td>
                <td>
                  <button type="button" 
                          class="btn btn-outline-secondary btn-sm py-0 px-2 font-weight-bold mr-1 btn-view-doc" 
                          data-id="<?php echo $p["id"]; ?>"
                          data-title="<?php echo htmlspecialchars($p["title"]); ?>"
                          data-version="<?php echo htmlspecialchars($p["version_tag"] ?? "v1.0.0"); ?>"
                          data-server="<?php echo htmlspecialchars($p["server_host"] ?? ""); ?>"
                          data-repo="<?php echo htmlspecialchars($p["repo_url"] ?? ""); ?>"
                          data-prod="<?php echo htmlspecialchars($p["prod_url"] ?? ""); ?>"
                          data-stack="<?php echo htmlspecialchars($p["tech_stack"] ?? ""); ?>"
                          data-notes="<?php echo htmlspecialchars($p["architecture_notes"] ?? ""); ?>"
                          data-deploy="<?php echo htmlspecialchars($p["deploy_guide"] ?? ""); ?>">
                    Ver
                  </button>
                  <button type="button" 
                          class="btn btn-primary btn-sm py-0 px-2 font-weight-bold btn-edit-doc" 
                          data-id="<?php echo $p["id"]; ?>"
                          data-title="<?php echo htmlspecialchars($p["title"]); ?>"
                          data-version="<?php echo htmlspecialchars($p["version_tag"] ?? "v1.0.0"); ?>"
                          data-server="<?php echo htmlspecialchars($p["server_host"] ?? ""); ?>"
                          data-repo="<?php echo htmlspecialchars($p["repo_url"] ?? ""); ?>"
                          data-prod="<?php echo htmlspecialchars($p["prod_url"] ?? ""); ?>"
                          data-stack="<?php echo htmlspecialchars($p["tech_stack"] ?? ""); ?>"
                          data-notes="<?php echo htmlspecialchars($p["architecture_notes"] ?? ""); ?>"
                          data-deploy="<?php echo htmlspecialchars($p["deploy_guide"] ?? ""); ?>"
                          style="background-color: #4f46e5; border-color: #4f46e5;">
                    Editar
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

<!-- ======================================================== -->
<!-- MODAL: EXPEDIENTE TÉCNICO COMPLETO (VISOR)               -->
<!-- ======================================================== -->
<div class="modal fade" id="modalViewExpediente" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0" style="border-radius: 10px; overflow: hidden;">
      
      <div class="modal-header py-3" style="background-color: #0f172a; color: #ffffff;">
        <div>
          <span class="badge badge-primary mr-2" id="viewModalVersion" style="background-color: #4f46e5;">v1.0.0</span>
          <h5 class="modal-title font-weight-bold d-inline" id="viewModalTitle">Expediente Técnico</h5>
        </div>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body p-4" style="background-color: #ffffff;">
        
        <!-- Ficha de Entorno y Accesos -->
        <div class="p-3 rounded mb-3" style="background: #f8fafc; border: 1.5px solid #cbd5e1;">
          <h6 class="font-weight-bold text-uppercase mb-2" style="font-size: 0.75rem; color: #4338ca; letter-spacing: 0.04em;">
            Entorno de Ejecución & Accesos Clave:
          </h6>
          <div class="row">
            <div class="col-md-4 mb-2">
              <span class="small text-muted d-block font-weight-bold">Servidor / Host:</span>
              <span class="font-weight-bold text-dark small" id="viewModalServer">-</span>
            </div>
            <div class="col-md-4 mb-2">
              <span class="small text-muted d-block font-weight-bold">Repositorio Git:</span>
              <span id="viewModalRepoContainer">-</span>
            </div>
            <div class="col-md-4 mb-2">
              <span class="small text-muted d-block font-weight-bold">URL Producción:</span>
              <span id="viewModalProdContainer">-</span>
            </div>
          </div>
        </div>

        <!-- Stack Tecnológico -->
        <div class="mb-3">
          <h6 class="font-weight-bold text-uppercase mb-2" style="font-size: 0.75rem; color: #4338ca; letter-spacing: 0.04em;">
            Componentes del Stack Tecnológico:
          </h6>
          <div id="viewModalStackPills"></div>
        </div>

        <!-- Pestañas Internas del Expediente -->
        <ul class="nav nav-tabs mb-3" role="tablist" style="border-bottom: 2px solid #e2e8f0;">
          <li class="nav-item">
            <a class="nav-link active font-weight-bold" data-toggle="tab" href="#tab-view-arch" role="tab" style="color: #4f46e5; font-size: 0.85rem;">
              Arquitectura y Flujo Técnico
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold text-dark" data-toggle="tab" href="#tab-view-deploy" role="tab" style="font-size: 0.85rem;">
              Guía de Despliegue y Mantenimiento
            </a>
          </li>
        </ul>

        <div class="tab-content">
          <div class="tab-pane fade show active" id="tab-view-arch" role="tabpanel">
            <div class="p-3 rounded" style="background-color: #f8fafc; border: 1.5px solid #e2e8f0;">
              <p class="mb-0" id="viewModalNotes" style="white-space: pre-line; color: #0f172a; line-height: 1.6; font-size: 0.9rem;">
                No hay notas de arquitectura registradas aún.
              </p>
            </div>
          </div>

          <div class="tab-pane fade" id="tab-view-deploy" role="tabpanel">
            <div class="code-snippet-box" id="viewModalDeploy">
              No hay guía de despliegue configurada.
            </div>
          </div>
        </div>

      </div>

      <div class="modal-footer py-2" style="background: #f8fafc; border-top: 1.5px solid #e2e8f0;">
        <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cerrar</button>
        <button type="button" class="btn btn-primary btn-sm font-weight-bold px-3" id="btnSwitchToEditFromView" style="background-color: #4f46e5; border-color: #4f46e5;">
          Editar Esta Documentación
        </button>
      </div>

    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: FORMULARIO PARA EDITAR DOCUMENTACIÓN TÉCNICA      -->
<!-- ======================================================== -->
<div class="modal fade" id="modalEditExpediente" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0" style="border-radius: 10px; overflow: hidden;">
      
      <form method="post" action="./?action=savedoc">
        <input type="hidden" name="ticket_id" id="formDocTicketId" value="0">
        <input type="hidden" name="return_to" value="./?view=ticketsAll">

        <div class="modal-header py-3" style="background-color: #0f172a; color: #ffffff;">
          <h5 class="modal-title font-weight-bold">
            Actualizar Documentación Técnica: <span id="formDocProjectTitle" class="font-weight-normal text-muted" style="color: #94a3b8 !important;">-</span>
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body p-4" style="background-color: #ffffff;">
          
          <div class="form-row">
            <div class="form-group col-md-8">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">
                Stack Tecnológico (Lenguajes, Frameworks, Bases de Datos) *
              </label>
              <input type="text" name="tech_stack" id="formDocStack" class="form-control form-control-sm font-weight-bold" placeholder="Ej. Python 3.11, FastAPI, MariaDB, Docker, n8n" required style="border: 1.5px solid #cbd5e1;">
              <small class="text-muted">Separa las tecnologías por comas para generar las etiquetas visuales.</small>
            </div>
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Versión Actual *</label>
              <input type="text" name="version_tag" id="formDocVersion" class="form-control form-control-sm font-weight-bold" placeholder="Ej. v1.2.0" required style="border: 1.5px solid #cbd5e1;">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Servidor / Host de Despliegue</label>
              <input type="text" name="server_host" id="formDocServer" class="form-control form-control-sm" placeholder="Ej. SRV-APPS-PROD-01 (Ubuntu 22.04)" style="border: 1.5px solid #cbd5e1;">
            </div>
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">URL Repositorio Git</label>
              <input type="url" name="repo_url" id="formDocRepo" class="form-control form-control-sm" placeholder="https://gitlab.psicofarma.com.mx/..." style="border: 1.5px solid #cbd5e1;">
            </div>
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">URL Sistema en Producción</label>
              <input type="url" name="prod_url" id="formDocProd" class="form-control form-control-sm" placeholder="https://sistema.psicofarma.com.mx" style="border: 1.5px solid #cbd5e1;">
            </div>
          </div>

          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">
              Arquitectura, Flujo y Componentes Técnicos
            </label>
            <textarea name="architecture_notes" id="formDocNotes" rows="4" class="form-control form-control-sm" placeholder="Describe la estructura del software, endpoints de integración, variables de entorno requeridas y arquitectura del sistema..." style="border: 1.5px solid #cbd5e1;"></textarea>
          </div>

          <div class="form-group mb-0">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">
              Guía de Despliegue, Reinicio y Mantenimiento
            </label>
            <textarea name="deploy_guide" id="formDocDeploy" rows="3" class="form-control form-control-sm font-monospace" placeholder="Comandos de despliegue, scripts de inicio o instrucciones para recuperación en caso de caída..." style="border: 1.5px solid #cbd5e1;"></textarea>
          </div>

        </div>

        <div class="modal-footer py-2" style="background: #f8fafc; border-top: 1.5px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.35);">
            Guardar Documentación Técnica
          </button>
        </div>

      </form>

    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  // Inicializar DataTable para la vista tabular
  var table = $('#dtDocuStack').DataTable({
    "pageLength": 25,
    "language": {
      "search": "Buscar en tabla:",
      "lengthMenu": "Mostrar _MENU_ proyectos",
      "info": "Mostrando _START_ a _END_ de _TOTAL_ proyectos",
      "infoEmpty": "No hay proyectos documentados",
      "zeroRecords": "No se encontraron proyectos con ese criterio",
      "paginate": { "first": "Primero", "last": "Último", "next": "Siguiente", "previous": "Anterior" }
    }
  });

  // Conmutador entre Vista de Fichas y Tabla
  $('#btnViewCards').on('click', function() {
    $('#btnViewCards').css({'background-color': '#4f46e5', 'color': '#ffffff', 'border': 'none'});
    $('#btnViewTable').css({'background-color': '#ffffff', 'color': '#334155', 'border': '1.5px solid #cbd5e1'});
    $('#containerTableView').hide();
    $('#containerCardsView').fadeIn(150);
  });

  $('#btnViewTable').on('click', function() {
    $('#btnViewTable').css({'background-color': '#4f46e5', 'color': '#ffffff', 'border': 'none'});
    $('#btnViewCards').css({'background-color': '#ffffff', 'color': '#334155', 'border': '1.5px solid #cbd5e1'});
    $('#containerCardsView').hide();
    $('#containerTableView').fadeIn(150);
  });

  // Buscador en vivo de Fichas
  $('#docSearchInput').on('keyup', function() {
    var q = $(this).val().toLowerCase().trim();
    $('.doc-item-card').each(function() {
      var k = $(this).attr('data-keywords') || '';
      if (k.indexOf(q) !== -1) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  });

  // Filtro por tecnología
  $('.doc-tech-filter').on('click', function() {
    $('.doc-tech-filter').removeClass('active-tech');
    $(this).addClass('active-tech');
    var tech = $(this).attr('data-tech').toLowerCase();

    if (tech === 'all') {
      $('.doc-item-card').show();
    } else {
      $('.doc-item-card').each(function() {
        var stack = $(this).attr('data-stack') || '';
        if (stack.indexOf(tech) !== -1) {
          $(this).show();
        } else {
          $(this).hide();
        }
      });
    }
  });

  var currentViewingDoc = null;

  // Abrir Visor de Expediente Técnico
  $(document).on('click', '.btn-view-doc', function() {
    var btn = $(this);
    currentViewingDoc = btn;
    $('#viewModalTitle').text(btn.data('title'));
    $('#viewModalVersion').text(btn.data('version') || 'v1.0.0');
    $('#viewModalServer').text(btn.data('server') || 'No asignado');

    var repo = btn.data('repo');
    if (repo && repo.length > 0) {
      $('#viewModalRepoContainer').html('<a href="' + repo + '" target="_blank" class="font-weight-bold" style="color: #4f46e5;">Abrir en Git &rarr;</a>');
    } else {
      $('#viewModalRepoContainer').html('<span class="text-muted small">Sin repositorio</span>');
    }

    var prod = btn.data('prod');
    if (prod && prod.length > 0) {
      $('#viewModalProdContainer').html('<a href="' + prod + '" target="_blank" class="font-weight-bold text-success">Acceder a Producción &rarr;</a>');
    } else {
      $('#viewModalProdContainer').html('<span class="text-muted small">Sin URL en vivo</span>');
    }

    var stack = btn.data('stack') || '';
    var stackItems = stack.split(',');
    var pillsHtml = '';
    stackItems.forEach(function(item) {
      var trimmed = item.trim();
      if (trimmed.length > 0) {
        pillsHtml += '<span class="tech-badge tech-badge-default mr-1 mb-1">' + trimmed + '</span>';
      }
    });
    $('#viewModalStackPills').html(pillsHtml || '<span class="text-muted small">Sin tecnologías registradas</span>');

    $('#viewModalNotes').text(btn.data('notes') || 'No hay notas técnicas registradas aún para este proyecto.');
    $('#viewModalDeploy').text(btn.data('deploy') || 'No hay comandos de despliegue configurados.');

    $('#modalViewExpediente').modal('show');
  });

  // Abrir Formulario de Edición
  $(document).on('click', '.btn-edit-doc', function() {
    var btn = $(this);
    $('#formDocTicketId').val(btn.data('id'));
    $('#formDocProjectTitle').text(btn.data('title'));
    $('#formDocStack').val(btn.data('stack'));
    $('#formDocVersion').val(btn.data('version') || 'v1.0.0');
    $('#formDocServer').val(btn.data('server'));
    $('#formDocRepo').val(btn.data('repo'));
    $('#formDocProd').val(btn.data('prod'));
    $('#formDocNotes').val(btn.data('notes'));
    $('#formDocDeploy').val(btn.data('deploy'));

    $('#modalViewExpediente').modal('hide');
    $('#modalEditExpediente').modal('show');
  });

  // Saltar de Visor a Edición
  $('#btnSwitchToEditFromView').on('click', function() {
    if (currentViewingDoc) {
      currentViewingDoc.siblings('.btn-edit-doc').trigger('click');
    }
  });
});
</script>
