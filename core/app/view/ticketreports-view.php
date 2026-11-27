<?php
// ticketreports-view.php
// Reporte de Solicitudes, Gestión de Integrantes y Desempeño del Equipo

$filters = array(
    "start_date"         => isset($_GET["start_date"]) ? trim($_GET["start_date"]) : "",
    "end_date"           => isset($_GET["end_date"]) ? trim($_GET["end_date"]) : "",
    "status_id"          => isset($_GET["status_id"]) ? intval($_GET["status_id"]) : 0,
    "priority_id"        => isset($_GET["priority_id"]) ? intval($_GET["priority_id"]) : 0,
    "project_id"         => isset($_GET["project_id"]) ? intval($_GET["project_id"]) : 0,
    "category_id"        => isset($_GET["category_id"]) ? intval($_GET["category_id"]) : 0,
    "asigned_id"         => isset($_GET["asigned_id"]) ? intval($_GET["asigned_id"]) : 0,
    "assigned_member_id" => isset($_GET["assigned_member_id"]) ? intval($_GET["assigned_member_id"]) : 0,
    "kind_id"            => isset($_GET["kind_id"]) ? intval($_GET["kind_id"]) : 0,
    "q"                  => isset($_GET["q"]) ? trim($_GET["q"]) : "",
    "hide_completed"     => isset($_GET["hide_completed"]) ? intval($_GET["hide_completed"]) : 0
);

$is_team_account = UserData::isTeamAccount();

// Consultar catálogos para los selectores
$statuses   = StatusData::getAll();
$priorities = PriorityData::getAll();
$projects   = ProjectData::getAll();
$categories = CategoryData::getAll();
$kinds      = KindData::getAll();
if ($is_team_account) {
    $team_id = UserData::getCurrentTeamId();
    $assignment_users = TeamMemberData::getForTeam($team_id);
    $persons = PersonData::getAll();
    $filters["asigned_id"] = 0;
} else {
    $assignment_users = UserData::getBySQL("SELECT * FROM user WHERE kind IN (1,2) AND status = 1 ORDER BY id ASC");
    if (empty($assignment_users)) {
        $assignment_users = UserData::getAll();
    }
    $persons = PersonData::getAll();
}

// Consultar KPIs operativos, desempeño del equipo y listado filtrado
$kpis            = TicketData::getKPIs($filters);
$tickets         = TicketData::getFiltered($filters);
$byStatus        = TicketData::getGroupedStats("status", $filters);
$byPriority      = TicketData::getGroupedStats("priority", $filters);
$byProject       = TicketData::getGroupedStats("project", $filters);
$teamPerformance = TicketData::getTeamPerformance($filters);

// Métricas consolidadas de capacidad del equipo
$team_members_count = 0;
$members_with_active_load = 0;
foreach ($teamPerformance as $tp) {
    if (intval($tp["member_id"]) > 0) {
        $team_members_count++;
        if (intval($tp["abiertos"]) > 0) {
            $members_with_active_load++;
        }
    }
}
$avg_load_per_member = $team_members_count > 0 ? round(intval($kpis["en_cola"]) / $team_members_count, 1) : 0;

$member_avatar_palette = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed', '#0f766e', '#be123c'];

// Construir query string actual para exportar con los mismos filtros
$exportQuery = http_build_query($filters);
?>

<!-- Encabezado y Acciones Rápidas -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
  <div>
    <h3 class="mb-0 font-weight-bold text-dark">Desempeño del Equipo y Reporte de Solicitudes</h3>
    <small class="text-muted">Monitorea la recepción de solicitudes, la carga por integrante y los tiempos de resolución del equipo.</small>
  </div>
  <div class="mt-2 mt-md-0 d-flex align-items-center flex-wrap" style="gap: 6px;">
    <a href="<?php echo $is_team_account ? './?view=teamsettings' : './?view=settings'; ?>" class="btn btn-outline-primary btn-sm shadow-sm font-weight-bold">
      Gestionar Equipo
    </a>
    <button type="button" class="btn btn-primary btn-sm shadow-sm" data-toggle="modal" data-target="#modalNewTicket">
      <strong>+ Nueva solicitud</strong>
    </button>
    <a href="./?action=exporttickets&format=xlsx&<?php echo htmlspecialchars($exportQuery); ?>" class="btn btn-success btn-sm shadow-sm">
      Descargar Excel (.xlsx)
    </a>
    <a href="./?action=exporttickets&format=pdf&<?php echo htmlspecialchars($exportQuery); ?>" target="_blank" class="btn btn-danger btn-sm shadow-sm">
      Descargar PDF (.pdf)
    </a>
  </div>
</div>

<!-- Tarjetas KPI Operativas Superiores -->
<div class="row">
  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-primary kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;"><?php echo intval($kpis["total"]); ?></div>
          <div class="text-uppercase small font-weight-bold">Solicitudes Recibidas</div>
          <div class="small mt-1" style="opacity:0.88;">
            En Desarrollo: <strong><?php echo intval($kpis["en_desarrollo"]); ?></strong> &bull;
            En Revisión: <strong><?php echo intval($kpis["en_revision"]); ?></strong>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-warning kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;"><?php echo intval($kpis["en_cola"]); ?></div>
          <div class="text-uppercase small font-weight-bold">Backlog Activo</div>
          <div class="small mt-1" style="opacity:0.92;">
            Pendientes: <strong><?php echo intval($kpis["pendientes"]); ?></strong> &bull;
            Sin asignar: <strong><?php echo intval($kpis["sin_asignar"]); ?></strong>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-success kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;">
            <?php echo intval($kpis["terminados"]); ?> <small style="font-size:1rem;">(<?php echo $kpis["tasa_resolucion"]; ?>%)</small>
          </div>
          <div class="text-uppercase small font-weight-bold">Finalizadas / Eficiencia</div>
          <div class="small mt-1" style="opacity:0.92;">
            SLA Promedio: <strong><?php echo $kpis["avg_hours"]; ?> hrs</strong>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-info kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;">
            <?php echo $team_members_count; ?> <small style="font-size:0.95rem;">integrantes</small>
          </div>
          <div class="text-uppercase small font-weight-bold">Capacidad del Equipo</div>
          <div class="small mt-1" style="opacity:0.92;">
            Carga prom.: <strong><?php echo $avg_load_per_member; ?>/persona</strong> &bull;
            Alta prio.: <strong><?php echo intval($kpis["prioridad_alta"]); ?></strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Panel de Filtros Dinámicos -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
    <strong class="text-dark">Filtros Dinámicos del Reporte</strong>
    <a href="./?view=<?php echo isset($_GET['view']) && $_GET['view']=='index' ? 'index' : 'ticketreports'; ?>" class="btn btn-outline-secondary btn-sm py-0">Limpiar Filtros</a>
  </div>
  <div class="card-body py-3">
    <form id="filterForm" method="get" action="./">
      <input type="hidden" name="view" value="<?php echo isset($_GET['view']) && $_GET['view']=='index' ? 'index' : 'ticketreports'; ?>">
      <div class="form-row align-items-end">
        <div class="form-group col-md-6 col-lg-3 mb-2">
          <div class="filter-label">Integrante Asignado</div>
          <select name="<?php echo $is_team_account ? 'assigned_member_id' : 'asigned_id'; ?>" class="form-control form-control-sm select2-filter">
            <option value="0">-- Todos los integrantes --</option>
            <?php foreach($assignment_users as $u): ?>
              <option value="<?php echo $u->id; ?>" <?php if(($is_team_account ? $filters["assigned_member_id"] : $filters["asigned_id"]) == $u->id) echo "selected"; ?>>
                <?php echo htmlspecialchars(trim($u->name." ".($u->lastname ?? ""))); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group col-md-6 col-lg-2 mb-2">
          <div class="filter-label">Estado</div>
          <select name="status_id" class="form-control form-control-sm select2-filter">
            <option value="0">-- Todos --</option>
            <?php foreach($statuses as $s): ?>
              <option value="<?php echo $s->id; ?>" <?php if($filters["status_id"]==$s->id) echo "selected"; ?>>
                <?php echo htmlspecialchars($s->name); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group col-md-6 col-lg-2 mb-2">
          <div class="filter-label">Prioridad</div>
          <select name="priority_id" class="form-control form-control-sm select2-filter">
            <option value="0">-- Todas --</option>
            <?php foreach($priorities as $p): ?>
              <option value="<?php echo $p->id; ?>" <?php if($filters["priority_id"]==$p->id) echo "selected"; ?>>
                <?php echo htmlspecialchars($p->name); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group col-md-6 col-lg-2 mb-2">
          <div class="filter-label">Área</div>
          <select name="project_id" class="form-control form-control-sm select2-filter">
            <option value="0">-- Todas --</option>
            <?php foreach($projects as $pr): ?>
              <option value="<?php echo $pr->id; ?>" <?php if($filters["project_id"]==$pr->id) echo "selected"; ?>>
                <?php echo htmlspecialchars($pr->name); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group col-md-6 col-lg-2 mb-2">
          <div class="filter-label">Categoría</div>
          <select name="category_id" class="form-control form-control-sm select2-filter">
            <option value="0">-- Todas --</option>
            <?php foreach($categories as $c): ?>
              <option value="<?php echo $c->id; ?>" <?php if($filters["category_id"]==$c->id) echo "selected"; ?>>
                <?php echo htmlspecialchars(explode(':', $c->name)[0]); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group col-md-6 col-lg-1 mb-2">
          <button type="submit" class="btn btn-primary btn-sm btn-block font-weight-bold" title="Aplicar Filtros">
            Filtrar
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Desempeño Individual y Balanceo de Carga del Equipo -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap">
    <div>
      <strong class="text-dark" style="font-size: 1.02rem;">Desempeño y Carga por Integrante del Equipo</strong>
      <small class="text-muted d-block d-md-inline ml-md-2">
        <?php echo $members_with_active_load; ?> de <?php echo $team_members_count; ?> integrantes con solicitudes activas
      </small>
    </div>
    <a href="<?php echo $is_team_account ? './?view=teamsettings' : './?view=settings'; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2 mt-1 mt-md-0">
      Administrar integrantes
    </a>
  </div>
  <div class="card-body p-0">
    <?php if (count($teamPerformance) > 0): ?>
    <div class="table-responsive">
      <table class="table table-sm table-hover table-striped mb-0">
        <thead class="thead-light">
          <tr>
            <th>Integrante</th>
            <th class="text-center">Total</th>
            <th class="text-center">Recibidas</th>
            <th class="text-center">En Desarrollo</th>
            <th class="text-center">En Revisión</th>
            <th class="text-center">Finalizadas</th>
            <th class="text-center">SLA Prom.</th>
            <th class="text-center" style="width: 150px;">Eficacia</th>
            <th class="text-center">Carga Actual</th>
            <th class="text-center">Cola</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($teamPerformance as $idx => $tp):
            $mid = intval($tp["member_id"]);
            $pctM = $tp["total"] > 0 ? round(($tp["resueltos"] / $tp["total"]) * 100) : 0;
            $openCount = intval($tp["abiertos"]);
            if ($openCount === 0) {
                $loadLabel = "Disponible";
                $loadClass = "badge-success";
            } elseif ($openCount <= 3) {
                $loadLabel = "Moderada (" . $openCount . ")";
                $loadClass = "badge-info text-white";
            } else {
                $loadLabel = "Alta (" . $openCount . ")";
                $loadClass = "badge-danger";
            }
            $nameParts = preg_split('/\s+/', trim($tp["label"]));
            $initials = strtoupper(substr($nameParts[0] ?? 'I', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
            $avatarBg = $member_avatar_palette[$idx % count($member_avatar_palette)];
            $hasImg = !empty($tp["image"]) && file_exists($tp["image"]);
          ?>
          <tr>
            <td class="align-middle">
              <div class="d-flex align-items-center">
                <?php if ($hasImg): ?>
                  <img src="<?php echo htmlspecialchars($tp["image"]); ?>" alt="<?php echo htmlspecialchars($tp["label"]); ?>" class="mr-2 flex-shrink-0" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; border: 1px solid #cbd5e1;">
                <?php else: ?>
                  <div class="mr-2 d-flex align-items-center justify-content-center text-white font-weight-bold flex-shrink-0" style="width: 30px; height: 30px; border-radius: 50%; background-color: <?php echo $mid > 0 ? $avatarBg : '#64748b'; ?>; font-size: 0.72rem;">
                    <?php echo htmlspecialchars($initials ?: 'I'); ?>
                  </div>
                <?php endif; ?>
                <div>
                  <strong class="text-dark"><?php echo htmlspecialchars($tp["label"]); ?></strong>
                  <?php if (!empty($tp["role_title"])): ?>
                    <div class="small text-muted" style="line-height: 1.15;"><?php echo htmlspecialchars(explode('&', $tp["role_title"])[0]); ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td class="text-center align-middle"><span class="badge badge-dark px-2"><?php echo $tp["total"]; ?></span></td>
            <td class="text-center align-middle"><span class="badge badge-warning text-white"><?php echo $tp["pendientes"]; ?></span></td>
            <td class="text-center align-middle"><span class="badge badge-primary"><?php echo $tp["en_desarrollo"]; ?></span></td>
            <td class="text-center align-middle"><span class="badge badge-secondary"><?php echo $tp["en_revision"]; ?></span></td>
            <td class="text-center align-middle"><span class="badge badge-success"><?php echo $tp["resueltos"]; ?></span></td>
            <td class="text-center align-middle small font-weight-bold text-muted">
              <?php echo $tp["avg_hours"] !== null ? $tp["avg_hours"] . ' hrs' : '—'; ?>
            </td>
            <td class="align-middle">
              <div class="progress progress-xs mt-1">
                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pctM; ?>%"></div>
              </div>
              <small class="text-muted font-weight-bold"><?php echo $pctM; ?>%</small>
            </td>
            <td class="text-center align-middle">
              <span class="badge <?php echo $loadClass; ?> px-2 py-1"><?php echo $loadLabel; ?></span>
            </td>
            <td class="text-center align-middle">
              <?php if ($mid > 0): ?>
                <a href="./?view=devcockpit&dev_id=<?php echo $mid; ?>" class="btn btn-outline-primary btn-sm py-0 px-2" title="Ver solicitudes de este integrante en Mesa de Soporte">
                  Ver cola
                </a>
              <?php else: ?>
                <a href="./?view=devcockpit&dev_id=all" class="btn btn-outline-secondary btn-sm py-0 px-2">
                  Asignar
                </a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="p-3 text-muted small mb-0">No hay integrantes o solicitudes registradas con los criterios actuales.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Sección de Gráficas Interactivas (Chart.js) -->
<div class="row">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-header py-2"><strong>Distribución por Estado</strong></div>
      <div class="card-body">
        <div class="c-chart-wrapper" style="height:230px;">
          <canvas id="chartStatus"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-header py-2"><strong>Solicitudes por Área</strong></div>
      <div class="card-body">
        <div class="c-chart-wrapper" style="height:230px;">
          <canvas id="chartProject"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-header py-2"><strong>Resolución vs Carga por Integrante</strong></div>
      <div class="card-body">
        <div class="c-chart-wrapper" style="height:230px;">
          <canvas id="chartAgent"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Resumen de Cumplimiento por Área -->
<div class="card shadow-sm mb-4">
  <div class="card-header py-2 bg-light"><strong>Resumen de Cumplimiento por Área Solicitante</strong></div>
  <div class="card-body p-0">
    <?php if (count($byProject) > 0): ?>
    <div class="table-responsive">
      <table class="table table-sm table-striped mb-0">
        <thead class="thead-light">
          <tr>
            <th>Área</th>
            <th class="text-center">Total</th>
            <th class="text-center">Activas</th>
            <th class="text-center">Finalizadas</th>
            <th class="text-center" style="width:180px;">% Cumplimiento</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($byProject as $bp): 
            $pct = $bp["total"] > 0 ? round(($bp["resueltos"] / $bp["total"]) * 100) : 0;
          ?>
          <tr>
            <td><strong><?php echo htmlspecialchars($bp["label"]); ?></strong></td>
            <td class="text-center"><span class="badge badge-secondary"><?php echo $bp["total"]; ?></span></td>
            <td class="text-center"><span class="badge badge-warning text-white"><?php echo $bp["abiertos"]; ?></span></td>
            <td class="text-center"><span class="badge badge-success"><?php echo $bp["resueltos"]; ?></span></td>
            <td>
              <div class="progress progress-xs mt-2">
                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pct; ?>%"></div>
              </div>
              <small class="text-muted"><?php echo $pct; ?>%</small>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="p-3 text-muted small mb-0">Sin solicitudes registradas por área.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Tabla Detallada de Solicitudes con DataTables -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 flex-wrap">
    <div class="d-flex align-items-center flex-wrap my-1">
      <strong class="text-dark mr-3" style="font-size: 1.02rem;">
        Detalle de Solicitudes (<span id="countTableVisible"><?php echo count($tickets); ?></span> registros)
      </strong>
      <!-- Interruptor exclusivo para Detalle de Solicitudes -->
      <div class="custom-control custom-switch">
        <input type="checkbox" class="custom-control-input" id="switchHideCompletedTable">
        <label class="custom-control-label font-weight-bold text-secondary" for="switchHideCompletedTable" style="cursor: pointer; user-select: none;">
          Ocultar Finalizadas
        </label>
      </div>
    </div>
    <div class="my-1">
      <a href="./?action=exporttickets&format=xlsx&<?php echo htmlspecialchars($exportQuery); ?>" class="btn btn-outline-success btn-sm">Exportar Vista a Excel</a>
      <a href="./?action=exporttickets&format=pdf&<?php echo htmlspecialchars($exportQuery); ?>" target="_blank" class="btn btn-outline-danger btn-sm">Exportar Vista a PDF</a>
    </div>
  </div>
  <div class="card-body">
    <?php if(count($tickets) > 0): ?>
    <div class="table-responsive">
      <table id="dtReportTickets" class="table table-bordered table-hover table-striped table-sm" style="width:100%">
        <thead class="thead-dark">
          <tr>
            <th>Estado</th>
            <th>Prioridad</th>
            <th>Solicitud</th>
            <th>Área</th>
            <th>Categoría</th>
            <th>Solicitante</th>
            <th>Sede</th>
            <th>Integrante Asignado</th>
            <th>Creación</th>
            <th>Hrs</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($tickets as $t): ?>
          <tr>
            <td>
              <span class="badge badge-status-<?php echo intval($t->status_id); ?> px-2 py-1">
                <?php echo htmlspecialchars($t->status_name); ?>
              </span>
            </td>
            <td>
              <span class="badge badge-priority-<?php echo intval($t->priority_id); ?> px-2 py-1">
                <?php echo htmlspecialchars($t->priority_name); ?>
              </span>
            </td>
            <td>
              <strong><?php echo htmlspecialchars($t->title); ?></strong>
              <div class="small text-muted text-truncate" style="max-width:240px;" title="<?php echo htmlspecialchars($t->description); ?>">
                <?php echo htmlspecialchars($t->description); ?>
              </div>
            </td>
            <td><?php echo htmlspecialchars($t->project_name); ?></td>
            <td>
              <small class="font-weight-bold"><?php echo htmlspecialchars(explode(':', $t->category_name)[0]); ?></small>
            </td>
            <td><?php echo htmlspecialchars($t->notificador ?: $t->creator_name); ?></td>
            <td><?php echo htmlspecialchars($t->person_name); ?></td>
            <td><?php echo htmlspecialchars($t->asigned_name); ?></td>
            <td class="small"><?php echo substr($t->created_at, 0, 16); ?></td>
            <td class="text-center"><span class="badge badge-light"><?php echo intval($t->elapsed_hours); ?>h</span></td>
            <td class="text-center">
              <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn-edit-ticket"
                data-id="<?php echo $t->id; ?>"
                data-code="<?php echo htmlspecialchars($t->code); ?>"
                data-title="<?php echo htmlspecialchars($t->title); ?>"
                data-status="<?php echo $t->status_id; ?>"
                data-priority="<?php echo $t->priority_id; ?>"
                data-asigned="<?php echo $t->asigned_id; ?>"
                data-assigned-member="<?php echo intval($t->assigned_member_id ?? 0); ?>">
                Gestionar
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="alert alert-warning mb-0">No se encontraron solicitudes con los criterios seleccionados.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Modal para Crear Nueva Solicitud -->
<div class="modal fade" id="modalNewTicket" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form method="post" action="./?action=saveticket&opt=add">
        <div class="modal-header bg-primary text-white py-2">
          <h5 class="modal-title">Registrar nueva solicitud</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label class="filter-label">Folio / Código</label>
              <input type="text" name="code" class="form-control form-control-sm" value="TK-<?php echo date('Y'); ?>-<?php echo str_pad(intval($kpis['total'])+1, 3, '0', STR_PAD_LEFT); ?>" required>
            </div>
            <div class="form-group col-md-4">
              <label class="filter-label">Nombre del Solicitante</label>
              <input type="text" name="notificador" class="form-control form-control-sm" placeholder="Ej. Lic. Mariana Torres / Operaciones" required>
            </div>
            <div class="form-group col-md-4">
              <label class="filter-label">Sede / Unidad</label>
              <select name="person_id" class="form-control form-control-sm">
                <?php foreach($persons as $pe): ?>
                  <option value="<?php echo $pe->id; ?>"><?php echo htmlspecialchars(trim($pe->name." ".$pe->lastname)); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="filter-label">Título / Asunto de la Solicitud</label>
            <input type="text" name="title" class="form-control form-control-sm" placeholder="Describa brevemente el requerimiento o incidencia" required>
          </div>
          <div class="form-group">
            <label class="filter-label">Descripción Detallada</label>
            <textarea name="description" rows="4" class="form-control form-control-sm" required></textarea>
          </div>
          <div class="form-row">
            <div class="form-group col-md-3">
              <label class="filter-label">Área</label>
              <select name="project_id" class="form-control form-control-sm">
                <?php foreach($projects as $pr): ?>
                  <option value="<?php echo $pr->id; ?>"><?php echo htmlspecialchars($pr->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label class="filter-label">Categoría</label>
              <select name="category_id" class="form-control form-control-sm">
                <?php foreach($categories as $c): ?>
                  <option value="<?php echo $c->id; ?>"><?php echo htmlspecialchars(explode(':', $c->name)[0]); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-2">
              <label class="filter-label">Prioridad</label>
              <select name="priority_id" class="form-control form-control-sm">
                <?php foreach($priorities as $p): ?>
                  <option value="<?php echo $p->id; ?>"><?php echo htmlspecialchars($p->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-2">
              <label class="filter-label">Estado Inicial</label>
              <select name="status_id" class="form-control form-control-sm">
                <?php foreach($statuses as $s): ?>
                  <option value="<?php echo $s->id; ?>"><?php echo htmlspecialchars($s->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-2">
              <label class="filter-label">Integrante Asignado</label>
              <select name="<?php echo $is_team_account ? 'assigned_member_id' : 'asigned_id'; ?>" class="form-control form-control-sm">
                <?php if ($is_team_account): ?>
                  <option value="0">Sin asignar</option>
                <?php endif; ?>
                <?php foreach($assignment_users as $u): ?>
                  <option value="<?php echo $u->id; ?>"><?php echo htmlspecialchars(trim($u->name." ".($u->lastname ?? ""))); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm">Guardar Solicitud</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Rápido para Actualizar Estado y Asignación de una Solicitud -->
<div class="modal fade" id="modalEditTicket" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" action="./?action=saveticket&opt=quickupdate">
        <input type="hidden" name="id" id="edit_ticket_id">
        <div class="modal-header bg-dark text-white py-2">
          <h5 class="modal-title">Gestionar Solicitud</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <p class="font-weight-bold mb-3" id="edit_ticket_title"></p>
          <div class="form-group">
            <label class="filter-label">Estado de la Solicitud</label>
            <select name="status_id" id="edit_ticket_status" class="form-control form-control-sm">
              <?php foreach($statuses as $s): ?>
                <option value="<?php echo $s->id; ?>"><?php echo htmlspecialchars($s->name); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="filter-label">Prioridad</label>
            <select name="priority_id" id="edit_ticket_priority" class="form-control form-control-sm">
              <?php foreach($priorities as $p): ?>
                <option value="<?php echo $p->id; ?>"><?php echo htmlspecialchars($p->name); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group mb-0">
            <label class="filter-label">Integrante Asignado</label>
            <select name="<?php echo $is_team_account ? 'assigned_member_id' : 'asigned_id'; ?>" id="edit_ticket_asigned" class="form-control form-control-sm">
              <?php if ($is_team_account): ?>
                <option value="0">Sin asignar</option>
              <?php endif; ?>
              <?php foreach($assignment_users as $u): ?>
                <option value="<?php echo $u->id; ?>"><?php echo htmlspecialchars(trim($u->name." ".($u->lastname ?? ""))); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-success btn-sm">Actualizar Solicitud</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {
  // Modal de gestión rápida
  $('.btn-edit-ticket').on('click', function() {
    var btn = $(this);
    $('#edit_ticket_id').val(btn.data('id'));
    $('#edit_ticket_title').text(btn.data('title'));
    $('#edit_ticket_status').val(btn.data('status'));
    $('#edit_ticket_priority').val(btn.data('priority'));
    <?php if ($is_team_account): ?>
    $('#edit_ticket_asigned').val(btn.data('assigned-member'));
    <?php else: ?>
    $('#edit_ticket_asigned').val(btn.data('asigned'));
    <?php endif; ?>
    $('#modalEditTicket').modal('show');
  });

  // Inicializar Gráficas con Chart.js
  var statusLabels = <?php echo json_encode(array_column($byStatus, 'label')); ?>;
  var statusValues = <?php echo json_encode(array_map('intval', array_column($byStatus, 'total'))); ?>;

  var projectLabels = <?php echo json_encode(array_column($byProject, 'label')); ?>;
  var projectValues = <?php echo json_encode(array_map('intval', array_column($byProject, 'total'))); ?>;

  var agentLabels   = <?php echo json_encode(array_column($teamPerformance, 'label')); ?>;
  var agentResolved = <?php echo json_encode(array_map('intval', array_column($teamPerformance, 'resueltos'))); ?>;
  var agentActive   = <?php echo json_encode(array_map('intval', array_column($teamPerformance, 'abiertos'))); ?>;

  if (document.getElementById('chartStatus') && typeof Chart !== 'undefined') {
    new Chart(document.getElementById('chartStatus'), {
      type: 'doughnut',
      data: {
        labels: statusLabels,
        datasets: [{
          data: statusValues,
          backgroundColor: ['#f9b115', '#3399ff', '#2eb85c', '#e55353', '#8b5cf6']
        }]
      },
      options: { maintainAspectRatio: false, legend: { position: 'bottom' } }
    });

    new Chart(document.getElementById('chartProject'), {
      type: 'bar',
      data: {
        labels: projectLabels,
        datasets: [{
          label: 'Total Solicitudes',
          backgroundColor: '#321fdb',
          data: projectValues
        }]
      },
      options: {
        maintainAspectRatio: false,
        legend: { display: false },
        scales: { yAxes: [{ ticks: { beginAtZero: true, stepSize: 1 } }] }
      }
    });

    new Chart(document.getElementById('chartAgent'), {
      type: 'bar',
      data: {
        labels: agentLabels,
        datasets: [
          { label: 'Finalizadas', backgroundColor: '#2eb85c', data: agentResolved },
          { label: 'Activas', backgroundColor: '#f9b115', data: agentActive }
        ]
      },
      options: {
        maintainAspectRatio: false,
        legend: { position: 'bottom' },
        scales: { yAxes: [{ ticks: { beginAtZero: true, stepSize: 1 } }] }
      }
    });
  }

  // Inicialización de DataTables y filtro exclusivo de Detalle de Solicitudes
  if ($('#dtReportTickets').length && $.fn.DataTable) {
    var dtReport = $('#dtReportTickets').DataTable({
      "pageLength": 25,
      "order": [[8, "desc"]],
      "language": {
        "search": "Buscar:",
        "lengthMenu": "Mostrar _MENU_ registros",
        "info": "Mostrando _START_ a _END_ de _TOTAL_ registros",
        "infoEmpty": "Mostrando 0 registros",
        "infoFiltered": "(filtrado de _MAX_ registros totales)",
        "zeroRecords": "No se encontraron solicitudes",
        "paginate": {
          "first": "Primero",
          "last": "Último",
          "next": "Siguiente",
          "previous": "Anterior"
        }
      }
    });

    // Filtro instantáneo en cliente exclusivo para Detalle de Solicitudes
    $.fn.dataTable.ext.search.push(
      function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'dtReportTickets') {
          return true;
        }
        if (!$('#switchHideCompletedTable').is(':checked')) {
          return true;
        }
        // Columna 0 corresponde a Estado
        var statusText = (data[0] || '').toLowerCase();
        return statusText.indexOf('terminado') === -1 && statusText.indexOf('finalizada') === -1;
      }
    );

    $('#switchHideCompletedTable').on('change', function() {
      dtReport.draw();
      var visibleCount = dtReport.rows({ filter: 'applied' }).count();
      $('#countTableVisible').text(visibleCount);
    });
  }
});
</script>
