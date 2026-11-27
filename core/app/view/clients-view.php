<?php
// clients-view.php
// Módulo Integral: Clientes (Solicitantes), Áreas de Negocio & Firmas Digitales de Usuarios

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
    exit;
}

$logged_user = UserData::getById($_SESSION["user_id"]);
if (UserData::isTeamAccount()) {
    header("Location: ./?view=devcockpit");
    exit;
}
$con = Database::getCon();

// =========================================================================
// MIGRACIONES AUTOMÁTICAS DDL
// =========================================================================
// 1. Tabla de Clientes (Solicitantes Institucionales)
Executor::doit("CREATE TABLE IF NOT EXISTS legclient (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(200) NOT NULL,
    phone VARCHAR(50) DEFAULT '',
    position VARCHAR(150) DEFAULT '',
    project_id INT DEFAULT 1,
    person_id INT DEFAULT 1,
    signature_code VARCHAR(50) NOT NULL,
    status INT DEFAULT 1,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (project_id),
    INDEX (person_id),
    INDEX (signature_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Asegurar que legclient tenga el mismo cotejamiento que legticket
$con->query("ALTER TABLE legclient CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

// 2. Tabla de Firmas Digitales de Usuarios y Solicitantes
Executor::doit("CREATE TABLE IF NOT EXISTS legsignature (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    signature_code VARCHAR(50) NOT NULL UNIQUE,
    holder_name VARCHAR(150) NOT NULL,
    holder_email VARCHAR(200) NOT NULL,
    holder_type ENUM('solicitante', 'usuario_interno') DEFAULT 'solicitante',
    project_id INT DEFAULT 1,
    status ENUM('activa', 'inactiva') DEFAULT 'activa',
    notes VARCHAR(255) DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (signature_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$con->query("ALTER TABLE legsignature CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

// 3. Columnas de Responsable y Correo en Áreas (legproject)
$con->query("ALTER TABLE legproject ADD COLUMN IF NOT EXISTS leader VARCHAR(150) DEFAULT ''");
$con->query("ALTER TABLE legproject ADD COLUMN IF NOT EXISTS email VARCHAR(150) DEFAULT ''");

// Asignar responsables por defecto si están vacíos
$con->query("UPDATE legproject SET leader='Lic. Laura Mendoza', email='mercadotecnia@psicofarma.com.mx' WHERE id=1 AND (leader IS NULL OR leader='')");
$con->query("UPDATE legproject SET leader='Ing. Carlos Albarrán', email='infraestructura@psicofarma.com.mx' WHERE id=2 AND (leader IS NULL OR leader='')");
$con->query("UPDATE legproject SET leader='Ing. Roberto Valdés', email='sap.soporte@psicofarma.com.mx' WHERE id=3 AND (leader IS NULL OR leader='')");
$con->query("UPDATE legproject SET leader='Dra. Elena Villalobos', email='fuerza.ventas@psicofarma.com.mx' WHERE id=4 AND (leader IS NULL OR leader='')");
$con->query("UPDATE legproject SET leader='Lic. Fernando Castillo', email='juridico@psicofarma.com.mx' WHERE id=5 AND (leader IS NULL OR leader='')");
$con->query("UPDATE legproject SET leader='Mtro. Daniel Orozco', email='nuevos.negocios@psicofarma.com.mx' WHERE id=6 AND (leader IS NULL OR leader='')");
$con->query("UPDATE legproject SET leader='Ing. Salvador Morales', email='planta.cedprof@psicofarma.com.mx' WHERE id=7 AND (leader IS NULL OR leader='')");

// =========================================================================
// AUTO-SEMILLERO INICIAL INTELIGENTE
// =========================================================================
$countClients = $con->query("SELECT COUNT(*) as c FROM legclient")->fetch_assoc()['c'];
if ($countClients == 0) {
    // Extraer solicitantes únicos de legticket para poblar legclient
    $rawTickets = $con->query("SELECT notificador, email, code, project_id, person_id FROM legticket WHERE notificador != '' GROUP BY notificador");
    while ($r = $rawTickets->fetch_assoc()) {
        $cName = $con->real_escape_string($r["notificador"]);
        $cEmail = $con->real_escape_string($r["email"]);
        $cCode = strtoupper($con->real_escape_string($r["code"] ?? ""));
        $cProj = intval($r["project_id"] ?: 1);
        $cPerson = intval($r["person_id"] ?: 1);

        if (empty($cCode)) {
            $cCode = "REQ-" . date("Y") . "-" . rand(100, 999);
        }

        // Puesto institucional sugerido según el nombre o área
        $cPos = "Líder de Proceso / Solicitante";
        if (strpos($cName, "Dr.") !== false || strpos($cName, "Médic") !== false) $cPos = "Coordinación Médica";
        else if (strpos($cName, "Ing.") !== false) $cPos = "Ingeniería de Operaciones";
        else if (strpos($cName, "Lic.") !== false) $cPos = "Especialista Corporativo";
        else if (strpos($cName, "Dirección") !== false) $cPos = "Dirección de Área";
        else if (strpos($cName, "Gerencia") !== false) $cPos = "Gerencia Regional";
        $cPosEsc = $con->real_escape_string($cPos);

        $con->query("INSERT IGNORE INTO legclient (name, email, phone, position, project_id, person_id, signature_code, status, notes, created_at)
                     VALUES ('$cName', '$cEmail', '55-5555-4000', '$cPosEsc', $cProj, $cPerson, '$cCode', 1, 'Importado de solicitudes históricas', NOW())");
    }
}

$countSignatures = $con->query("SELECT COUNT(*) as c FROM legsignature")->fetch_assoc()['c'];
if ($countSignatures == 0) {
    // 1. Firmas de Clientes Solicitantes
    $con->query("INSERT IGNORE INTO legsignature (signature_code, holder_name, holder_email, holder_type, project_id, status, notes, created_at)
                 SELECT signature_code, name, email, 'solicitante', project_id, 'activa', 'Firma generada para solicitante', created_at
                 FROM legclient");

    // 2. Firmas del Equipo Técnico DEV interno
    $con->query("INSERT IGNORE INTO legsignature (signature_code, holder_name, holder_email, holder_type, project_id, status, notes, created_at) VALUES
                 ('DEV-JORGE-2026', 'Jorge Zubirán', 'jzubiran@psicofarma.com.mx', 'usuario_interno', 1, 'activa', 'Líder Célula Desarrollo', NOW()),
                 ('DEV-HECTOR-2026', 'Héctor Trujillo', 'htrujillo@psicofarma.com.mx', 'usuario_interno', 1, 'activa', 'Arquitectura & Backend', NOW()),
                 ('DEV-NESTOR-2026', 'Néstor Salinas', 'nsalinas@psicofarma.com.mx', 'usuario_interno', 1, 'activa', 'Fullstack & Automatización', NOW()),
                 ('DEV-JUAN-2026', 'Juan Díaz', 'jdiaz@psicofarma.com.mx', 'usuario_interno', 1, 'activa', 'Frontend & Integraciones', NOW())");
}

// =========================================================================
// CONSULTAS PARA LA VISTA
// =========================================================================
// 1. Áreas de Negocio
$areasRes = $con->query("SELECT p.*, 
                               (SELECT COUNT(*) FROM legticket t WHERE t.project_id = p.id) as ticket_count,
                               (SELECT COUNT(*) FROM legclient c WHERE c.project_id = p.id) as client_count
                        FROM legproject p 
                        ORDER BY p.name ASC");
$areasList = [];
while ($row = $areasRes->fetch_assoc()) {
    $areasList[] = $row;
}

// 2. Sedes / Plantas
$sedesRes = $con->query("SELECT * FROM person ORDER BY name ASC");
$sedesList = [];
while ($row = $sedesRes->fetch_assoc()) {
    $sedesList[] = $row;
}

// 3. Clientes
$clientsSql = "SELECT c.*, 
                      p.name as project_name, 
                      s.name as sede_name,
                      (SELECT COUNT(*) FROM legticket t WHERE t.code COLLATE utf8mb4_unicode_ci = c.signature_code COLLATE utf8mb4_unicode_ci) as tickets_total
               FROM legclient c
               LEFT JOIN legproject p ON c.project_id = p.id
               LEFT JOIN person s ON c.person_id = s.id
               ORDER BY c.name ASC";
$clientsRes = $con->query($clientsSql);
$clientsList = [];
if ($clientsRes && $clientsRes->num_rows > 0) {
    while ($row = $clientsRes->fetch_assoc()) {
        $clientsList[] = $row;
    }
}

// 4. Firmas Digitales
$signaturesSql = "SELECT s.*, 
                         p.name as project_name,
                         (SELECT COUNT(*) FROM legticket t WHERE t.code COLLATE utf8mb4_unicode_ci = s.signature_code COLLATE utf8mb4_unicode_ci) as signed_tickets
                  FROM legsignature s
                  LEFT JOIN legproject p ON s.project_id = p.id
                  ORDER BY s.holder_type DESC, s.holder_name ASC";
$signaturesRes = $con->query($signaturesSql);
$signaturesList = [];
if ($signaturesRes && $signaturesRes->num_rows > 0) {
    while ($row = $signaturesRes->fetch_assoc()) {
        $signaturesList[] = $row;
    }
}

// Métricas de Cabecera
$totalClients = count($clientsList);
$totalAreas = count($areasList);
$totalSignatures = count($signaturesList);
$activeSignaturesCount = 0;
foreach ($signaturesList as $sig) {
    if ($sig["status"] == 'activa') $activeSignaturesCount++;
}

// Determinar pestaña activa
$activeTab = isset($_GET["tab"]) ? $_GET["tab"] : "clients";
$msg = isset($_GET["msg"]) ? $_GET["msg"] : "";
?>

<style>
/* ======================================================== */
/* ESTILOS DE ALTO CONTRASTE PARA CLIENTES, ÁREAS & FIRMAS  */
/* ======================================================== */
.dir-topbar {
  background: #ffffff;
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 10px !important;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05) !important;
}

.dir-kpi-card {
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 8px !important;
  background-color: #ffffff;
  transition: all 0.2s ease;
}
.dir-kpi-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08) !important;
}

.nav-tabs-dir .nav-link {
  font-weight: 700 !important;
  color: #475569 !important;
  border: 1.5px solid transparent !important;
  border-bottom: 3px solid transparent !important;
  padding: 10px 20px !important;
  font-size: 0.92rem !important;
  background-color: transparent !important;
  transition: all 0.15s ease !important;
}
.nav-tabs-dir .nav-link:hover {
  color: #1e293b !important;
  border-color: transparent !important;
  background-color: #f8fafc !important;
}
.nav-tabs-dir .nav-link.active {
  color: #4f46e5 !important;
  background-color: #ffffff !important;
  border-color: #e2e8f0 #e2e8f0 transparent !important;
  border-bottom: 3px solid #4f46e5 !important;
}

.signature-code-badge {
  font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
  font-size: 0.78rem;
  font-weight: 700;
  padding: 4px 8px;
  border-radius: 6px;
  background-color: #f1f5f9;
  color: #0f172a;
  border: 1.5px solid #cbd5e1;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.btn-copy-code {
  cursor: pointer;
  padding: 1px 6px;
  font-size: 0.7rem;
  border-radius: 4px;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  color: #475569;
}
.btn-copy-code:hover {
  background-color: #4f46e5;
  color: #ffffff;
  border-color: #4f46e5;
}

.area-card {
  border: 1.5px solid #e2e8f0;
  border-radius: 8px;
  background-color: #ffffff;
  transition: all 0.2s ease;
  height: 100%;
}
.area-card:hover {
  border-color: #94a3b8;
  box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
  transform: translateY(-2px);
}
</style>

<!-- ======================================================== -->
<!-- ENCABEZADO Y MENSAJES DE ACCIÓN                          -->
<!-- ======================================================== -->
<div class="card dir-topbar mb-3">
  <div class="card-body py-3 px-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
      
      <!-- Marca y Título -->
      <div>
        <h4 class="font-weight-bold mb-0" style="color: #0f172a; letter-spacing: -0.02em; font-size: 1.25rem;">
          Directorio de Clientes, Áreas & Firmas Digitales
        </h4>
        <div class="small font-weight-500" style="color: #475569;">
          Administración centralizada de solicitantes institucionales, áreas de negocio y bóveda de firmas digitales.
        </div>
      </div>

      <!-- Botones de Acción Global -->
      <div class="d-flex align-items-center" style="gap: 8px;">
        <button type="button" class="btn btn-sm btn-primary font-weight-bold px-3 btn-new-client" style="background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); border: none; border-radius: 6px;">
          + Nuevo Cliente
        </button>
        <button type="button" class="btn btn-sm btn-outline-dark font-weight-bold px-3 btn-new-area" style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
          + Nueva Área
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 btn-new-signature" style="border: 1.5px solid #818cf8; color: #4338ca; border-radius: 6px;">
          + Registrar Firma
        </button>
      </div>

    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- ALERTAS DE CONFIRMACIÓN DE ACCIÓN                        -->
<!-- ======================================================== -->
<?php if ($msg == 'client_added'): ?>
  <div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #10b981; font-weight: 600;">
    Cliente registrado correctamente en el directorio y su firma digital ha sido sincronizada.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'client_updated'): ?>
  <div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #10b981; font-weight: 600;">
    Información del cliente y firma digital actualizada exitosamente.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'client_deleted'): ?>
  <div class="alert alert-info alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #3b82f6; font-weight: 600;">
    Cliente eliminado del directorio.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'area_added'): ?>
  <div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #10b981; font-weight: 600;">
    Nueva Área de Negocio agregada al catálogo corporativo.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'area_updated'): ?>
  <div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #10b981; font-weight: 600;">
    Área de Negocio actualizada correctamente.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'area_deleted'): ?>
  <div class="alert alert-info alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #3b82f6; font-weight: 600;">
    Área de Negocio eliminada con éxito.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'area_has_tickets'): ?>
  <div class="alert alert-warning alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #f59e0b; font-weight: 600;">
    No se puede eliminar el área porque contiene solicitudes de proyectos vinculadas. Modifica los tickets primero o edita el área.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'signature_added'): ?>
  <div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #10b981; font-weight: 600;">
    Firma digital de usuario registrada en la bóveda institucional.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'signature_updated'): ?>
  <div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #10b981; font-weight: 600;">
    Firma digital de usuario actualizada exitosamente.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php elseif ($msg == 'signature_deleted'): ?>
  <div class="alert alert-info alert-dismissible fade show py-2" role="alert" style="border-left: 4px solid #3b82f6; font-weight: 600;">
    Firma digital eliminada de la bóveda.
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
<?php endif; ?>

<!-- ======================================================== -->
<!-- TARJETAS DE INDICADORES GLOBALES                         -->
<!-- ======================================================== -->
<div class="row mb-3">
  
  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded dir-kpi-card" style="border-left: 5px solid #4f46e5 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #4f46e5; letter-spacing: 0.04em;">Clientes Solicitantes</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo $totalClients; ?></div>
      <div class="small font-weight-500 text-muted">Personal interno y directivos</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded dir-kpi-card" style="border-left: 5px solid #0284c7 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #0284c7; letter-spacing: 0.04em;">Áreas de Negocio</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo $totalAreas; ?></div>
      <div class="small font-weight-500 text-muted">Departamentos corporativos activos</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded dir-kpi-card" style="border-left: 5px solid #059669 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #059669; letter-spacing: 0.04em;">Firmas Digitales</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo $activeSignaturesCount; ?></div>
      <div class="small font-weight-500 text-muted">Claves vigentes para proyectos</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-2">
    <div class="p-3 rounded dir-kpi-card" style="border-left: 5px solid #334155 !important;">
      <span class="d-block small text-uppercase font-weight-bold" style="color: #334155; letter-spacing: 0.04em;">Sedes Conectadas</span>
      <div class="h3 font-weight-bold mb-0" style="color: #0f172a;"><?php echo count($sedesList); ?></div>
      <div class="small font-weight-500 text-muted">Plantas y oficinas centrales</div>
    </div>
  </div>

</div>

<!-- ======================================================== -->
<!-- NAVEGACIÓN POR PESTAÑAS (TABS)                           -->
<!-- ======================================================== -->
<div class="card dir-topbar mb-4">
  <div class="card-header bg-white p-0" style="border-bottom: 2px solid #e2e8f0;">
    <ul class="nav nav-tabs nav-tabs-dir" role="tablist">
      
      <li class="nav-item">
        <a class="nav-link <?php echo ($activeTab == 'clients') ? 'active' : ''; ?>" id="tab-clients-link" data-toggle="tab" href="#pane-clients" role="tab">
          Directorio de Clientes (<?php echo $totalClients; ?>)
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo ($activeTab == 'areas') ? 'active' : ''; ?>" id="tab-areas-link" data-toggle="tab" href="#pane-areas" role="tab">
          Catálogo de Áreas (<?php echo $totalAreas; ?>)
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo ($activeTab == 'signatures') ? 'active' : ''; ?>" id="tab-signatures-link" data-toggle="tab" href="#pane-signatures" role="tab">
          Bóveda de Firmas Digitales (<?php echo $totalSignatures; ?>)
        </a>
      </li>

    </ul>
  </div>

  <div class="card-body p-3">
    <div class="tab-content">
      
      <!-- =================================================================== -->
      <!-- PESTAÑA 1: DIRECTORIO DE CLIENTES                                  -->
      <!-- =================================================================== -->
      <div class="tab-pane fade <?php echo ($activeTab == 'clients') ? 'show active' : ''; ?>" id="pane-clients" role="tabpanel">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 10px;">
          <div>
            <h5 class="font-weight-bold mb-0" style="color: #0f172a;">Directorio de Clientes & Solicitantes</h5>
            <small class="text-muted">Personal corporativo con autorización para registrar iniciativas y recibir entregas.</small>
          </div>
          <div>
            <button type="button" class="btn btn-sm btn-primary font-weight-bold px-3 btn-new-client" style="background-color: #4f46e5; border-color: #4f46e5; border-radius: 6px;">
              + Dar de Alta Cliente
            </button>
          </div>
        </div>

        <div class="table-responsive">
          <table id="dtClients" class="table table-hover table-bordered mb-0" style="font-size: 0.84rem;">
            <thead style="background-color: #f8fafc; color: #0f172a; border-bottom: 2px solid #cbd5e1;">
              <tr>
                <th style="width: 50px;">#</th>
                <th>Cliente / Solicitante</th>
                <th>Puesto / Cargo</th>
                <th>Área de Negocio</th>
                <th>Contacto</th>
                <th>Sede</th>
                <th>Firma Digital</th>
                <th style="width: 80px;">Estado</th>
                <th style="width: 120px;">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($clientsList as $cli): ?>
                <tr>
                  <td class="font-weight-bold text-muted"><?php echo $cli["id"]; ?></td>
                  <td>
                    <strong style="color: #0f172a; font-size: 0.88rem;"><?php echo htmlspecialchars($cli["name"]); ?></strong>
                    <?php if ($cli["tickets_total"] > 0): ?>
                      <span class="badge badge-light border text-muted ml-1" title="Iniciativas vinculadas">
                        <?php echo $cli["tickets_total"]; ?> proy.
                      </span>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($cli["position"] ?: "Sin puesto"); ?></td>
                  <td>
                    <span class="badge" style="background-color: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; font-weight: 700;">
                      <?php echo htmlspecialchars($cli["project_name"] ?? "General"); ?>
                    </span>
                  </td>
                  <td>
                    <div style="font-size: 0.8rem;">
                      <div><strong>Email:</strong> <?php echo htmlspecialchars($cli["email"]); ?></div>
                      <?php if (!empty($cli["phone"])): ?>
                        <div class="text-muted"><strong>Tel:</strong> <?php echo htmlspecialchars($cli["phone"]); ?></div>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td><span class="small font-weight-bold text-muted"><?php echo htmlspecialchars($cli["sede_name"] ?? "Oficinas Centrales"); ?></span></td>
                  <td>
                    <span class="signature-code-badge" title="Firma digital para seguimiento y aprobación">
                      <?php echo htmlspecialchars($cli["signature_code"]); ?>
                      <button type="button" class="btn-copy-code" onclick="navigator.clipboard.writeText('<?php echo htmlspecialchars($cli["signature_code"]); ?>'); alert('Firma copiada: <?php echo htmlspecialchars($cli["signature_code"]); ?>');">
                        Copiar
                      </button>
                    </span>
                  </td>
                  <td>
                    <?php if ($cli["status"] == 1): ?>
                      <span class="badge badge-success px-2 py-1 font-weight-bold" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Activo</span>
                    <?php else: ?>
                      <span class="badge badge-secondary px-2 py-1 font-weight-bold">Inactivo</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <button type="button" 
                            class="btn btn-outline-primary btn-sm py-0 px-2 font-weight-bold btn-edit-client" 
                            data-id="<?php echo $cli["id"]; ?>"
                            data-name="<?php echo htmlspecialchars($cli["name"]); ?>"
                            data-email="<?php echo htmlspecialchars($cli["email"]); ?>"
                            data-phone="<?php echo htmlspecialchars($cli["phone"]); ?>"
                            data-position="<?php echo htmlspecialchars($cli["position"]); ?>"
                            data-project_id="<?php echo $cli["project_id"]; ?>"
                            data-person_id="<?php echo $cli["person_id"]; ?>"
                            data-signature_code="<?php echo htmlspecialchars($cli["signature_code"]); ?>"
                            data-status="<?php echo $cli["status"]; ?>"
                            data-notes="<?php echo htmlspecialchars($cli["notes"]); ?>"
                            style="border: 1.5px solid #818cf8; color: #4338ca;">
                      Editar
                    </button>
                    <a href="./?action=clients&opt=del_client&id=<?php echo $cli["id"]; ?>" 
                       class="btn btn-outline-danger btn-sm py-0 px-2 font-weight-bold" 
                       onclick="return confirm('¿Seguro que deseas eliminar este cliente?');"
                       style="border: 1.5px solid #fca5a5;">
                      Borrar
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- =================================================================== -->
      <!-- PESTAÑA 2: CATÁLOGO DE ÁREAS DE NEGOCIO                             -->
      <!-- =================================================================== -->
      <div class="tab-pane fade <?php echo ($activeTab == 'areas') ? 'show active' : ''; ?>" id="pane-areas" role="tabpanel">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 10px;">
          <div>
            <h5 class="font-weight-bold mb-0" style="color: #0f172a;">Catálogo de Áreas de Negocio</h5>
            <small class="text-muted">Departamentos y unidades de negocio que originan proyectos y requerimientos.</small>
          </div>
          <div>
            <button type="button" class="btn btn-sm btn-primary font-weight-bold px-3 btn-new-area" style="background-color: #4f46e5; border-color: #4f46e5; border-radius: 6px;">
              + Dar de Alta Área
            </button>
          </div>
        </div>

        <div class="row">
          <?php foreach ($areasList as $ar): ?>
            <div class="col-lg-4 col-md-6 mb-3">
              <div class="p-3 area-card d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge" style="background-color: #e0e7ff; color: #3730a3; font-weight: 700; font-size: 0.72rem;">
                      Área ID #<?php echo $ar["id"]; ?>
                    </span>
                    <span class="badge badge-light border text-muted font-weight-bold" style="font-size: 0.72rem;">
                      <?php echo $ar["ticket_count"]; ?> Proyectos
                    </span>
                  </div>

                  <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.05rem;">
                    <?php echo htmlspecialchars($ar["name"]); ?>
                  </h5>

                  <div class="small mb-2" style="color: #475569;">
                    <div><strong>Responsable:</strong> <?php echo htmlspecialchars($ar["leader"] ?: "Sin asignar"); ?></div>
                    <?php if (!empty($ar["email"])): ?>
                      <div><strong>Contacto:</strong> <?php echo htmlspecialchars($ar["email"]); ?></div>
                    <?php endif; ?>
                  </div>

                  <p class="small text-muted mb-3" style="line-height: 1.45; min-height: 42px;">
                    <?php echo htmlspecialchars($ar["description"] ?: "Área corporativa de Psicofarma."); ?>
                  </p>
                </div>

                <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-top: 1.5px solid #f1f5f9 !important;">
                  <span class="small font-weight-bold text-muted">
                    <?php echo $ar["client_count"]; ?> clientes vinculados
                  </span>
                  <div>
                    <button type="button" 
                            class="btn btn-outline-primary btn-sm py-1 px-2 font-weight-bold btn-edit-area"
                            data-id="<?php echo $ar["id"]; ?>"
                            data-name="<?php echo htmlspecialchars($ar["name"]); ?>"
                            data-leader="<?php echo htmlspecialchars($ar["leader"]); ?>"
                            data-email="<?php echo htmlspecialchars($ar["email"]); ?>"
                            data-description="<?php echo htmlspecialchars($ar["description"]); ?>"
                            style="border: 1.5px solid #818cf8; color: #4338ca; font-size: 0.74rem;">
                      Editar Área
                    </button>
                    <?php if ($ar["ticket_count"] == 0): ?>
                      <a href="./?action=clients&opt=del_area&id=<?php echo $ar["id"]; ?>" 
                         class="btn btn-outline-danger btn-sm py-1 px-2 font-weight-bold"
                         onclick="return confirm('¿Seguro que deseas eliminar esta área?');"
                         style="border: 1.5px solid #fca5a5; font-size: 0.74rem;">
                        Borrar
                      </a>
                    <?php endif; ?>
                  </div>
                </div>

              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- =================================================================== -->
      <!-- PESTAÑA 3: BÓVEDA DE FIRMAS DIGITALES DE USUARIOS                    -->
      <!-- =================================================================== -->
      <div class="tab-pane fade <?php echo ($activeTab == 'signatures') ? 'show active' : ''; ?>" id="pane-signatures" role="tabpanel">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 10px;">
          <div>
            <h5 class="font-weight-bold mb-0" style="color: #0f172a;">Bóveda de Firmas Digitales de Usuarios</h5>
            <small class="text-muted">Firmas únicas de identificación y sign-off para solicitantes y desarrolladores de la célula.</small>
          </div>
          <div>
            <button type="button" class="btn btn-sm btn-primary font-weight-bold px-3 btn-new-signature" style="background-color: #4f46e5; border-color: #4f46e5; border-radius: 6px;">
              + Registrar Nueva Firma
            </button>
          </div>
        </div>

        <div class="table-responsive">
          <table id="dtSignatures" class="table table-hover table-bordered mb-0" style="font-size: 0.84rem;">
            <thead style="background-color: #f8fafc; color: #0f172a; border-bottom: 2px solid #cbd5e1;">
              <tr>
                <th style="width: 60px;">#</th>
                <th>Código de Firma Digital</th>
                <th>Titular Asignado</th>
                <th>Correo Electrónico</th>
                <th>Tipo de Usuario</th>
                <th>Área / Negocio</th>
                <th style="width: 100px;">Proyectos</th>
                <th style="width: 90px;">Estatus</th>
                <th style="width: 120px;">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($signaturesList as $s): ?>
                <tr>
                  <td class="font-weight-bold text-muted"><?php echo $s["id"]; ?></td>
                  <td>
                    <span class="signature-code-badge">
                      <?php echo htmlspecialchars($s["signature_code"]); ?>
                      <button type="button" class="btn-copy-code" onclick="navigator.clipboard.writeText('<?php echo htmlspecialchars($s["signature_code"]); ?>'); alert('Firma copiada: <?php echo htmlspecialchars($s["signature_code"]); ?>');">
                        Copiar
                      </button>
                    </span>
                  </td>
                  <td>
                    <strong style="color: #0f172a;"><?php echo htmlspecialchars($s["holder_name"]); ?></strong>
                    <?php if (!empty($s["notes"])): ?>
                      <div class="small text-muted font-weight-500"><?php echo htmlspecialchars($s["notes"]); ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($s["holder_email"]); ?></td>
                  <td>
                    <?php if ($s["holder_type"] == 'usuario_interno'): ?>
                      <span class="badge px-2 py-1" style="background-color: #0f172a; color: #ffffff; font-weight: 700;">
                        Equipo DEV
                      </span>
                    <?php else: ?>
                      <span class="badge px-2 py-1" style="background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-weight: 700;">
                        Solicitante
                      </span>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($s["project_name"] ?? "General"); ?></td>
                  <td class="text-center font-weight-bold">
                    <span class="badge badge-light border"><?php echo $s["signed_tickets"]; ?> firmas</span>
                  </td>
                  <td>
                    <?php if ($s["status"] == 'activa'): ?>
                      <span class="badge px-2 py-1 font-weight-bold" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Vigente</span>
                    <?php else: ?>
                      <span class="badge px-2 py-1 font-weight-bold" style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">Inactiva</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <button type="button" 
                            class="btn btn-outline-primary btn-sm py-0 px-2 font-weight-bold btn-edit-signature" 
                            data-id="<?php echo $s["id"]; ?>"
                            data-signature_code="<?php echo htmlspecialchars($s["signature_code"]); ?>"
                            data-holder_name="<?php echo htmlspecialchars($s["holder_name"]); ?>"
                            data-holder_email="<?php echo htmlspecialchars($s["holder_email"]); ?>"
                            data-holder_type="<?php echo $s["holder_type"]; ?>"
                            data-project_id="<?php echo $s["project_id"]; ?>"
                            data-status="<?php echo $s["status"]; ?>"
                            data-notes="<?php echo htmlspecialchars($s["notes"]); ?>"
                            style="border: 1.5px solid #818cf8; color: #4338ca;">
                      Editar
                    </button>
                    <a href="./?action=clients&opt=del_signature&id=<?php echo $s["id"]; ?>" 
                       class="btn btn-outline-danger btn-sm py-0 px-2 font-weight-bold" 
                       onclick="return confirm('¿Seguro que deseas eliminar esta firma digital?');"
                       style="border: 1.5px solid #fca5a5;">
                      Borrar
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: DAR DE ALTA / EDITAR CLIENTE                      -->
<!-- ======================================================== -->
<div class="modal fade" id="modalClientForm" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0" style="border-radius: 10px; overflow: hidden;">
      
      <form method="post" id="formClientAction" action="./?action=clients&opt=add_client">
        <input type="hidden" name="id" id="clientIdInput" value="0">

        <div class="modal-header py-3" style="background-color: #0f172a; color: #ffffff;">
          <h5 class="modal-title font-weight-bold" id="modalClientTitle">
            Dar de Alta Nuevo Cliente / Solicitante
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body p-4" style="background-color: #ffffff;">
          
          <div class="form-row">
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Nombre y Apellidos *</label>
              <input type="text" name="name" id="clientNameInput" class="form-control form-control-sm font-weight-bold" placeholder="Ej. Dra. Mariana Torres" required style="border: 1.5px solid #cbd5e1;">
            </div>
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Correo Institucional *</label>
              <input type="email" name="email" id="clientEmailInput" class="form-control form-control-sm font-weight-bold" placeholder="usuario@psicofarma.com.mx" required style="border: 1.5px solid #cbd5e1;">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Puesto / Cargo</label>
              <input type="text" name="position" id="clientPositionInput" class="form-control form-control-sm" placeholder="Ej. Gerente de Calidad y Farmacovigilancia" style="border: 1.5px solid #cbd5e1;">
            </div>
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Teléfono / Extensión</label>
              <input type="text" name="phone" id="clientPhoneInput" class="form-control form-control-sm" placeholder="Ej. 55-5555-1234 Ext. 402" style="border: 1.5px solid #cbd5e1;">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Área de Negocio *</label>
              <select name="project_id" id="clientProjectIdInput" class="form-control form-control-sm font-weight-bold" style="border: 1.5px solid #cbd5e1;">
                <?php foreach ($areasList as $ar): ?>
                  <option value="<?php echo $ar["id"]; ?>"><?php echo htmlspecialchars($ar["name"]); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Sede / Ubicación *</label>
              <select name="person_id" id="clientPersonIdInput" class="form-control form-control-sm font-weight-bold" style="border: 1.5px solid #cbd5e1;">
                <?php foreach ($sedesList as $sd): ?>
                  <option value="<?php echo $sd["id"]; ?>"><?php echo htmlspecialchars($sd["name"]); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-8">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">
                Firma Digital Asignada (Clave de Seguimiento & Sign-off) *
              </label>
              <div class="input-group input-group-sm">
                <input type="text" name="signature_code" id="clientSignatureCodeInput" class="form-control text-uppercase font-weight-bold" placeholder="Ej. MARIANA-2026" required style="border: 1.5px solid #cbd5e1;">
                <div class="input-group-append">
                  <button type="button" class="btn btn-outline-secondary font-weight-bold" id="btnGenClientSignature">
                    Generar Clave
                  </button>
                </div>
              </div>
              <small class="text-muted">Esta firma permite al cliente consultar avances y dar por finalizadas las solicitudes.</small>
            </div>
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Estado *</label>
              <select name="status" id="clientStatusInput" class="form-control form-control-sm font-weight-bold" style="border: 1.5px solid #cbd5e1;">
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
              </select>
            </div>
          </div>

          <div class="form-group mb-0">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Notas o Instrucciones</label>
            <textarea name="notes" id="clientNotesInput" rows="2" class="form-control form-control-sm" placeholder="Detalles de perfil, acuerdos de nivel de servicio o información relevante del solicitante..." style="border: 1.5px solid #cbd5e1;"></textarea>
          </div>

        </div>

        <div class="modal-footer py-2" style="background: #f8fafc; border-top: 1.5px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4" id="btnSubmitClient" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none;">
            Guardar Cliente
          </button>
        </div>

      </form>

    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: DAR DE ALTA / EDITAR ÁREA                         -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAreaForm" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content shadow-lg border-0" style="border-radius: 10px; overflow: hidden;">
      
      <form method="post" id="formAreaAction" action="./?action=clients&opt=add_area">
        <input type="hidden" name="id" id="areaIdInput" value="0">

        <div class="modal-header py-3" style="background-color: #0f172a; color: #ffffff;">
          <h5 class="modal-title font-weight-bold" id="modalAreaTitle">
            Dar de Alta Área de Negocio
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body p-4" style="background-color: #ffffff;">
          
          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Nombre del Área *</label>
            <input type="text" name="name" id="areaNameInput" class="form-control form-control-sm font-weight-bold" placeholder="Ej. Logística & Distribución" required style="border: 1.5px solid #cbd5e1;">
          </div>

          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Responsable / Líder</label>
            <input type="text" name="leader" id="areaLeaderInput" class="form-control form-control-sm font-weight-bold" placeholder="Ej. Lic. Laura Mendoza" style="border: 1.5px solid #cbd5e1;">
          </div>

          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Correo Electrónico de Contacto</label>
            <input type="email" name="email" id="areaEmailInput" class="form-control form-control-sm" placeholder="area@psicofarma.com.mx" style="border: 1.5px solid #cbd5e1;">
          </div>

          <div class="form-group mb-0">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Descripción de Funciones y Alcance</label>
            <textarea name="description" id="areaDescriptionInput" rows="3" class="form-control form-control-sm" placeholder="Funciones operativas, procesos a su cargo y alcance de iniciativas..." style="border: 1.5px solid #cbd5e1;"></textarea>
          </div>

        </div>

        <div class="modal-footer py-2" style="background: #f8fafc; border-top: 1.5px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4" id="btnSubmitArea" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none;">
            Guardar Área
          </button>
        </div>

      </form>

    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: REGISTRAR / EDITAR FIRMA DIGITAL                  -->
<!-- ======================================================== -->
<div class="modal fade" id="modalSignatureForm" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content shadow-lg border-0" style="border-radius: 10px; overflow: hidden;">
      
      <form method="post" id="formSignatureAction" action="./?action=clients&opt=add_signature">
        <input type="hidden" name="id" id="signatureIdInput" value="0">

        <div class="modal-header py-3" style="background-color: #0f172a; color: #ffffff;">
          <h5 class="modal-title font-weight-bold" id="modalSignatureTitle">
            Registrar Firma Digital de Usuario
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body p-4" style="background-color: #ffffff;">
          
          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Código de Firma Digital *</label>
            <div class="input-group input-group-sm">
              <input type="text" name="signature_code" id="signatureCodeField" class="form-control text-uppercase font-weight-bold" placeholder="Ej. DEV-NESTOR-2026 o MARIANA-2026" required style="border: 1.5px solid #cbd5e1;">
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary font-weight-bold" id="btnGenSigCode">Generar</button>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Titular Asignado (Nombre Completo) *</label>
            <input type="text" name="holder_name" id="signatureHolderName" class="form-control form-control-sm font-weight-bold" placeholder="Ej. Dr. Alejandro Ruiz" required style="border: 1.5px solid #cbd5e1;">
          </div>

          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Correo Electrónico *</label>
            <input type="email" name="holder_email" id="signatureHolderEmail" class="form-control form-control-sm" placeholder="titular@psicofarma.com.mx" required style="border: 1.5px solid #cbd5e1;">
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Tipo de Usuario *</label>
              <select name="holder_type" id="signatureHolderType" class="form-control form-control-sm font-weight-bold" style="border: 1.5px solid #cbd5e1;">
                <option value="solicitante">Solicitante (Cliente)</option>
                <option value="usuario_interno">Equipo Técnico DEV</option>
              </select>
            </div>
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Estatus *</label>
              <select name="status" id="signatureStatus" class="form-control form-control-sm font-weight-bold" style="border: 1.5px solid #cbd5e1;">
                <option value="activa">Vigente / Activa</option>
                <option value="inactiva">Revocada / Inactiva</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Área Asociada *</label>
            <select name="project_id" id="signatureProjectId" class="form-control form-control-sm font-weight-bold" style="border: 1.5px solid #cbd5e1;">
              <?php foreach ($areasList as $ar): ?>
                <option value="<?php echo $ar["id"]; ?>"><?php echo htmlspecialchars($ar["name"]); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group mb-0">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Notas de Autorización</label>
            <input type="text" name="notes" id="signatureNotes" class="form-control form-control-sm" placeholder="Ej. Aprobador oficial de órdenes de cambio en SAP" style="border: 1.5px solid #cbd5e1;">
          </div>

        </div>

        <div class="modal-footer py-2" style="background: #f8fafc; border-top: 1.5px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4" id="btnSubmitSignature" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none;">
            Guardar Firma
          </button>
        </div>

      </form>

    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  // Inicializar DataTables
  $('#dtClients').DataTable({
    "pageLength": 25,
    "language": {
      "search": "Buscar cliente:",
      "lengthMenu": "Mostrar _MENU_ registros",
      "info": "Mostrando _START_ a _END_ de _TOTAL_ clientes",
      "infoEmpty": "No hay clientes registrados",
      "zeroRecords": "No se encontraron clientes coincidentes",
      "paginate": { "first": "Primero", "last": "Último", "next": "Siguiente", "previous": "Anterior" }
    }
  });

  $('#dtSignatures').DataTable({
    "pageLength": 25,
    "language": {
      "search": "Buscar firma:",
      "lengthMenu": "Mostrar _MENU_ firmas",
      "info": "Mostrando _START_ a _END_ de _TOTAL_ firmas",
      "infoEmpty": "No hay firmas registradas",
      "zeroRecords": "No se encontraron firmas coincidentes",
      "paginate": { "first": "Primero", "last": "Último", "next": "Siguiente", "previous": "Anterior" }
    }
  });

  // Conmutación automática de pestañas según hash en la URL
  var urlParams = new URLSearchParams(window.location.search);
  var currentTabParam = urlParams.get('tab');
  if (currentTabParam) {
    $('#tab-' + currentTabParam + '-link').tab('show');
  }

  // ==========================================
  // CLIENTES: NUEVO & EDITAR
  // ==========================================
  $('.btn-new-client').on('click', function() {
    $('#modalClientTitle').text('Dar de Alta Nuevo Cliente / Solicitante');
    $('#formClientAction').attr('action', './?action=clients&opt=add_client');
    $('#clientIdInput').val(0);
    $('#clientNameInput').val('');
    $('#clientEmailInput').val('');
    $('#clientPhoneInput').val('');
    $('#clientPositionInput').val('');
    $('#clientSignatureCodeInput').val('');
    $('#clientStatusInput').val(1);
    $('#clientNotesInput').val('');
    $('#modalClientForm').modal('show');
  });

  $(document).on('click', '.btn-edit-client', function() {
    var b = $(this);
    $('#modalClientTitle').text('Editar Cliente: ' + b.data('name'));
    $('#formClientAction').attr('action', './?action=clients&opt=edit_client');
    $('#clientIdInput').val(b.data('id'));
    $('#clientNameInput').val(b.data('name'));
    $('#clientEmailInput').val(b.data('email'));
    $('#clientPhoneInput').val(b.data('phone'));
    $('#clientPositionInput').val(b.data('position'));
    $('#clientProjectIdInput').val(b.data('project_id'));
    $('#clientPersonIdInput').val(b.data('person_id'));
    $('#clientSignatureCodeInput').val(b.data('signature_code'));
    $('#clientStatusInput').val(b.data('status'));
    $('#clientNotesInput').val(b.data('notes'));
    $('#modalClientForm').modal('show');
  });

  $('#btnGenClientSignature').on('click', function() {
    var rawName = $('#clientNameInput').val().trim();
    var prefix = rawName.split(' ')[0].replace(/[^A-Za-z0-9]/g, '').toUpperCase() || 'CLI';
    var gen = prefix + '-2026-' + Math.floor(100 + Math.random() * 900);
    $('#clientSignatureCodeInput').val(gen);
  });

  // ==========================================
  // ÁREAS: NUEVA & EDITAR
  // ==========================================
  $('.btn-new-area').on('click', function() {
    $('#modalAreaTitle').text('Dar de Alta Área de Negocio');
    $('#formAreaAction').attr('action', './?action=clients&opt=add_area');
    $('#areaIdInput').val(0);
    $('#areaNameInput').val('');
    $('#areaLeaderInput').val('');
    $('#areaEmailInput').val('');
    $('#areaDescriptionInput').val('');
    $('#modalAreaForm').modal('show');
  });

  $(document).on('click', '.btn-edit-area', function() {
    var b = $(this);
    $('#modalAreaTitle').text('Editar Área: ' + b.data('name'));
    $('#formAreaAction').attr('action', './?action=clients&opt=edit_area');
    $('#areaIdInput').val(b.data('id'));
    $('#areaNameInput').val(b.data('name'));
    $('#areaLeaderInput').val(b.data('leader'));
    $('#areaEmailInput').val(b.data('email'));
    $('#areaDescriptionInput').val(b.data('description'));
    $('#modalAreaForm').modal('show');
  });

  // ==========================================
  // FIRMAS: NUEVA & EDITAR
  // ==========================================
  $('.btn-new-signature').on('click', function() {
    $('#modalSignatureTitle').text('Registrar Firma Digital de Usuario');
    $('#formSignatureAction').attr('action', './?action=clients&opt=add_signature');
    $('#signatureIdInput').val(0);
    $('#signatureCodeField').val('');
    $('#signatureHolderName').val('');
    $('#signatureHolderEmail').val('');
    $('#signatureHolderType').val('solicitante');
    $('#signatureStatus').val('activa');
    $('#signatureNotes').val('');
    $('#modalSignatureForm').modal('show');
  });

  $(document).on('click', '.btn-edit-signature', function() {
    var b = $(this);
    $('#modalSignatureTitle').text('Editar Firma: ' + b.data('signature_code'));
    $('#formSignatureAction').attr('action', './?action=clients&opt=edit_signature');
    $('#signatureIdInput').val(b.data('id'));
    $('#signatureCodeField').val(b.data('signature_code'));
    $('#signatureHolderName').val(b.data('holder_name'));
    $('#signatureHolderEmail').val(b.data('holder_email'));
    $('#signatureHolderType').val(b.data('holder_type'));
    $('#signatureProjectId').val(b.data('project_id'));
    $('#signatureStatus').val(b.data('status'));
    $('#signatureNotes').val(b.data('notes'));
    $('#modalSignatureForm').modal('show');
  });

  $('#btnGenSigCode').on('click', function() {
    var raw = $('#signatureHolderName').val().trim();
    var type = $('#signatureHolderType').val();
    var pfx = (type === 'usuario_interno') ? 'DEV-' : '';
    var namePart = raw.split(' ')[0].replace(/[^A-Za-z0-9]/g, '').toUpperCase() || 'USR';
    var gen = pfx + namePart + '-2026-' + Math.floor(100 + Math.random() * 900);
    $('#signatureCodeField').val(gen);
  });
});
</script>
