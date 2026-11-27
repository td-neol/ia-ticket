<?php
// roireport-view.php
// Módulo de Análisis Financiero & Retorno de Inversión (ROI)
// Concentrado ejecutivo para comités de finanzas, presupuestos y justificación de herramientas

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}

$filters = array(
    "start_date"  => isset($_GET["start_date"]) ? trim($_GET["start_date"]) : "",
    "end_date"    => isset($_GET["end_date"]) ? trim($_GET["end_date"]) : "",
    "status_id"   => isset($_GET["status_id"]) ? intval($_GET["status_id"]) : 0,
    "priority_id" => isset($_GET["priority_id"]) ? intval($_GET["priority_id"]) : 0,
    "project_id"  => isset($_GET["project_id"]) ? intval($_GET["project_id"]) : 0,
    "category_id" => isset($_GET["category_id"]) ? intval($_GET["category_id"]) : 0,
    "asigned_id"  => isset($_GET["asigned_id"]) ? intval($_GET["asigned_id"]) : 0,
    "kind_id"     => isset($_GET["kind_id"]) ? intval($_GET["kind_id"]) : 0,
    "q"           => isset($_GET["q"]) ? trim($_GET["q"]) : ""
);

$statuses   = StatusData::getAll();
$projects   = ProjectData::getAll();
$current_team_user = UserData::isTeamAccount() ? UserData::getById($_SESSION["user_id"]) : null;
$users      = UserData::isTeamAccount() ? ($current_team_user ? array($current_team_user) : array()) : UserData::getAll();
$categories = CategoryData::getAll();

$kpis    = TicketData::getKPIs($filters);
$tickets = TicketData::getFiltered($filters);

// Filtrar solo proyectos con impacto cuantificable para el ranking
$roi_tickets = array_filter($tickets, function($t) {
    return floatval($t->total_annual_savings) > 0 || floatval($t->fte_hours) > 0;
});

// Ordenar de mayor a menor impacto financiero
usort($roi_tickets, function($a, $b) {
    return floatval($b->total_annual_savings) <=> floatval($a->total_annual_savings);
});

$exportQuery = http_build_query($filters);
?>

<!-- Encabezado Financiero -->
<div class="card shadow-sm border-0 mb-3 bg-white" style="border-left: 4px solid #10b981 !important; border-radius: 8px;">
  <div class="card-body py-3 px-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
      <div>
        <h4 class="font-weight-bold text-dark mb-1" style="letter-spacing: -0.02em;">
          Análisis Financiero & Retorno de Inversión (ROI)
        </h4>
        <small class="text-muted">
          Auditoría ejecutiva del valor económico generado por la célula: Horas FTE, Sustitución de Licencias y Mitigación de Errores.
        </small>
      </div>
      <div class="d-flex align-items-center mt-2 mt-md-0">
        <a href="./?action=exporttickets&format=xlsx&<?php echo htmlspecialchars($exportQuery); ?>" class="btn btn-outline-success btn-sm font-weight-bold mr-2 shadow-sm py-1 px-3">
          Descargar Excel (.xlsx)
        </a>
        <a href="./?action=exporttickets&format=pdf&<?php echo htmlspecialchars($exportQuery); ?>" target="_blank" class="btn btn-outline-danger btn-sm font-weight-bold shadow-sm py-1 px-3">
          Descargar PDF (.pdf)
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Tarjetas de Impacto Financiero Global -->
<div class="row mb-3">
  
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card border-0 shadow-sm h-100 bg-white" style="border-top: 4px solid #10b981 !important; border-radius: 8px;">
      <div class="card-body p-3">
        <span class="small font-weight-bold text-uppercase text-muted d-block mb-1">Ahorro Financiero Directo</span>
        <div class="h3 font-weight-bold text-success mb-0">
          $<?php echo number_format($kpis["grand_total_savings"], 2); ?>
        </div>
        <small class="text-muted font-weight-bold">MXN anuales proyectados</small>
        <div class="mt-2 pt-2 border-top small text-muted">
          Licencias sustituidas + reducción de fallas
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card border-0 shadow-sm h-100 bg-white" style="border-top: 4px solid #3b82f6 !important; border-radius: 8px;">
      <div class="card-body p-3">
        <span class="small font-weight-bold text-uppercase text-muted d-block mb-1">Horas Hombre Recuperables</span>
        <div class="h3 font-weight-bold text-primary mb-0">
          <?php echo number_format($kpis["total_fte_hours_annual"] ?? 0); ?> <span class="small">hrs/año</span>
        </div>
        <small class="text-muted font-weight-bold"><?php echo number_format($kpis["total_fte_hours_weekly"] ?? 0, 1); ?> hrs liberadas por semana</small>
        <div class="mt-2 pt-2 border-top small text-muted">
          Capacidad operativa redirigida a valor
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card border-0 shadow-sm h-100 bg-white" style="border-top: 4px solid #f59e0b !important; border-radius: 8px;">
      <div class="card-body p-3">
        <span class="small font-weight-bold text-uppercase text-muted d-block mb-1">Ahorro en Licencias / Software</span>
        <div class="h3 font-weight-bold text-warning text-dark mb-0">
          $<?php echo number_format($kpis["total_lic_savings"], 2); ?>
        </div>
        <small class="text-muted font-weight-bold">MXN ahorro neto anual</small>
        <div class="mt-2 pt-2 border-top small text-muted">
          Sustitución de herramientas comerciales
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card border-0 shadow-sm h-100 bg-white" style="border-top: 4px solid #ef4444 !important; border-radius: 8px;">
      <div class="card-body p-3">
        <span class="small font-weight-bold text-uppercase text-muted d-block mb-1">Mitigación de Errores Operativos</span>
        <div class="h3 font-weight-bold text-danger mb-0">
          $<?php echo number_format($kpis["total_err_savings"], 2); ?>
        </div>
        <small class="text-muted font-weight-bold">MXN evitados por reprocesos</small>
        <div class="mt-2 pt-2 border-top small text-muted">
          Control de fallas automatizado
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Tabla Ejecutiva de Proyectos con Retorno Cuantificado -->
<div class="card shadow-sm border-0 bg-white mb-4" style="border-radius: 8px;">
  <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
    <div>
      <h6 class="font-weight-bold text-dark mb-0">
        Ranking de Proyectos por Retorno Financiero (<?php echo count($roi_tickets); ?> iniciativas con ROI)
      </h6>
      <small class="text-muted">Ordenados de mayor a menor impacto anual directo generado para Psicofarma</small>
    </div>
  </div>
  <div class="card-body p-0">
    <?php if (count($roi_tickets) == 0): ?>
      <div class="p-4 text-center text-muted">
        No hay proyectos con cuantificación de ahorro o retorno registrada bajo los filtros seleccionados.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover table-striped mb-0" style="font-size: 0.88rem;">
          <thead class="thead-light">
            <tr>
              <th class="py-2 px-3">Folio</th>
              <th class="py-2 px-3">Proyecto / Solicitud</th>
              <th class="py-2 px-3">Área de Negocio</th>
              <th class="py-2 px-3 text-center">Horas FTE (H)</th>
              <th class="py-2 px-3 text-right">Ahorro Licencias</th>
              <th class="py-2 px-3 text-right">Mitigación Fallas</th>
              <th class="py-2 px-3 text-right">Ahorro Anual Total</th>
              <th class="py-2 px-3">Responsable Célula</th>
              <th class="py-2 px-3">Justificación Financiera</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($roi_tickets as $rt): 
              $fte_annual = floatval($rt->fte_hours) * intval($rt->fte_people ?: 1) * 52;
            ?>
              <tr>
                <td class="px-3 font-weight-bold font-monospace text-muted" style="font-size: 0.82rem;">
                  <?php echo htmlspecialchars($rt->code ?: "#".$rt->id); ?>
                </td>
                <td class="px-3">
                  <strong class="text-dark d-block"><?php echo htmlspecialchars($rt->title); ?></strong>
                  <small class="text-muted"><?php echo htmlspecialchars($rt->notificador); ?></small>
                </td>
                <td class="px-3">
                  <span class="badge badge-light border text-dark font-weight-bold"><?php echo htmlspecialchars($rt->project_name); ?></span>
                </td>
                <td class="px-3 text-center">
                  <?php if (floatval($rt->fte_hours) > 0): ?>
                    <span class="badge badge-primary px-2 py-1 font-weight-bold" title="<?php echo floatval($rt->fte_hours); ?> hrs/sem × <?php echo intval($rt->fte_people); ?> persona(s)">
                      <?php echo floatval($rt->fte_hours); ?> hrs/sem
                    </span>
                    <small class="d-block text-muted" style="font-size: 0.72rem;"><?php echo number_format($fte_annual); ?> h/año</small>
                  <?php else: ?>
                    <span class="text-muted">0.0</span>
                  <?php endif; ?>
                </td>
                <td class="px-3 text-right font-weight-bold text-dark">
                  $<?php echo number_format($rt->lic_net_savings, 2); ?>
                </td>
                <td class="px-3 text-right font-weight-bold text-dark">
                  $<?php echo number_format($rt->err_annual_savings, 2); ?>
                </td>
                <td class="px-3 text-right">
                  <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 0.9rem;">
                    $<?php echo number_format($rt->total_annual_savings, 2); ?> MXN
                  </span>
                </td>
                <td class="px-3 small font-weight-bold text-primary">
                  <?php echo htmlspecialchars($rt->asigned_name ?: "Sin Asignar"); ?>
                </td>
                <td class="px-3 small text-muted" style="max-width: 280px;">
                  <?php echo htmlspecialchars($rt->roi_notes ?: "Cuantificación paramétrica estándar"); ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
