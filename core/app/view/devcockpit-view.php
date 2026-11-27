<?php
// devcockpit-view.php
// Mesa de Soporte
// Gestión centralizada de iniciativas, balanceo de carga, control de fases y chat directo

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}

$logged_user = UserData::getById($_SESSION["user_id"]);
if (!$logged_user) {
    Core::redir("./");
}

// Catálogos
$is_team_account = UserData::isTeamAccount();
if ($is_team_account) {
    $team_members = TeamMemberData::getForTeam(UserData::getCurrentTeamId());
} else {
    $team_members = UserData::getBySQL("SELECT * FROM user WHERE id IN (1,2,3,4,5) ORDER BY id ASC");
    if (empty($team_members)) {
        $team_members = UserData::getAll();
    }
}
$team_member_map = [];
foreach ($team_members as $team_member) {
    $team_member_map[intval($team_member->id)] = $team_member;
}

// Filtros GET: Si no se especifica dev_id, filtrar por el usuario logueado solo si pertenece a la célula DEV; si no, mostrar todos (0)
$team_ids = array_map(function($m) { return intval($m->id); }, $team_members);
if (isset($_GET["dev_id"])) {
    $req_dev = ($_GET["dev_id"] === "all" || $_GET["dev_id"] === "0") ? 0 : intval($_GET["dev_id"]);
    $filter_dev = ($req_dev > 0 && in_array($req_dev, $team_ids)) ? $req_dev : 0;
} else {
    $filter_dev = !$is_team_account && in_array(intval($logged_user->id), $team_ids) ? intval($logged_user->id) : 0;
}
$filter_status = isset($_GET["status_id"]) ? intval($_GET["status_id"]) : 0;
$selected_ticket_id = isset($_GET["ticket_id"]) ? intval($_GET["ticket_id"]) : 0;

// Asegurar estatus requeridos en BD
$s5 = StatusData::getById(5);
if (!$s5) {
    Executor::doit("INSERT INTO legstatus (id, name) VALUES (5, 'Entregada / En Revisión')");
}
$s1 = StatusData::getById(1);
if ($s1 && $s1->name !== 'Recibida') {
    Executor::doit("UPDATE legstatus SET name = 'Recibida' WHERE id = 1");
}
$s3 = StatusData::getById(3);
if ($s3 && $s3->name !== 'Finalizada') {
    Executor::doit("UPDATE legstatus SET name = 'Finalizada' WHERE id = 3");
}

// Consultar todos los tickets
$all_tickets = TicketData::getAll();

// Calcular métricas por integrante de la célula
$dev_metrics = [];
foreach ($team_members as $m) {
    $dev_metrics[$m->id] = [
        "member"   => $m,
        "total"    => 0,
        "active"   => 0,
        "finished" => 0
    ];
}

foreach ($all_tickets as $tk) {
    $aid = $is_team_account ? intval($tk->assigned_member_id ?? 0) : intval($tk->asigned_id);
    if (isset($dev_metrics[$aid])) {
        $dev_metrics[$aid]["total"]++;
        if ($tk->status_id == 2 || $tk->status_id == 1 || $tk->status_id == 5) {
            $dev_metrics[$aid]["active"]++;
        } else if ($tk->status_id == 3) {
            $dev_metrics[$aid]["finished"]++;
        }
    }
}

// Filtrar lista según desarrollador o estado seleccionado
$filtered_tickets = [];
foreach ($all_tickets as $tk) {
    $assignedDevId = $is_team_account ? intval($tk->assigned_member_id ?? 0) : intval($tk->asigned_id);
    if ($filter_dev > 0 && $assignedDevId !== $filter_dev) {
        continue;
    }
    if ($filter_status > 0 && intval($tk->status_id) !== $filter_status) {
        continue;
    }
    $filtered_tickets[] = $tk;
}

// Ticket activo inicial (preferir uno no finalizado por defecto)
if ($selected_ticket_id == 0 && count($filtered_tickets) > 0) {
    foreach ($filtered_tickets as $tk) {
        if (intval($tk->status_id) !== 3) {
            $selected_ticket_id = $tk->id;
            break;
        }
    }
    if ($selected_ticket_id == 0) {
        $selected_ticket_id = $filtered_tickets[0]->id;
    }
}

$statuses   = StatusData::getAll();
$priorities = PriorityData::getAll();
$projects   = ProjectData::getAll();
$categories = CategoryData::getAll();

// Paleta de avatares por desarrollador
$dev_avatar_colors = [
    1 => '#4f46e5',
    2 => '#0284c7',
    3 => '#059669',
    4 => '#d97706',
    5 => '#7c3aed'
];
?>

<style>
/* ========================================================= */
/* ESTILOS DE ALTO CONTRASTE Y VIBRACIÓN PARA DEVCOCKPIT      */
/* ========================================================= */
.devcockpit-topbar {
  background: #ffffff;
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 10px !important;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05) !important;
}

.dev-filter-chip {
  font-size: 0.82rem !important;
  font-weight: 600 !important;
  text-decoration: none !important;
  border-radius: 24px !important;
  padding: 6px 14px !important;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
  display: inline-flex !important;
  align-items: center !important;
  line-height: 1.2 !important;
}

.dev-filter-chip.active-chip {
  background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
  color: #ffffff !important;
  border: 1.5px solid #312e81 !important;
  box-shadow: 0 4px 12px rgba(79, 70, 229, 0.35) !important;
}

.dev-filter-chip.inactive-chip {
  background-color: #ffffff !important;
  color: #1e293b !important;
  border: 1.5px solid #cbd5e1 !important;
}

.dev-filter-chip.inactive-chip:hover {
  background-color: #f8fafc !important;
  border-color: #6366f1 !important;
  color: #4f46e5 !important;
  transform: translateY(-1px);
}

/* Master List Card */
.dev-master-card {
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 10px !important;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05) !important;
  background-color: #ffffff !important;
}

.dev-ticket-card {
  border: 1.5px solid #e2e8f0 !important;
  border-radius: 8px !important;
  background-color: #ffffff !important;
  transition: all 0.18s ease-in-out !important;
  text-decoration: none !important;
  display: block;
  margin-bottom: 8px !important;
}

.dev-ticket-card.dev-item-hidden {
  display: none !important;
}

.dev-ticket-card:hover {
  border-color: #94a3b8 !important;
  background-color: #f8fafc !important;
  transform: translateY(-1px);
  box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08) !important;
}

.dev-ticket-card.active-dev-item {
  border: 1.5px solid #818cf8 !important;
  border-left: 6px solid #4f46e5 !important;
  background-color: #eef2ff !important;
  box-shadow: 0 4px 14px rgba(79, 70, 229, 0.16) !important;
}

.dev-ticket-card.active-dev-item .ticket-card-title {
  color: #1e1b4b !important;
  font-weight: 800 !important;
}

/* Badges de Estado con Máximo Contraste */
.dev-badge-status-1 {
  background-color: #fef3c7 !important;
  color: #92400e !important;
  border: 1px solid #f59e0b !important;
  font-weight: 700 !important;
}

.dev-badge-status-2 {
  background-color: #eff6ff !important;
  color: #1d4ed8 !important;
  border: 1px solid #3b82f6 !important;
  font-weight: 700 !important;
}

.dev-badge-status-3 {
  background-color: #ecfdf5 !important;
  color: #047857 !important;
  border: 1px solid #10b981 !important;
  font-weight: 700 !important;
}

.dev-badge-status-5 {
  background-color: #f5f3ff !important;
  color: #6d28d9 !important;
  border: 1px solid #c4b5fd !important;
  font-weight: 700 !important;
}

.dev-badge-status-4 {
  background-color: #f1f5f9 !important;
  color: #475569 !important;
  border: 1px solid #94a3b8 !important;
  font-weight: 700 !important;
}

/* Detail Card */
.dev-detail-card {
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 10px !important;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06) !important;
  background-color: #ffffff !important;
}

/* Semantic Phase Buttons */
.phase-btn {
  font-size: 0.8rem !important;
  font-weight: 700 !important;
  padding: 7px 16px !important;
  border-radius: 6px !important;
  text-decoration: none !important;
  transition: all 0.15s ease !important;
}

.phase-btn-1-active {
  background-color: #fffbeb !important;
  color: #92400e !important;
  border: 1.5px solid #f59e0b !important;
  box-shadow: 0 2px 6px rgba(245, 158, 11, 0.25) !important;
}

.phase-btn-2-active {
  background-color: #eff6ff !important;
  color: #1d4ed8 !important;
  border: 1.5px solid #3b82f6 !important;
  box-shadow: 0 2px 6px rgba(59, 130, 246, 0.25) !important;
}

.phase-btn-3-active {
  background-color: #ecfdf5 !important;
  color: #047857 !important;
  border: 1.5px solid #10b981 !important;
  box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25) !important;
}

.phase-btn-5-active {
  background-color: #f5f3ff !important;
  color: #6d28d9 !important;
  border: 1.5px solid #8b5cf6 !important;
  box-shadow: 0 2px 6px rgba(139, 92, 246, 0.25) !important;
}

.phase-btn-disabled {
  background-color: #f8fafc !important;
  color: #94a3b8 !important;
  border: 1.5px dashed #cbd5e1 !important;
  cursor: not-allowed !important;
  user-select: none !important;
}

.phase-btn-inactive {
  background-color: #ffffff !important;
  color: #475569 !important;
  border: 1.5px solid #cbd5e1 !important;
}

.phase-btn-inactive:hover {
  background-color: #f8fafc !important;
  color: #0f172a !important;
  border-color: #94a3b8 !important;
}

/* Tabs */
.nav-tabs .nav-link.active {
  color: #4f46e5 !important;
  border-color: transparent transparent #4f46e5 transparent !important;
  border-bottom: 3px solid #4f46e5 !important;
  font-weight: 800 !important;
  background-color: transparent !important;
}

.nav-tabs .nav-link {
  color: #475569;
  font-weight: 700;
  border: none;
  border-bottom: 3px solid transparent;
  padding: 10px 18px;
  font-size: 0.88rem;
}

.nav-tabs .nav-link:hover {
  color: #0f172a;
  border-bottom: 3px solid #cbd5e1;
}

/* Scrollbar */
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: #f1f5f9;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
</style>

<!-- ======================================================= -->
<!-- BARRA SUPERIOR UNIFICADA: MARCA, ESPECIALISTAS Y ACCIÓN -->
<!-- ======================================================= -->
<div class="card devcockpit-topbar mb-3">
  <div class="card-body py-2 px-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
      
      <!-- Título de la vista -->
      <div class="d-flex align-items-center">
        <h4 class="font-weight-bold mb-0 mr-3" style="color: #0f172a; letter-spacing: -0.02em; font-size: 1.18rem;">
          Soporte <span class="font-weight-normal" style="color: #94a3b8;">|</span> Control de solicitudes
        </h4>
      </div>

      <!-- Selector de Especialistas (Chips de Alto Contraste con Avatares) -->
      <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
        <a href="./?view=devcockpit&dev_id=all" 
           class="dev-filter-chip <?php echo ($filter_dev == 0) ? 'active-chip' : 'inactive-chip'; ?>" 
           title="Mostrar todas las iniciativas asignadas y pendientes">
          <span>Total solicitudes</span>
          <span class="badge badge-pill ml-2 <?php echo ($filter_dev == 0) ? 'badge-light text-primary font-weight-bold' : 'badge-secondary text-white font-weight-bold'; ?>" style="font-size: 0.72rem;">
            <?php echo count($all_tickets); ?>
          </span>
        </a>

        <?php foreach ($team_members as $m): 
          $isActiveDev = ($filter_dev == $m->id);
          $actCount = isset($dev_metrics[$m->id]) ? $dev_metrics[$m->id]["active"] : 0;
          $shortName = explode(' ', trim($m->name))[0];
        ?>
          <a href="./?view=devcockpit&dev_id=<?php echo $m->id; ?>" 
             class="dev-filter-chip <?php echo $isActiveDev ? 'active-chip' : 'inactive-chip'; ?>" 
             title="<?php echo htmlspecialchars($m->name . ' - ' . $m->getRoleTitle()); ?>">
            <?php if (!empty($m->image) && file_exists($m->image)): ?>
              <img src="<?php echo htmlspecialchars($m->image); ?>" alt="<?php echo htmlspecialchars($m->name); ?>" style="width: 20px; height: 20px; border-radius: 50%; object-fit: cover; margin-right: 6px; border: 1px solid rgba(0,0,0,0.12);">
            <?php endif; ?>
            <span><?php echo htmlspecialchars($shortName); ?></span>
            
            <?php if ($actCount > 0): ?>
              <span class="badge badge-pill ml-2 <?php echo $isActiveDev ? 'badge-light text-primary font-weight-bold' : 'badge-primary text-white font-weight-bold'; ?>" 
                    style="<?php echo !$isActiveDev ? 'background-color: #4f46e5;' : ''; ?> font-size: 0.72rem;">
                <?php echo $actCount; ?>
              </span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Acciones Rápidas -->
      <div class="d-flex align-items-center">
        <button type="button" class="btn btn-outline-secondary btn-sm mr-2 py-1 px-3 font-weight-bold" onclick="window.location.reload();" title="Actualizar tablero" style="border: 1.5px solid #cbd5e1; color: #334155;">
          Actualizar
        </button>
        <button type="button" class="btn btn-primary btn-sm font-weight-bold py-1 px-3" data-toggle="modal" data-target="#modalNewDevTicket" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.35);">
          + Nuevo ticket
        </button>
      </div>

    </div>
  </div>
</div>

<!-- ======================================================= -->
<!-- WORKSPACE DE PANTALLA ÚNICA                             -->
<!-- ======================================================= -->
<div class="row">
  
  <!-- ========================================== -->
  <!-- COLUMNA 1: MASTER LIST DE INICIATIVAS      -->
  <!-- ========================================== -->
  <div class="col-xl-4 col-lg-5 mb-3">
    <div class="card dev-master-card h-100">
      
      <!-- Encabezado de la Lista -->
      <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="background: #f8fafc; border-bottom: 1.5px solid #cbd5e1; gap: 8px;">
        <div class="d-flex align-items-center">
          <span class="font-weight-bold text-uppercase" style="color: #0f172a; font-size: 0.85rem; letter-spacing: 0.04em;">Proyectos</span>
          <?php
            $initial_visible_count = 0;
            foreach ($filtered_tickets as $tk) {
              if (intval($tk->status_id) !== 3) {
                $initial_visible_count++;
              }
            }
          ?>
          <span class="badge ml-2" id="cockpitProjectsCount" style="background-color: #0f172a; color: #ffffff; font-weight: 700; font-size: 0.75rem; border-radius: 6px; padding: 3px 7px;">
            <?php echo $initial_visible_count; ?>
          </span>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
          <!-- Interruptor Mostrar Finalizados (por default no mostrar) -->
          <div class="custom-control custom-switch d-flex align-items-center" style="cursor: pointer;">
            <input type="checkbox" class="custom-control-input" id="switchShowCompletedProjects" style="cursor: pointer;">
            <label class="custom-control-label font-weight-bold" for="switchShowCompletedProjects" style="cursor: pointer; user-select: none; font-size: 0.76rem; color: #475569;">
              Mostrar Finalizados
            </label>
          </div>

          <select id="cockpitStatusFilter" class="form-control form-control-sm font-weight-bold" style="font-size: 0.78rem; width: 135px; border: 1.5px solid #cbd5e1; color: #1e293b;" onchange="window.location.href='./?view=devcockpit<?php echo ($filter_dev > 0) ? '&dev_id='.$filter_dev : ''; ?>&status_id=' + this.value;">
            <option value="0" <?php echo ($filter_status == 0) ? 'selected' : ''; ?>>Todos los Estados</option>
            <option value="1" <?php echo ($filter_status == 1) ? 'selected' : ''; ?>>Recibidas</option>
            <option value="2" <?php echo ($filter_status == 2) ? 'selected' : ''; ?>>En Desarrollo</option>
            <option value="5" <?php echo ($filter_status == 5) ? 'selected' : ''; ?>>En Revisión</option>
            <option value="3" <?php echo ($filter_status == 3) ? 'selected' : ''; ?>>Finalizadas</option>
          </select>
        </div>
      </div>

      <!-- Buscador rápido en vivo -->
      <div class="p-2 border-bottom" style="background: #ffffff; border-bottom: 1.5px solid #e2e8f0 !important;">
        <input type="text" id="devTicketSearchInput" class="form-control form-control-sm" placeholder="Buscar por título, solicitante o área..." style="border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.82rem; color: #0f172a;">
      </div>

      <!-- Lista de Tickets -->
      <div class="card-body p-2 custom-scrollbar" style="max-height: 720px; overflow-y: auto;">
        <?php if (count($filtered_tickets) == 0): ?>
          <div class="alert alert-light border text-center my-3 py-4" style="border: 1.5px dashed #cbd5e1 !important;">
            <span class="text-muted font-weight-bold small">No hay proyectos registrados con los filtros seleccionados.</span>
          </div>
        <?php else: ?>
          <div class="list-group list-group-flush dev-tickets-list">
            <?php foreach ($filtered_tickets as $idx => $t): 
              $isCurrent = ($t->id == $selected_ticket_id);
              $isFinalizada = (intval($t->status_id) === 3);
              $devObj = $is_team_account
                  ? ($team_member_map[intval($t->assigned_member_id ?? 0)] ?? $logged_user)
                  : UserData::getById($t->asigned_id);
              $devShort = $devObj ? explode(' ', trim($devObj->name))[0] : "Sin Asignar";
              $projObj = $t->getProject();
              $statusObj = $t->getStatus();
              $msgs = MessageData::getAllByTicketId($t->id);

              $statusClass = 'dev-badge-status-1';
              if ($t->status_id == 2) {
                  $statusClass = 'dev-badge-status-2';
              } else if ($t->status_id == 5) {
                  $statusClass = 'dev-badge-status-5';
              } else if ($t->status_id == 3) {
                  $statusClass = 'dev-badge-status-3';
              } else if ($t->status_id == 4) {
                  $statusClass = 'dev-badge-status-4';
              }
            ?>
              <a href="javascript:void(0);" 
                 class="list-group-item list-group-item-action p-2 dev-ticket-card dev-ticket-item <?php echo $isCurrent ? 'active-dev-item' : ''; ?> <?php echo $isFinalizada ? 'dev-item-hidden' : ''; ?>" 
                 data-id="<?php echo $t->id; ?>"
                 data-status="<?php echo $t->status_id; ?>"
                 data-target="#detailPane_<?php echo $t->id; ?>"
                 style="<?php echo $isFinalizada ? 'display: none !important;' : ''; ?>">
                
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="badge <?php echo $statusClass; ?>" style="font-size: 0.68rem; padding: 3px 8px; border-radius: 4px;">
                    <?php echo $statusObj ? htmlspecialchars($statusObj->name) : 'Pendiente'; ?>
                  </span>
                  <span class="text-muted font-weight-500" style="font-size: 0.72rem;">
                    <?php echo date("d/m/Y", strtotime($t->created_at)); ?>
                  </span>
                </div>

                <div class="ticket-card-title mb-1 text-truncate" title="<?php echo htmlspecialchars($t->title); ?>" style="color: #0f172a; font-size: 0.88rem; font-weight: 700; line-height: 1.35;">
                  <?php echo htmlspecialchars($t->title); ?>
                </div>

                <div class="d-flex justify-content-between align-items-center" style="font-size: 0.76rem; color: #475569;">
                  <span class="text-truncate mr-2 font-weight-500">
                    <?php echo htmlspecialchars($t->notificador); ?> &bull; <strong style="color: #334155;"><?php echo htmlspecialchars($projObj ? $projObj->name : 'Área General'); ?></strong>
                  </span>
                  <div class="d-flex align-items-center flex-shrink-0">
                    <?php if ($filter_dev == 0): ?>
                      <span class="badge mr-1" style="background-color: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1; font-weight: 600; font-size: 0.68rem;">
                        <?php echo htmlspecialchars($devShort); ?>
                      </span>
                    <?php endif; ?>
                    <?php if (count($msgs) > 0): ?>
                      <span class="badge text-white px-2 py-1" title="<?php echo count($msgs); ?> mensajes" style="background-color: #4f46e5; font-size: 0.65rem; font-weight: 700; border-radius: 10px;">
                        <?php echo count($msgs); ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </div>

              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ============================================================== -->
  <!-- COLUMNA 2 & 3: CONTROL DE AVANCE Y CHAT DE CONVERSACIÓN        -->
  <!-- ============================================================== -->
  <div class="col-xl-8 col-lg-7 mb-3">
    <?php if (count($filtered_tickets) == 0): ?>
      <div class="card dev-detail-card p-5 text-center h-100 d-flex align-items-center justify-content-center">
        <div class="py-5">
          <h5 class="font-weight-bold mb-2" style="color: #0f172a;">No hay proyectos para el integrante seleccionado</h5>
          <p class="text-muted small mb-3">Este especialista no cuenta con iniciativas activas bajo los filtros seleccionados.</p>
          <button type="button" class="btn btn-primary btn-sm font-weight-bold" data-toggle="modal" data-target="#modalNewDevTicket" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none;">
            + Nuevo ticket
          </button>
        </div>
      </div>
    <?php else: ?>
      <!-- Placeholder cuando los proyectos visibles quedan ocultos por filtro -->
      <div id="emptyDetailPlaceholder" class="card dev-detail-card p-5 text-center h-100" style="display: none;">
        <div class="py-5 my-auto">
          <h5 class="font-weight-bold mb-2" style="color: #0f172a;">No hay proyectos activos visibles</h5>
          <p class="text-muted small mb-3">Activa el interruptor <strong>"Mostrar Finalizados"</strong> para consultar proyectos concluidos.</p>
        </div>
      </div>

    <?php foreach ($filtered_tickets as $t): 
      $isCurrent = ($t->id == $selected_ticket_id);
      if ($isCurrent) {
        MessageData::markAsReadByAuthorType($t->id, "solicitante");
      }
      $devObj = $is_team_account
          ? ($team_member_map[intval($t->assigned_member_id ?? 0)] ?? $logged_user)
          : UserData::getById($t->asigned_id);
      $catObj = $t->getCategory();
      $projObj = $t->getProject();
      $statusObj = $t->getStatus();
      $prioObj = $t->getPriority();
      $msgs = MessageData::getAllByTicketId($t->id);

      $pct = 25;
      if ($t->status_id == 2) $pct = 60;
      if ($t->status_id == 5) $pct = 85;
      if ($t->status_id == 3) $pct = 100;
      if ($t->status_id == 4) $pct = 0;
    ?>
      <div id="detailPane_<?php echo $t->id; ?>" class="dev-detail-pane card dev-detail-card" style="<?php echo $isCurrent ? 'display: block;' : 'display: none;'; ?>">
        <div class="card-body p-4">
          
          <!-- Encabezado de la Iniciativa -->
          <div class="border-bottom pb-3 mb-3">
            
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
              <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <span class="badge font-weight-bold" style="background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; font-size: 0.76rem; padding: 4px 10px; border-radius: 5px;">
                  <?php echo htmlspecialchars($catObj ? explode(':', $catObj->name)[0] : 'General'); ?>
                </span>
                <span class="badge font-weight-bold" style="<?php 
                  if ($t->priority_id == 1) {
                    echo 'background-color: #fee2e2; color: #991b1b; border: 1px solid #f87171;';
                  } else if ($t->priority_id == 2) {
                    echo 'background-color: #fef3c7; color: #92400e; border: 1px solid #f59e0b;';
                  } else {
                    echo 'background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;';
                  }
                ?> font-size: 0.76rem; padding: 4px 10px; border-radius: 5px;">
                  Prioridad <?php echo $prioObj ? htmlspecialchars($prioObj->name) : 'Media'; ?>
                </span>
              </div>

              <div class="text-muted font-weight-bold" style="font-size: 0.78rem; color: #64748b;">
                Alta: <?php echo date("d/m/Y H:i", strtotime($t->created_at)); ?> hrs
              </div>
            </div>

            <!-- Título Principal -->
            <h3 class="font-weight-bold mb-3" style="color: #0f172a; line-height: 1.35; font-size: 1.35rem; letter-spacing: -0.01em;">
              <?php echo htmlspecialchars($t->title); ?>
            </h3>

            <!-- 3 Metadata Cards (Alto Contraste y Claridad) -->
            <div class="row" style="margin-left: -5px; margin-right: -5px;">
              
              <!-- Card 1: Solicitante -->
              <div class="col-md-4 mb-2" style="padding-left: 5px; padding-right: 5px;">
                <div class="p-2 rounded h-100" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-left: 4px solid #0284c7;">
                  <span class="d-block font-weight-bold text-uppercase" style="font-size: 0.68rem; color: #0284c7; letter-spacing: 0.04em;">Solicitante</span>
                  <div class="font-weight-bold text-truncate" style="color: #0f172a; font-size: 0.82rem;" title="<?php echo htmlspecialchars($t->notificador); ?>">
                    <?php echo htmlspecialchars($t->notificador); ?>
                  </div>
                  <div class="text-truncate" style="color: #64748b; font-size: 0.74rem;" title="<?php echo htmlspecialchars($t->email); ?>">
                    <?php echo htmlspecialchars($t->email); ?>
                  </div>
                </div>
              </div>

              <!-- Card 2: Área / Planta -->
              <div class="col-md-4 mb-2" style="padding-left: 5px; padding-right: 5px;">
                <div class="p-2 rounded h-100" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-left: 4px solid #4f46e5;">
                  <span class="d-block font-weight-bold text-uppercase" style="font-size: 0.68rem; color: #4f46e5; letter-spacing: 0.04em;">Área / Negocio</span>
                  <div class="font-weight-bold text-truncate" style="color: #0f172a; font-size: 0.82rem;" title="<?php echo htmlspecialchars($projObj ? $projObj->name : 'N/A'); ?>">
                    <?php echo htmlspecialchars($projObj ? $projObj->name : 'N/A'); ?>
                  </div>
                  <div class="text-truncate" style="color: #64748b; font-size: 0.74rem;">
                    Sede / Corporativo
                  </div>
                </div>
              </div>

              <!-- Card 3: DEV Asignado y Reasignación Rápida -->
              <div class="col-md-4 mb-2" style="padding-left: 5px; padding-right: 5px;">
                <div class="p-2 rounded h-100" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-left: 4px solid #059669;">
                  <div class="d-flex align-items-center mb-1">
                    <?php if ($devObj && !empty($devObj->image) && file_exists($devObj->image)): ?>
                      <img src="<?php echo htmlspecialchars($devObj->image); ?>" alt="<?php echo htmlspecialchars($devObj->name); ?>" style="width: 20px; height: 20px; border-radius: 50%; object-fit: cover; margin-right: 6px; border: 1px solid #cbd5e1;">
                    <?php endif; ?>
                    <span class="d-block font-weight-bold text-uppercase" style="font-size: 0.68rem; color: #059669; letter-spacing: 0.04em;">DEV Responsable</span>
                  </div>
                  <form method="post" action="./?action=saveticket&opt=quickupdate" class="m-0">
                    <input type="hidden" name="id" value="<?php echo $t->id; ?>">
                    <input type="hidden" name="status_id" value="<?php echo $t->status_id; ?>">
                    <input type="hidden" name="priority_id" value="<?php echo $t->priority_id; ?>">
                    <input type="hidden" name="fte_hours" value="<?php echo $t->fte_hours; ?>">
                    <input type="hidden" name="lic_current_cost" value="<?php echo $t->lic_current_cost; ?>">
                    <input type="hidden" name="lic_new_cost" value="<?php echo $t->lic_new_cost; ?>">
                    <input type="hidden" name="err_incidents_month" value="<?php echo $t->err_incidents_month; ?>">
                    <input type="hidden" name="err_reprocess_cost" value="<?php echo $t->err_reprocess_cost; ?>">
                    <input type="hidden" name="return_to" value="./?view=devcockpit&ticket_id=<?php echo $t->id; ?><?php echo ($filter_dev > 0) ? '&dev_id='.$filter_dev : ''; ?>">

                    <select name="<?php echo $is_team_account ? 'assigned_member_id' : 'asigned_id'; ?>" class="form-control form-control-sm font-weight-bold p-0 px-2" onchange="this.form.submit();" style="border: 1.5px solid #cbd5e1; font-size: 0.8rem; height: 26px; color: #0f172a; background-color: #ffffff;">
                      <?php if ($is_team_account): ?>
                        <option value="0" <?php echo (intval($t->assigned_member_id ?? 0) === 0) ? 'selected' : ''; ?>>Sin asignar</option>
                      <?php endif; ?>
                      <?php foreach ($team_members as $tm): ?>
                        <option value="<?php echo $tm->id; ?>" <?php echo ($is_team_account ? intval($t->assigned_member_id ?? 0) === intval($tm->id) : intval($t->asigned_id) === intval($tm->id)) ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($tm->name); ?> (<?php echo htmlspecialchars(explode('&', $tm->getRoleTitle())[0]); ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                </div>
              </div>

            </div>

          </div>

          <!-- Descripción (Fijo arriba del estado) -->
          <div class="p-3 rounded mb-3" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1; border-left: 5px solid #4f46e5;">
            <h6 class="font-weight-bold text-uppercase mb-2" style="color: #4338ca; font-size: 0.75rem; letter-spacing: 0.04em;">
              Descripción
            </h6>
            <p class="mb-0" style="color: #0f172a; white-space: pre-line; line-height: 1.65; font-size: 0.92rem; font-weight: 500;">
              <?php echo htmlspecialchars($t->description); ?>
            </p>
          </div>

          <?php if (!empty($t->roi_notes)): ?>
            <div class="p-3 rounded mb-3" style="background-color: #fffbeb; border: 1.5px solid #fde68a; border-left: 5px solid #f59e0b;">
              <h6 class="font-weight-bold text-uppercase mb-1" style="color: #b45309; font-size: 0.75rem; letter-spacing: 0.04em;">
                Notas Técnicas y Observaciones de Célula:
              </h6>
              <p class="mb-0" style="color: #78350f; white-space: pre-line; line-height: 1.6; font-size: 0.88rem;">
                <?php echo htmlspecialchars($t->roi_notes); ?>
              </p>
            </div>
          <?php endif; ?>

          <!-- Selector Semántico de Fases con Máximo Contraste -->
          <div class="d-flex align-items-center justify-content-between p-2 mb-3 rounded flex-wrap" style="background-color: #f1f5f9; border: 1.5px solid #cbd5e1; gap: 10px;">
            <div class="btn-group btn-group-sm flex-wrap" role="group">
              
              <!-- Fase 1: Recibida -->
              <a href="./?action=saveticket&opt=quickupdate&id=<?php echo $t->id; ?>&status_id=1&priority_id=<?php echo $t->priority_id; ?>&asigned_id=<?php echo $t->asigned_id; ?>&assigned_member_id=<?php echo intval($t->assigned_member_id ?? 0); ?>&return_to=<?php echo urlencode('./?view=devcockpit&ticket_id='.$t->id.($filter_dev > 0 ? '&dev_id='.$filter_dev : '')); ?>" 
                 class="phase-btn <?php echo ($t->status_id == 1) ? 'phase-btn-1-active' : 'phase-btn-inactive'; ?>">
                1. Recibida
              </a>

              <!-- Fase 2: En Desarrollo Activo -->
              <a href="./?action=saveticket&opt=quickupdate&id=<?php echo $t->id; ?>&status_id=2&priority_id=<?php echo $t->priority_id; ?>&asigned_id=<?php echo $t->asigned_id; ?>&assigned_member_id=<?php echo intval($t->assigned_member_id ?? 0); ?>&return_to=<?php echo urlencode('./?view=devcockpit&ticket_id='.$t->id.($filter_dev > 0 ? '&dev_id='.$filter_dev : '')); ?>" 
                 class="phase-btn <?php echo ($t->status_id == 2) ? 'phase-btn-2-active' : 'phase-btn-inactive'; ?>">
                2. En Desarrollo Activo
              </a>

              <!-- Fase 3: Entregada / En Revisión -->
              <a href="./?action=saveticket&opt=quickupdate&id=<?php echo $t->id; ?>&status_id=5&priority_id=<?php echo $t->priority_id; ?>&asigned_id=<?php echo $t->asigned_id; ?>&assigned_member_id=<?php echo intval($t->assigned_member_id ?? 0); ?>&return_to=<?php echo urlencode('./?view=devcockpit&ticket_id='.$t->id.($filter_dev > 0 ? '&dev_id='.$filter_dev : '')); ?>" 
                 class="phase-btn <?php echo ($t->status_id == 5) ? 'phase-btn-5-active' : 'phase-btn-inactive'; ?>"
                 title="Marca la entrega para que el solicitante revise y apruebe en su portal">
                3. Entregada / En Revisión
              </a>

              <!-- Fase 4: Finalizada (Solo la activa el solicitante / Visible pero deshabilitada para el DEV) -->
              <?php if ($t->status_id == 3): ?>
                <span class="phase-btn phase-btn-3-active" title="Iniciativa validada y finalizada con éxito por el solicitante">
                  4. Finalizada
                </span>
              <?php else: ?>
                <span class="phase-btn phase-btn-disabled" title="Esta etapa la finaliza exclusivamente el usuario solicitante desde su pantalla al validar la entrega">
                  4. Finalizada
                </span>
              <?php endif; ?>

            </div>

            <!-- Barra de Avance Global -->
            <div class="d-flex align-items-center mr-2">
              <span class="font-weight-bold mr-2" style="font-size: 0.8rem; color: #0f172a;">Avance: <?php echo $pct; ?>%</span>
              <div class="progress" style="width: 100px; height: 10px; background-color: #cbd5e1; border-radius: 5px; overflow: hidden;">
                <div class="progress-bar" style="width: <?php echo $pct; ?>%; background: linear-gradient(90deg, #3b82f6 0%, #10b981 100%);"></div>
              </div>
            </div>
          </div>

          <!-- Conversación con el Solicitante (Abajo del estatus) -->
          <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="font-weight-bold text-uppercase mb-0" style="color: #1e293b; font-size: 0.78rem; letter-spacing: 0.04em;">
              Conversación con el Solicitante
            </h6>
            <?php if (count($msgs) > 0): ?>
              <span class="badge" style="background-color: #4f46e5; color: #ffffff; font-weight: 700; border-radius: 10px; padding: 2px 8px; font-size: 0.72rem;">
                <?php echo count($msgs); ?> mensajes
              </span>
            <?php endif; ?>
          </div>

          <!-- Historial de Mensajes -->
          <div class="chat-history-box p-3 rounded mb-3 custom-scrollbar" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1; max-height: 380px; overflow-y: auto;">
            <?php if (count($msgs) == 0): ?>
              <div class="text-center py-4 font-weight-bold" style="color: #64748b; font-size: 0.85rem;">
                No hay mensajes ni aclaraciones intercambiadas aún sobre esta iniciativa.
              </div>
            <?php else: ?>
              <?php foreach ($msgs as $m): 
                $isTech = ($m->author_type === "equipo_tech");
              ?>
                <div class="d-flex mb-3 <?php echo $isTech ? 'justify-content-end' : 'justify-content-start'; ?>">
                  <div class="card" style="max-width: 82%; <?php echo $isTech ? 'background-color: #eef2ff; border: 1.5px solid #c7d2fe; box-shadow: 0 2px 8px rgba(79, 70, 229, 0.08);' : 'background-color: #ffffff; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.04);'; ?> border-radius: 10px;">
                    <div class="card-body p-3">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="font-weight-bold small <?php echo $isTech ? 'text-primary' : 'text-dark'; ?>">
                          <?php echo htmlspecialchars($m->author_name); ?> 
                          <?php if ($isTech): ?>
                            <span class="badge text-white font-weight-bold ml-1" style="background-color: #4338ca; font-size: 0.65rem;">Célula Tech</span>
                          <?php else: ?>
                            <span class="badge font-weight-bold ml-1" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.65rem;">Solicitante</span>
                          <?php endif; ?>
                        </span>
                        <div class="d-flex align-items-center">
                          <span class="text-muted ml-3 font-weight-bold" style="font-size: 0.7rem;">
                            <?php echo date("d/m/Y H:i", strtotime($m->created_at)); ?>
                          </span>
                          <?php if ($isTech): ?>
                            <?php if (!empty($m->is_read) && $m->is_read == 1): ?>
                              <span title="Leído por el solicitante" class="ml-1 d-inline-flex align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="#2563eb" viewBox="0 0 16 16">
                                  <path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.208 7-.896-.897.707-.707.543.543 6.646-6.647a.5.5 0 0 1 .708.708l-7 7a.5.5 0 0 1-.708 0z"/>
                                </svg>
                              </span>
                            <?php else: ?>
                              <span title="Enviado al solicitante (pendiente de lectura)" class="ml-1 d-inline-flex align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="#94a3b8" viewBox="0 0 16 16">
                                  <path d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z"/>
                                </svg>
                              </span>
                            <?php endif; ?>
                          <?php endif; ?>
                        </div>
                      </div>

                      <div class="mb-1 font-weight-bold" style="font-size: 0.74rem; text-transform: uppercase; <?php echo $isTech ? 'color: #4338ca;' : 'color: #0284c7;'; ?>">
                        <?php 
                          if ($m->kind === "complemento") echo "Información Complementaria";
                          else if ($m->kind === "ajuste_falla") echo "Reporte de Ajuste o Falla";
                          else echo "Mensaje / Aclaración";
                        ?>
                      </div>

                      <p class="mb-1" style="white-space: pre-line; color: #1e293b; font-size: 0.88rem; line-height: 1.55;">
                        <?php echo htmlspecialchars($m->message); ?>
                      </p>

                      <?php if (!empty($m->attachment)): ?>
                        <div class="mt-2 pt-2 border-top" style="border-top: 1px solid #cbd5e1 !important;">
                          <a href="<?php echo htmlspecialchars($m->attachment); ?>" target="_blank" class="btn btn-sm btn-light font-weight-bold px-2 py-1" style="border: 1.5px solid #cbd5e1; font-size: 0.74rem; color: #0f172a;">
                            Ver Archivo Adjunto (<?php echo htmlspecialchars(basename($m->attachment)); ?>)
                          </a>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <!-- Barra de Respuesta Rápida del Desarrollador (Solo input y envío) -->
          <div class="card border-0 shadow-sm" style="border: 1.5px solid #cbd5e1 !important; border-radius: 10px; background-color: #ffffff;">
            <div class="card-body p-2">
              <form method="post" action="./?action=saveticket&opt=addmessage" class="m-0 chat-dev-form">
                <input type="hidden" name="code" value="<?php echo htmlspecialchars($t->code); ?>">
                <input type="hidden" name="ticket_id" value="<?php echo $t->id; ?>">
                <input type="hidden" name="author_type" value="equipo_tech">
                <input type="hidden" name="author_name" value="<?php echo htmlspecialchars($logged_user->name . " " . $logged_user->lastname); ?>">
                <input type="hidden" name="kind" value="mensaje">
                <input type="hidden" name="return_to" value="./?view=devcockpit&ticket_id=<?php echo $t->id; ?><?php echo ($filter_dev > 0) ? '&dev_id='.$filter_dev : ''; ?>">

                <div class="d-flex align-items-end" style="gap: 8px;">
                  <div class="flex-grow-1">
                    <textarea name="message" rows="2" class="form-control form-control-sm chat-dev-textarea" placeholder="Escribe tu respuesta para el solicitante... (Enter para enviar)" required style="border-radius: 8px; resize: none; font-size: 0.88rem; border: 1.5px solid #cbd5e1; background-color: #f8fafc; line-height: 1.45;"></textarea>
                  </div>
                  <div>
                    <button type="submit" class="btn btn-primary font-weight-bold px-3 py-2 shadow-sm d-flex align-items-center justify-content-center" style="border-radius: 8px; font-size: 0.84rem; height: 52px; background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none; min-width: 95px;">
                      <span class="mr-1">Enviar</span>
                      <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M15.854.146a.5.5 0 0 1 .11.54l-5.8 14.5a.5.5 0 0 1-.928-.008L6.87 9.87l-5.308-2.366a.5.5 0 0 1-.008-.928L15.314.036a.5.5 0 0 1 .54.11zM6.636 10.07l2.761 4.338L14.13 2.576 6.636 10.07zm-1.06-.525L13.424 1.87 1.592 6.603l4.338 2.761z"/>
                      </svg>
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>

        </div>
      </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<!-- Modal para registrar un ticket desde la mesa -->
<div class="modal fade" id="modalNewDevTicket" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0" style="border-radius: 10px; overflow: hidden;">
      <form method="post" action="./?action=saveticket&opt=add">
        <input type="hidden" name="return_to" value="./?view=devcockpit">
        <div class="modal-header py-3" style="background-color: #0f172a; color: #ffffff;">
          <h5 class="modal-title font-weight-bold">Registrar nuevo ticket</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body p-4" style="background-color: #ffffff;">
          <div class="form-row">
            <div class="form-group col-md-8">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Asunto del ticket *</label>
              <input type="text" name="title" class="form-control form-control-sm font-weight-500" required placeholder="Ej. Solicitud de acceso, error o mejora" style="border: 1.5px solid #cbd5e1;">
            </div>
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Categoría *</label>
              <select name="category_id" class="form-control form-control-sm font-weight-bold" required style="border: 1.5px solid #cbd5e1;">
                <?php foreach ($categories as $cat): ?>
                  <option value="<?php echo $cat->id; ?>"><?php echo htmlspecialchars(explode(':', $cat->name)[0]); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Solicitante (Nombre y Puesto) *</label>
              <input type="text" name="notificador" class="form-control form-control-sm" required placeholder="Ej. Lic. Mariana Torres - Gerente de Operaciones" style="border: 1.5px solid #cbd5e1;">
            </div>
            <div class="form-group col-md-6">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Correo Institucional *</label>
              <input type="email" name="email" class="form-control form-control-sm" required placeholder="usuario@psicofarma.com.mx" style="border: 1.5px solid #cbd5e1;">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Área solicitante *</label>
              <select name="project_id" class="form-control form-control-sm font-weight-bold" required style="border: 1.5px solid #cbd5e1;">
                <?php foreach ($projects as $pr): ?>
                  <option value="<?php echo $pr->id; ?>"><?php echo htmlspecialchars($pr->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Responsable *</label>
              <select name="<?php echo $is_team_account ? 'assigned_member_id' : 'asigned_id'; ?>" class="form-control form-control-sm font-weight-bold" required style="border: 1.5px solid #cbd5e1;">
                <?php if ($is_team_account): ?>
                  <option value="0">Sin asignar</option>
                <?php endif; ?>
                <?php foreach ($team_members as $tm): ?>
                  <option value="<?php echo $tm->id; ?>"><?php echo htmlspecialchars($tm->name . " " . $tm->lastname); ?> (<?php echo htmlspecialchars(explode('&', $tm->getRoleTitle())[0]); ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-4">
              <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Prioridad *</label>
              <select name="priority_id" class="form-control form-control-sm font-weight-bold" required style="border: 1.5px solid #cbd5e1;">
                <option value="1">Alta</option>
                <option value="2" selected>Media</option>
                <option value="3">Baja</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="font-weight-bold small text-uppercase" style="color: #1e293b;">Descripción del ticket *</label>
            <textarea name="description" rows="3" class="form-control form-control-sm" required placeholder="Describe la solicitud, el problema o el resultado esperado..." style="border: 1.5px solid #cbd5e1;"></textarea>
          </div>
        </div>
        <div class="modal-footer py-2" style="background: #f8fafc; border-top: 1.5px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4" style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.35);">
            Registrar ticket
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  function scrollActiveChat() {
    var activeBox = $('.dev-detail-pane:visible .chat-history-box');
    if (activeBox.length) {
      activeBox.scrollTop(activeBox[0].scrollHeight);
    }
  }

  // Desplazar chat inicial
  scrollActiveChat();

  // Cambio interactivo entre iniciativas en la pantalla única
  $(document).on('click', '.dev-ticket-item', function(e) {
    e.preventDefault();
    var target = $(this).attr('data-target');
    var tid = $(this).attr('data-id');
    if (tid) {
      $.get('./?action=saveticket&opt=markread&ticket_id=' + tid + '&type=solicitante');
    }
    if (target && $(target).length) {
      $('.dev-ticket-item').removeClass('active-dev-item');
      $(this).addClass('active-dev-item');
      $('.dev-detail-pane').hide();
      $(target).fadeIn(120, function() {
        var box = $(this).find('.chat-history-box');
        if (box.length) {
          box.scrollTop(box[0].scrollHeight);
        }
      });
    }
  });

  // Envio directo con Enter (Shift+Enter para salto de linea)
  $(document).on('keydown', '.chat-dev-textarea', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      if ($(this).val().trim().length > 0) {
        $(this).closest('form').submit();
      }
    }
  });

  // Filtrado de proyectos (Buscador + Interruptor de Finalizados)
  function filterDevTickets() {
    var showCompleted = $('#switchShowCompletedProjects').is(':checked');
    var query = $('#devTicketSearchInput').val().toLowerCase().trim();
    var visibleCount = 0;
    var firstVisibleTarget = null;
    var firstVisibleId = null;
    var activeIsVisible = false;

    $('.dev-ticket-item').each(function() {
      var $item = $(this);
      var statusId = parseInt($item.attr('data-status') || '0', 10);
      var isCompleted = (statusId === 3);
      var text = $item.text().toLowerCase();

      var matchesSearch = (query === '' || text.indexOf(query) !== -1);
      var matchesStatus = (showCompleted || !isCompleted);

      if (matchesStatus && matchesSearch) {
        $item.removeClass('dev-item-hidden');
        $item.css('display', '');
        visibleCount++;
        if (!firstVisibleId) {
          firstVisibleId = $item.attr('data-id');
          firstVisibleTarget = $item.attr('data-target');
        }
        if ($item.hasClass('active-dev-item')) {
          activeIsVisible = true;
        }
      } else {
        $item.addClass('dev-item-hidden');
        $item.attr('style', 'display: none !important;');
      }
    });

    $('#cockpitProjectsCount').text(visibleCount);

    if (visibleCount === 0) {
      $('#noTicketsNotice').show();
      $('.dev-detail-pane').hide();
      $('#emptyDetailPlaceholder').show();
    } else {
      $('#noTicketsNotice').hide();
      $('#emptyDetailPlaceholder').hide();
      if (!activeIsVisible && firstVisibleTarget) {
        $('.dev-ticket-item').removeClass('active-dev-item');
        var $firstItem = $('.dev-ticket-item[data-id="' + firstVisibleId + '"]');
        $firstItem.addClass('active-dev-item');
        $('.dev-detail-pane').hide();
        $(firstVisibleTarget).show();
      }
    }
  }

  // Evento del interruptor
  $('#switchShowCompletedProjects').on('change', function() {
    filterDevTickets();
  });

  // Evento del buscador
  $('#devTicketSearchInput').on('keyup', function() {
    filterDevTickets();
  });

  // Si el usuario seleccionó "Finalizadas" en el dropdown de estado, marcar el interruptor automáticamente
  if ($('#cockpitStatusFilter').val() == '3') {
    $('#switchShowCompletedProjects').prop('checked', true);
  }

  // Ejecutar al cargar la página (por default ocultos los finalizados)
  filterDevTickets();
});
</script>
