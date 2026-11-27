<?php
// Recolectar filtros GET
$filters = array(
    "start_date"     => isset($_GET["start_date"]) ? trim($_GET["start_date"]) : "",
    "end_date"       => isset($_GET["end_date"]) ? trim($_GET["end_date"]) : "",
    "status_id"      => isset($_GET["status_id"]) ? intval($_GET["status_id"]) : 0,
    "priority_id"    => isset($_GET["priority_id"]) ? intval($_GET["priority_id"]) : 0,
    "project_id"     => isset($_GET["project_id"]) ? intval($_GET["project_id"]) : 0,
    "category_id"    => isset($_GET["category_id"]) ? intval($_GET["category_id"]) : 0,
    "asigned_id"     => isset($_GET["asigned_id"]) ? intval($_GET["asigned_id"]) : 0,
    "assigned_member_id" => isset($_GET["assigned_member_id"]) ? intval($_GET["assigned_member_id"]) : 0,
    "kind_id"        => isset($_GET["kind_id"]) ? intval($_GET["kind_id"]) : 0,
    "q"              => isset($_GET["q"]) ? trim($_GET["q"]) : "",
    "hide_completed" => isset($_GET["hide_completed"]) ? intval($_GET["hide_completed"]) : 0
);

// Consultar catálogos para los selectores
$statuses   = StatusData::getAll();
$priorities = PriorityData::getAll();
$projects   = ProjectData::getAll();
$categories = CategoryData::getAll();
$kinds      = KindData::getAll();
if (UserData::isTeamAccount()) {
    $team_id = UserData::getCurrentTeamId();
    $assignment_users = TeamMemberData::getForTeam($team_id);
    $persons = PersonData::getBySQL("SELECT DISTINCT p.* FROM person p INNER JOIN legticket t ON t.person_id = p.id WHERE t.team_id = ".$team_id);
    $filters["asigned_id"] = 0;
} else {
    $assignment_users = UserData::getAll();
    $persons = PersonData::getAll();
}

// Consultar KPIs, estadísticas agrupadas y listado filtrado
$kpis         = TicketData::getKPIs($filters);
$tickets      = TicketData::getFiltered($filters);
$byStatus     = TicketData::getGroupedStats("status", $filters);
$byPriority   = TicketData::getGroupedStats("priority", $filters);
$byProject    = TicketData::getGroupedStats("project", $filters);
$byAgent      = TicketData::getGroupedStats("agent", $filters);

// Construir query string actual para exportar con los mismos filtros
$exportQuery = http_build_query($filters);
?>

<!-- Encabezado y Acciones Rápidas -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
  <div>
    <h3 class="mb-0 font-weight-bold text-dark">Reporte de solicitudes</h3>
    <small class="text-muted">Filtra por área, estado, prioridad o DEV asignado y exporta en tiempo real a Excel o PDF.</small>
  </div>
  <div class="mt-2 mt-md-0">
    <button type="button" class="btn btn-primary btn-sm mr-2 shadow-sm" data-toggle="modal" data-target="#modalNewTicket">
      <strong>+ Nuevo ticket</strong>
    </button>
    <a href="./?action=exporttickets&format=xlsx&<?php echo htmlspecialchars($exportQuery); ?>" class="btn btn-success btn-sm mr-1 shadow-sm">
      Descargar Excel (.xlsx)
    </a>
    <a href="./?action=exporttickets&format=pdf&<?php echo htmlspecialchars($exportQuery); ?>" target="_blank" class="btn btn-danger btn-sm shadow-sm">
      Descargar PDF (.pdf)
    </a>
  </div>
</div>

<!-- Tarjetas KPI Superiores (CoreUI) -->
<div class="row">
  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-primary kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;"><?php echo intval($kpis["total"]); ?></div>
          <div class="text-uppercase small font-weight-bold">Total Proyectos Filtrados</div>
          <div class="small mt-1" style="opacity:0.85;">En Desarrollo: <strong><?php echo intval($kpis["en_desarrollo"]); ?></strong></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-warning kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;"><?php echo intval($kpis["pendientes"]); ?></div>
          <div class="text-uppercase small font-weight-bold">Proyectos Pendientes</div>
          <div class="small mt-1" style="opacity:0.9;">Backlog Activo: <strong><?php echo intval($kpis["pendientes"]) + intval($kpis["en_desarrollo"]); ?></strong></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-success kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;"><?php echo intval($kpis["terminados"]); ?> <small style="font-size:1rem;">(<?php echo $kpis["tasa_resolucion"]; ?>%)</small></div>
          <div class="text-uppercase small font-weight-bold">Proyectos Concluidos / SLA</div>
          <div class="small mt-1" style="opacity:0.9;">Tiempo Promedio: <strong><?php echo $kpis["avg_hours"]; ?> hrs</strong></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card text-white bg-gradient-danger kpi-card">
      <div class="card-body py-3 d-flex justify-content-between align-items-center">
        <div>
          <div class="text-value-lg" style="font-size:1.9rem;font-weight:700;"><?php echo intval($kpis["prioridad_alta"]); ?></div>
          <div class="text-uppercase small font-weight-bold">Prioridad Alta / Críticos</div>
          <div class="small mt-1" style="opacity:0.9;">Cancelados: <strong><?php echo intval($kpis["cancelados"]); ?></strong></div>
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
          <div class="filter-label">DEV Asignado</div>
          <select name="<?php echo UserData::isTeamAccount() ? 'assigned_member_id' : 'asigned_id'; ?>" class="form-control form-control-sm select2-filter">
            <option value="0"><?php echo UserData::isTeamAccount() ? '-- Todos los integrantes --' : '-- Todos los DEVs --'; ?></option>
            <?php foreach($assignment_users as $u): ?>
              <option value="<?php echo $u->id; ?>" <?php if((UserData::isTeamAccount() ? $filters["assigned_member_id"] : $filters["asigned_id"]) == $u->id) echo "selected"; ?>>
                <?php echo htmlspecialchars($u->name." ".$u->lastname); ?>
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
                <?php echo htmlspecialchars($c->name); ?>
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
      <div class="card-header py-2"><strong>Proyectos por Área</strong></div>
      <div class="card-body">
        <div class="c-chart-wrapper" style="height:230px;">
          <canvas id="chartProject"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-header py-2"><strong>Carga y Resolución por DEV</strong></div>
      <div class="card-body">
        <div class="c-chart-wrapper" style="height:230px;">
          <canvas id="chartAgent"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Resumen Ejecutivo por Área y Agente -->
<div class="row">
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-header py-2 bg-light"><strong>Resumen de Cumplimiento por Área</strong></div>
      <div class="card-body p-0">
        <table class="table table-sm table-striped mb-0">
          <thead class="thead-light">
            <tr>
              <th>Área</th>
              <th class="text-center">Total</th>
              <th class="text-center">Abiertos</th>
              <th class="text-center">Resueltos</th>
              <th class="text-center">% Avance</th>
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
              <td style="width:140px;">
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
    </div>
  </div>

  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-header py-2 bg-light"><strong>Productividad por DEV Asignado</strong></div>
      <div class="card-body p-0">
        <table class="table table-sm table-striped mb-0">
          <thead class="thead-light">
            <tr>
              <th>Desarrollador / DEV</th>
              <th class="text-center">Asignados</th>
              <th class="text-center">En Cola</th>
              <th class="text-center">Terminados</th>
              <th class="text-center">Efectividad</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($byAgent as $ba): 
              $pctA = $ba["total"] > 0 ? round(($ba["resueltos"] / $ba["total"]) * 100) : 0;
            ?>
            <tr>
              <td><strong><?php echo htmlspecialchars($ba["label"]); ?></strong></td>
              <td class="text-center"><span class="badge badge-primary"><?php echo $ba["total"]; ?></span></td>
              <td class="text-center"><span class="badge badge-info text-white"><?php echo $ba["abiertos"]; ?></span></td>
              <td class="text-center"><span class="badge badge-success"><?php echo $ba["resueltos"]; ?></span></td>
              <td style="width:140px;">
                <div class="progress progress-xs mt-2">
                  <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $pctA; ?>%"></div>
                </div>
                <small class="text-muted"><?php echo $pctA; ?>%</small>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Tabla Detallada de Proyectos con DataTables -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 flex-wrap">
    <div class="d-flex align-items-center flex-wrap my-1">
      <strong class="text-dark mr-3" style="font-size: 1.02rem;">
        Detalle de Proyectos (<span id="countTableVisible"><?php echo count($tickets); ?></span> registros)
      </strong>
      <!-- Interruptor exclusivo para Detalle de Proyectos -->
      <div class="custom-control custom-switch">
        <input type="checkbox" class="custom-control-input" id="switchHideCompletedTable">
        <label class="custom-control-label font-weight-bold text-secondary" for="switchHideCompletedTable" style="cursor: pointer; user-select: none;">
          Ocultar Terminados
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
            <th>Proyecto</th>
            <th>Área</th>
            <th>Categoría</th>
            <th>Solicitante</th>
            <th>Planta</th>
            <th>DEV Asignado</th>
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
                data-assigned-member="<?php echo intval($t->assigned_member_id ?? 0); ?>"
                data-fte-hours="<?php echo floatval($t->fte_hours); ?>"
                data-fte-people="<?php echo intval($t->fte_people); ?>"
                data-lic-cur="<?php echo floatval($t->lic_current_cost); ?>"
                data-lic-new="<?php echo floatval($t->lic_new_cost); ?>"
                data-err-inc="<?php echo intval($t->err_incidents_month); ?>"
                data-err-rep="<?php echo floatval($t->err_reprocess_cost); ?>"
                data-roi-notes="<?php echo htmlspecialchars($t->roi_notes ?? ''); ?>">
                Gestionar
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="alert alert-warning mb-0">No se encontraron proyectos con los criterios seleccionados.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Modal para Crear Nuevo Ticket -->
<div class="modal fade" id="modalNewTicket" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form method="post" action="./?action=saveticket&opt=add">
        <div class="modal-header bg-primary text-white py-2">
          <h5 class="modal-title">Registrar nuevo ticket</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label class="filter-label">Folio / Código</label>
              <input type="text" name="code" class="form-control form-control-sm" value="TK-2026-<?php echo str_pad(intval($kpis['total'])+1, 3, '0', STR_PAD_LEFT); ?>" required>
            </div>
            <div class="form-group col-md-4">
              <label class="filter-label">Nombre del Solicitante</label>
              <input type="text" name="notificador" class="form-control form-control-sm" placeholder="Ej. Dr. Juan Pérez / Finanzas" required>
            </div>
            <div class="form-group col-md-4">
              <label class="filter-label">Cliente / Unidad</label>
              <select name="person_id" class="form-control form-control-sm">
                <?php foreach($persons as $pe): ?>
                  <option value="<?php echo $pe->id; ?>"><?php echo htmlspecialchars(trim($pe->name." ".$pe->lastname)); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="filter-label">Título / Asunto del Proyecto</label>
            <input type="text" name="title" class="form-control form-control-sm" placeholder="Describa brevemente el requerimiento o incidencia" required>
          </div>
          <div class="form-group">
            <label class="filter-label">Descripción Detallada</label>
            <textarea name="description" rows="3" class="form-control form-control-sm" required></textarea>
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
                  <option value="<?php echo $c->id; ?>"><?php echo htmlspecialchars($c->name); ?></option>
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
              <label class="filter-label">DEV Asignado</label>
              <select name="<?php echo UserData::isTeamAccount() ? 'assigned_member_id' : 'asigned_id'; ?>" class="form-control form-control-sm">
                <?php if (UserData::isTeamAccount()): ?>
                  <option value="0">Sin asignar</option>
                <?php endif; ?>
                <?php foreach($assignment_users as $u): ?>
                  <option value="<?php echo $u->id; ?>"><?php echo htmlspecialchars($u->name." ".$u->lastname); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="card bg-light border-success p-3 my-3">
            <h6 class="font-weight-bold text-success mb-2">Ahorro y Eficiencia (Priorización de Backlog)</h6>
            <div class="form-row">
              <div class="form-group col-md-4">
                <label class="filter-label">Horas Ahorradas / Semana (H)</label>
                <input type="number" step="0.5" min="0" name="fte_hours" id="new_fte_hours" class="form-control form-control-sm new-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Personas Involucradas (P)</label>
                <input type="number" step="1" min="0" name="fte_people" id="new_fte_people" class="form-control form-control-sm new-roi" value="1">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Total Horas Hombre / Año</label>
                <input type="text" id="new_sub_fte" class="form-control form-control-sm font-weight-bold text-primary bg-white" readonly value="0 hrs/año">
              </div>
            </div>

            <div class="form-row">
              <div class="form-group col-md-4">
                <label class="filter-label">Costo Software Actual ($)</label>
                <input type="number" step="100" min="0" name="lic_current_cost" id="new_lic_cur" class="form-control form-control-sm new-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Costo Infra Nueva ($)</label>
                <input type="number" step="100" min="0" name="lic_new_cost" id="new_lic_new" class="form-control form-control-sm new-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Subtotal Ahorro Licencias</label>
                <input type="text" id="new_sub_lic" class="form-control form-control-sm font-weight-bold text-dark bg-white" readonly value="$0.00">
              </div>
            </div>

            <div class="form-row">
              <div class="form-group col-md-4">
                <label class="filter-label">Incidencias/Mes</label>
                <input type="number" step="1" min="0" name="err_incidents_month" id="new_err_inc" class="form-control form-control-sm new-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Costo Reproceso ($)</label>
                <input type="number" step="50" min="0" name="err_reprocess_cost" id="new_err_rep" class="form-control form-control-sm new-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Subtotal Mitigación Errores</label>
                <input type="text" id="new_sub_err" class="form-control form-control-sm font-weight-bold text-danger bg-white" readonly value="$0.00">
              </div>
            </div>

            <div class="form-group mb-2">
              <label class="filter-label">Notas / Justificación de Impacto</label>
              <textarea name="roi_notes" rows="2" class="form-control form-control-sm" placeholder="Detalles de cálculo, herramientas sustituidas o proceso optimizado..."></textarea>
            </div>

            <div class="d-flex justify-content-between align-items-center bg-white p-2 rounded border border-success mt-1">
              <strong class="text-success text-uppercase">Ahorro Financiero Anual Total (Directo):</strong>
              <span class="h5 mb-0 font-weight-bold text-success" id="new_grand_total">$0.00 MXN</span>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm">Guardar Proyecto</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Rápido para Actualizar Estado/Asignación de un Proyecto -->
<div class="modal fade" id="modalEditTicket" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" action="./?action=saveticket&opt=quickupdate">
        <input type="hidden" name="id" id="edit_ticket_id">
        <div class="modal-header bg-dark text-white py-2">
          <h5 class="modal-title">Gestionar Proyecto</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <p class="font-weight-bold mb-3" id="edit_ticket_title"></p>
          <div class="form-group">
            <label class="filter-label">Estado del Proyecto</label>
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
          <div class="form-group">
            <label class="filter-label">DEV Asignado</label>
            <select name="<?php echo UserData::isTeamAccount() ? 'assigned_member_id' : 'asigned_id'; ?>" id="edit_ticket_asigned" class="form-control form-control-sm">
              <?php if (UserData::isTeamAccount()): ?>
                <option value="0">Sin asignar</option>
              <?php endif; ?>
              <?php foreach($assignment_users as $u): ?>
                <option value="<?php echo $u->id; ?>"><?php echo htmlspecialchars($u->name." ".$u->lastname); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="card bg-light border-success p-3 my-3">
            <h6 class="font-weight-bold text-success mb-2">Ahorro y Eficiencia (Priorización de Backlog)</h6>
            <div class="form-row">
              <div class="form-group col-md-4">
                <label class="filter-label">Horas Ahorradas / Semana (H)</label>
                <input type="number" step="0.5" min="0" name="fte_hours" id="edit_fte_hours" class="form-control form-control-sm edit-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Personas Involucradas (P)</label>
                <input type="number" step="1" min="0" name="fte_people" id="edit_fte_people" class="form-control form-control-sm edit-roi" value="1">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Total Horas Hombre / Año</label>
                <input type="text" id="edit_sub_fte" class="form-control form-control-sm font-weight-bold text-primary bg-white" readonly value="0 hrs/año">
              </div>
            </div>

            <div class="form-row">
              <div class="form-group col-md-4">
                <label class="filter-label">Costo Software Actual ($)</label>
                <input type="number" step="100" min="0" name="lic_current_cost" id="edit_lic_cur" class="form-control form-control-sm edit-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Costo Infra Nueva ($)</label>
                <input type="number" step="100" min="0" name="lic_new_cost" id="edit_lic_new" class="form-control form-control-sm edit-roi" value="0">
              </div>
              <div class="form-group col-md-4">
                <label class="filter-label">Subtotal Ahorro Licencias</label>
                <input type="text" id="edit_sub_lic" class="form-control form-control-sm font-weight-bold text-dark bg-white" readonly value="$0.00">
              </div>
            </div>

            <div class="form-group mb-2">
              <label class="filter-label">Notas / Justificación de Impacto</label>
              <textarea name="roi_notes" id="edit_roi_notes" rows="2" class="form-control form-control-sm" placeholder="Detalles de cálculo, herramientas sustituidas o proceso optimizado..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-success btn-sm">Actualizar Proyecto</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {
  function formatMoney(val) {
    return '$' + val.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MXN';
  }

  function calcNewRoi() {
    var h = parseFloat($('#new_fte_hours').val()) || 0;
    var p = parseInt($('#new_fte_people').val()) || 1;
    var subFteHours = h * p * 52;
    $('#new_sub_fte').val(subFteHours.toLocaleString('es-MX') + ' hrs/año');

    var curLic = parseFloat($('#new_lic_cur').val()) || 0;
    var newLic = parseFloat($('#new_lic_new').val()) || 0;
    var subLic = Math.max(0, curLic - newLic);
    $('#new_sub_lic').val(formatMoney(subLic));

    var inc = parseInt($('#new_err_inc').val()) || 0;
    var rep = parseFloat($('#new_err_rep').val()) || 0;
    var subErr = inc * rep * 12;
    $('#new_sub_err').val(formatMoney(subErr));

    var grandTotal = subLic + subErr;
    $('#new_grand_total').text(formatMoney(grandTotal));
  }

  function calcEditRoi() {
    var h = parseFloat($('#edit_fte_hours').val()) || 0;
    var p = parseInt($('#edit_fte_people').val()) || 1;
    var subFteHours = h * p * 52;
    $('#edit_sub_fte').val(subFteHours.toLocaleString('es-MX') + ' hrs/año');

    var curLic = parseFloat($('#edit_lic_cur').val()) || 0;
    var newLic = parseFloat($('#edit_lic_new').val()) || 0;
    var subLic = Math.max(0, curLic - newLic);
    $('#edit_sub_lic').val(formatMoney(subLic));
  }

  $('.new-roi').on('input change', calcNewRoi);
  $('.edit-roi').on('input change', calcEditRoi);

  // Modal de gestión rápida
  $('.btn-edit-ticket').on('click', function() {
    var btn = $(this);
    $('#edit_ticket_id').val(btn.data('id'));
    $('#edit_ticket_title').text(btn.data('title'));
    $('#edit_ticket_status').val(btn.data('status'));
    $('#edit_ticket_priority').val(btn.data('priority'));
    <?php if (UserData::isTeamAccount()): ?>
    $('#edit_ticket_asigned').val(btn.data('assigned-member'));
    <?php else: ?>
    $('#edit_ticket_asigned').val(btn.data('asigned'));
    <?php endif; ?>

    $('#edit_fte_hours').val(btn.data('fte-hours') || 0);
    $('#edit_fte_people').val(btn.data('fte-people') || 1);
    $('#edit_lic_cur').val(btn.data('lic-cur') || 0);
    $('#edit_lic_new').val(btn.data('lic-new') || 0);
    $('#edit_roi_notes').val(btn.data('roi-notes') || '');

    calcEditRoi();
    $('#modalEditTicket').modal('show');
  });

  // Inicializar Gráficas con Chart.js
  var statusLabels = <?php echo json_encode(array_column($byStatus, 'label')); ?>;
  var statusValues = <?php echo json_encode(array_map('intval', array_column($byStatus, 'total'))); ?>;

  var projectLabels = <?php echo json_encode(array_column($byProject, 'label')); ?>;
  var projectValues = <?php echo json_encode(array_map('intval', array_column($byProject, 'total'))); ?>;

  var agentLabels = <?php echo json_encode(array_column($byAgent, 'label')); ?>;
  var agentResolved = <?php echo json_encode(array_map('intval', array_column($byAgent, 'resueltos'))); ?>;
  var agentOpen = <?php echo json_encode(array_map('intval', array_column($byAgent, 'abiertos'))); ?>;

  if (document.getElementById('chartStatus') && typeof Chart !== 'undefined') {
    new Chart(document.getElementById('chartStatus'), {
      type: 'doughnut',
      data: {
        labels: statusLabels,
        datasets: [{
          data: statusValues,
          backgroundColor: ['#f9b115', '#3399ff', '#2eb85c', '#e55353', '#636f83']
        }]
      },
      options: { maintainAspectRatio: false, legend: { position: 'bottom' } }
    });

    new Chart(document.getElementById('chartProject'), {
      type: 'bar',
      data: {
        labels: projectLabels,
        datasets: [{
          label: 'Total Proyectos',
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
          { label: 'Resueltos', backgroundColor: '#2eb85c', data: agentResolved },
          { label: 'Abiertos', backgroundColor: '#f9b115', data: agentOpen }
        ]
      },
      options: {
        maintainAspectRatio: false,
        legend: { position: 'bottom' },
        scales: { yAxes: [{ ticks: { beginAtZero: true, stepSize: 1 } }] }
      }
    });
  }

  // Inicialización de DataTables y filtro exclusivo de Detalle de Proyectos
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
        "zeroRecords": "No se encontraron proyectos",
        "paginate": {
          "first": "Primero",
          "last": "Último",
          "next": "Siguiente",
          "previous": "Anterior"
        }
      }
    });

    // Filtro instantáneo en cliente exclusivo para Detalle de Proyectos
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
