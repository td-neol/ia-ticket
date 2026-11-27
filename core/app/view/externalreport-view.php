<?php
// externalreport-view.php
// Vista para el Reporte / Solicitud Externa de Proyectos y Seguimiento por Folio

$submitted = isset($_GET["submitted"]) && $_GET["submitted"] == "1";
$last_code = isset($_GET["code"]) ? htmlspecialchars($_GET["code"]) : "";
$msg_sent  = isset($_GET["msg_sent"]) && $_GET["msg_sent"] == "1";

$active_tab  = isset($_GET["tab"]) ? trim($_GET["tab"]) : "solicitud";
$search_code = isset($_GET["code"]) ? trim($_GET["code"]) : "";
$ref_code    = isset($_GET["ref_code"]) ? trim($_GET["ref_code"]) : "";

if (isset($_GET["tab"])) {
    $active_tab = trim($_GET["tab"]);
} else if (!empty($search_code) && !$submitted) {
    $active_tab = "seguimiento";
}

// Detección del equipo para el portal de solicitudes (cada grupo tiene su propio enlace)
$req_team_param = isset($_GET["team_id"]) ? $_GET["team_id"] : (isset($_GET["team"]) ? $_GET["team"] : null);
$portal_team = null;
$portal_team_id = 0;
$portal_team_name = "Transformación Digital";
$portal_team_avatar = "";

if ($req_team_param !== null && $req_team_param !== "") {
    if (is_numeric($req_team_param)) {
        $portal_team = UserData::getTeamById(intval($req_team_param));
    } else {
        $escaped = Database::getCon()->real_escape_string(trim($req_team_param));
        $teamResults = UserData::getBySQL("SELECT * FROM user WHERE (username='$escaped' OR name='$escaped') AND kind=3 AND status=1 LIMIT 1");
        if (!empty($teamResults)) {
            $portal_team = $teamResults[0];
        }
    }
}

if ($portal_team) {
    $portal_team_id = intval($portal_team->id);
    $portal_team_name = trim($portal_team->name);
    $portal_team_avatar = $portal_team->image;
} else {
    $settingTeamName = SettingData::getByPreffix("team_name");
    if ($settingTeamName && !empty($settingTeamName->val)) {
        $portal_team_name = trim($settingTeamName->val);
    }
    $settingTeamAvatar = SettingData::getByPreffix("team_avatar");
    if ($settingTeamAvatar && !empty($settingTeamAvatar->val)) {
        $portal_team_avatar = $settingTeamAvatar->val;
    }
}
$portal_team_initials = strtoupper(substr(trim($portal_team_name), 0, 2)) ?: "TD";
$team_query = ($portal_team_id > 0) ? "&team_id=" . $portal_team_id : "";

// Carga de configuración personalizada del portal del equipo
$portal_cfg = TeamPortalConfigData::getByTeamId($portal_team_id);
$effective_primary_color = !empty($portal_cfg->primary_color) ? $portal_cfg->primary_color : '#321fdb';
$effective_hero_gradient = "linear-gradient(135deg, " . (!empty($portal_cfg->hero_bg_start) ? $portal_cfg->hero_bg_start : '#0f172a') . " 0%, " . (!empty($portal_cfg->hero_bg_mid) ? $portal_cfg->hero_bg_mid : '#1e1b4b') . " 60%, " . (!empty($portal_cfg->hero_bg_end) ? $portal_cfg->hero_bg_end : '#172554') . " 100%)";
$effective_logo = (!empty($portal_cfg->portal_logo) && file_exists($portal_cfg->portal_logo)) ? $portal_cfg->portal_logo : ((!empty($portal_team_avatar) && file_exists($portal_team_avatar)) ? $portal_team_avatar : "");
$effective_title = !empty($portal_cfg->portal_title) ? $portal_cfg->portal_title : "Desarrollo de Soluciones & Solicitudes";
$effective_subtitle = !empty($portal_cfg->portal_subtitle) ? $portal_cfg->portal_subtitle : ("Portal institucional de iniciativas, automatización y requerimientos para " . $portal_team_name);
$effective_cards_title = !empty($portal_cfg->cards_section_title) ? $portal_cfg->cards_section_title : "1. Selecciona el tipo de solución que mejor describe el requerimiento:";
$effective_categories = $portal_cfg->getParsedCategories();
$effective_desc_title = !empty($portal_cfg->desc_field_title) ? $portal_cfg->desc_field_title : "Descripción del Proceso Actual y Problema *";
$effective_desc_ph = !empty($portal_cfg->desc_field_placeholder) ? $portal_cfg->desc_field_placeholder : "Explique brevemente qué pasos manuales se realizan hoy, los cuellos de botella y qué se espera obtener con la solución digital...";
$custom_field_enabled = intval($portal_cfg->custom_field_enabled ?? 0) === 1;
$custom_field_label = !empty($portal_cfg->custom_field_label) ? $portal_cfg->custom_field_label : "Área o Planta Solicitante";
$custom_field_placeholder = !empty($portal_cfg->custom_field_placeholder) ? $portal_cfg->custom_field_placeholder : "Ej. Planta Cruz Azul Tula / Almacén Central";

// Carga de datos prellenados si proviene de una solicitud existente
$preset_notificador = "";
$preset_email       = "";
$preset_project_id  = 0;
$preset_person_id   = 0;
$has_ref_ticket     = false;

if (!empty($ref_code)) {
    $ref_ticket = TicketData::getByCodeAndTeam($ref_code, $portal_team_id);
    if ($ref_ticket) {
        $preset_notificador = $ref_ticket->notificador;
        $preset_email       = $ref_ticket->email;
        $preset_project_id  = intval($ref_ticket->project_id);
        $preset_person_id   = intval($ref_ticket->person_id);
        $has_ref_ticket     = true;
    }
}

// Categorías del área de Tecnología / IA
$tech_categories = CategoryData::getBySQL("SELECT * FROM legcategory WHERE id >= 6 ORDER BY id ASC");
if (empty($tech_categories)) {
    $tech_categories = CategoryData::getAll();
}

$projects = ProjectData::getBySQL("SELECT * FROM legproject WHERE name NOT LIKE '%Transformaci%' ORDER BY id ASC");
if (empty($projects)) {
    $projects = ProjectData::getAll();
}
$persons  = PersonData::getAll();

// Datos para la pestaña de seguimiento si se especificó folio o firma
$tracked_ticket     = null;
$tracked_tickets    = array();
$ticket_messages    = array();
$tracked_project    = null;
$tracked_person     = null;
$tracked_category   = null;
$tracked_status     = null;
$has_searched       = false;
$selected_ticket_id = isset($_GET["ticket_id"]) ? intval($_GET["ticket_id"]) : 0;

if ($active_tab === "seguimiento" && !empty($search_code)) {
    $has_searched = true;
    $tracked_tickets = TicketData::getAllByCodeAndTeam($search_code, $portal_team_id);
    if (!empty($tracked_tickets)) {
        if ($selected_ticket_id > 0) {
            foreach ($tracked_tickets as $tk) {
                if ($tk->id == $selected_ticket_id) {
                    $tracked_ticket = $tk;
                    break;
                }
            }
        }
        if (!$tracked_ticket) {
            $tracked_ticket = $tracked_tickets[0];
        }

        // Marcar como leídos por el solicitante los mensajes del equipo técnico
        foreach ($tracked_tickets as $tk) {
            MessageData::markAsReadByAuthorType($tk->id, "equipo_tech");
        }

        $ticket_messages  = MessageData::getAllByTicketId($tracked_ticket->id);
        $tracked_project  = $tracked_ticket->getProject();
        $tracked_person   = PersonData::getById($tracked_ticket->person_id);
        $tracked_category = $tracked_ticket->getCategory();
        $tracked_status   = $tracked_ticket->getStatus();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Desarrollo de Soluciones & Solicitudes | <?php echo htmlspecialchars($portal_team_name); ?></title>
  <link href="css/style.css" rel="stylesheet">
  <link href="vendors/@coreui/icons/css/coreui-icons.min.css" rel="stylesheet">
  <script src="vendors/jquery/js/jquery.min.js"></script>
  <script src="vendors/@coreui/coreui/js/coreui.bundle.min.js"></script>
  <style>
    body { background-color: #ebedef; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
    :root {
      --team-primary: <?php echo $effective_primary_color; ?>;
    }
    .hero-header {
      background: <?php echo $effective_hero_gradient; ?> !important;
      color: #fff;
      padding: 20px 24px;
      margin-bottom: 20px;
      border-radius: 10px;
      border-bottom: 3px solid <?php echo $effective_primary_color; ?> !important;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
    }
    .btn-primary, .btn-primary:hover, .btn-primary:focus {
      background-color: <?php echo $effective_primary_color; ?> !important;
      border-color: <?php echo $effective_primary_color; ?> !important;
    }
    .btn-outline-primary {
      color: <?php echo $effective_primary_color; ?> !important;
      border-color: <?php echo $effective_primary_color; ?> !important;
    }
    .btn-outline-primary:hover {
      background-color: <?php echo $effective_primary_color; ?> !important;
      color: #fff !important;
    }
    .category-radio-card:hover {
      border-color: <?php echo $effective_primary_color; ?> !important;
    }
    .category-radio-card.active {
      border-color: <?php echo $effective_primary_color; ?> !important;
      background: <?php echo $effective_primary_color; ?>14 !important;
    }
    .text-primary, .custom-control-label.text-primary {
      color: <?php echo $effective_primary_color; ?> !important;
    }
    .badge-primary {
      background-color: <?php echo $effective_primary_color; ?> !important;
    }
    .stepper-step.active .stepper-icon {
      background: <?php echo $effective_primary_color; ?> !important;
      border-color: <?php echo $effective_primary_color; ?> !important;
      box-shadow: 0 0 0 4px <?php echo $effective_primary_color; ?>33 !important;
    }
    .stepper-step.active .stepper-name {
      color: <?php echo $effective_primary_color; ?> !important;
    }
    .hero-badge-brand {
      display: inline-block;
      font-size: 0.72rem;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      font-weight: 700;
      color: #c7d2fe;
      background: rgba(79, 70, 229, 0.3);
      border: 1px solid rgba(165, 180, 252, 0.35);
      padding: 3px 12px;
      border-radius: 20px;
      margin-bottom: 8px;
    }
    .hero-header h1 {
      font-size: clamp(1.05rem, 3.8vw, 1.4rem);
      font-weight: 800;
      letter-spacing: -0.02em;
      margin-bottom: 4px;
      color: #ffffff;
      line-height: 1.25;
      white-space: nowrap;
    }
    .hero-subtitle {
      font-size: 0.86rem;
      color: #cbd5e1;
      margin-bottom: 0;
      font-weight: 400;
    }
    @media (max-width: 576px) {
      .hero-header {
        padding: 14px 12px;
      }
      .hero-header h1 {
        font-size: clamp(0.85rem, 4.3vw, 1.12rem);
        letter-spacing: -0.03em;
        white-space: nowrap;
      }
      .hero-subtitle {
        font-size: 0.76rem;
        line-height: 1.3;
      }
      .hero-badge-brand {
        font-size: 0.65rem;
        padding: 2px 10px;
        margin-bottom: 6px;
      }
    }
    .category-5-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 10px;
    }
    @media (max-width: 991px) {
      .category-5-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (max-width: 575px) {
      .category-5-grid {
        grid-template-columns: 1fr;
      }
    }
    .category-radio-card {
      border: 2px solid #e4e7ea;
      border-radius: 8px;
      padding: 10px 10px;
      margin-bottom: 0;
      cursor: pointer;
      transition: all 0.2s ease;
      background: #fff;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
    }
    .category-radio-card:hover { border-color: #321fdb; background: #f8fafc; }
    .category-radio-card.active { border-color: #321fdb; background: #eef2ff; }

    /* Stepper de Avance */
    .stepper-box {
      display: flex;
      justify-content: space-between;
      position: relative;
      margin: 25px 0 15px;
    }
    .stepper-box::before {
      content: '';
      position: absolute;
      top: 17px;
      left: 30px;
      right: 30px;
      height: 4px;
      background: #e2e8f0;
      z-index: 1;
    }
    .stepper-step {
      position: relative;
      z-index: 2;
      text-align: center;
      flex: 1;
    }
    .stepper-icon {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: #fff;
      border: 3px solid #cbd5e1;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 6px;
      font-weight: 700;
      font-size: 0.85rem;
      color: #64748b;
      transition: all 0.2s ease;
    }
    .stepper-step.completed .stepper-icon {
      background: #10b981;
      border-color: #10b981;
      color: #fff;
    }
    .stepper-step.active .stepper-icon {
      background: #321fdb;
      border-color: #321fdb;
      color: #fff;
      box-shadow: 0 0 0 4px rgba(50, 31, 219, 0.2);
    }
    .stepper-name {
      font-size: 0.74rem;
      font-weight: 600;
      color: #64748b;
      line-height: 1.25;
    }
    .stepper-step.active .stepper-name {
      color: #321fdb;
      font-weight: 700;
    }
    .stepper-step.completed .stepper-name {
      color: #10b981;
    }

    /* Mensajes y Chat Moderno */
    .chat-stream-viewport {
      scrollbar-width: thin;
      scrollbar-color: #cbd5e1 #f8fafc;
      overscroll-behavior: contain;
      scroll-behavior: smooth;
    }
    .chat-stream-viewport::-webkit-scrollbar {
      width: 6px;
    }
    .chat-stream-viewport::-webkit-scrollbar-track {
      background: #f8fafc;
      border-radius: 8px;
    }
    .chat-stream-viewport::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 8px;
      transition: background-color 0.2s ease;
    }
    .chat-stream-viewport::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
    .chat-bubble {
      position: relative;
      word-break: break-word;
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .chat-bubble:hover {
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08) !important;
    }
    .chat-textarea:focus {
      background-color: #ffffff !important;
      border-color: #321fdb !important;
      box-shadow: 0 0 0 3px rgba(50, 31, 219, 0.15) !important;
    }
    .chat-scroll-bottom-btn {
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .chat-scroll-bottom-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 10px rgba(0,0,0,0.14) !important;
    }
    .chat-card .btn-group-toggle .btn {
      transition: all 0.15s ease;
      color: #475569;
      border-color: #cbd5e1;
      background-color: #f8fafc;
    }
    .chat-card .btn-group-toggle .btn.active {
      background-color: #321fdb !important;
      color: #ffffff !important;
      border-color: #321fdb !important;
      box-shadow: 0 2px 5px rgba(50, 31, 219, 0.25) !important;
    }
    .timeline-card {
      border-left: 4px solid #cbd5e1;
      background: #f8fafc;
      border-radius: 6px;
      padding: 14px 16px;
      margin-bottom: 14px;
      transition: all 0.2s ease;
    }
    .timeline-card.type-mensaje {
      border-left-color: #321fdb;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-left-width: 4px;
    }
    .timeline-card.type-complemento {
      border-left-color: #8b5cf6;
      background: #faf7ff;
      border: 1px solid #ede9fe;
      border-left-width: 4px;
    }
    .timeline-card.type-ajuste {
      border-left-color: #e55353;
      background: #fffafa;
      border: 1px solid #fee2e2;
      border-left-width: 4px;
    }
    .kind-pill {
      font-size: 0.76rem;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 4px;
      display: inline-block;
    }
    .ticket-card {
      transition: all 0.2s ease;
      border: 1px solid #e2e8f0;
    }
    .ticket-card.is-active {
      border-color: #321fdb !important;
      border-width: 2px !important;
    }
    .card-header-toggle {
      transition: background-color 0.15s ease;
      user-select: none;
    }
    .card-header-toggle:hover {
      background-color: #f8fafc !important;
    }
    .ticket-master-item {
      border: 1px solid #e2e8f0;
      border-left: 4px solid transparent !important;
      transition: all 0.15s ease;
      background: #ffffff;
      margin-bottom: 8px;
      border-radius: 6px !important;
      cursor: pointer;
      display: block;
      text-decoration: none !important;
      padding: 12px 14px;
    }
    .ticket-master-item:hover {
      background: #f8fafc;
      border-color: #cbd5e1;
      text-decoration: none;
    }
    .ticket-master-item.active-item {
      border-left: 4px solid #321fdb !important;
      border-color: #321fdb;
      background: #f0f4ff !important;
    }
    .ticket-master-item.active-item h6 {
      color: #321fdb !important;
    }
    .ticket-master-list {
      max-height: 640px;
      overflow-y: auto;
    }
    .ticket-detail-pane {
      display: none;
    }
    .ticket-detail-pane.active-pane {
      display: block;
    }
  </style>
</head>
<body>

  <div class="container-fluid px-3 px-md-4 px-xl-5 py-3 mb-5" style="max-width: 1440px;">

    <!-- Encabezado Principal Integrado tipo Suite Tecnologica -->
    <header class="hero-header mb-3">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
        <div class="text-center text-md-left mb-2 mb-md-0">
          <div class="hero-badge-brand d-inline-flex align-items-center">
            <?php if (!empty($effective_logo) && file_exists($effective_logo)): ?>
              <img src="<?php echo htmlspecialchars($effective_logo); ?>" style="width:16px;height:16px;border-radius:3px;object-fit:cover;" class="mr-2">
            <?php endif; ?>
            <span><?php echo htmlspecialchars($portal_team_name); ?> &bull; Portal de Solicitudes</span>
          </div>
          <h1 class="mb-1"><?php echo htmlspecialchars($effective_title); ?></h1>
          <p class="hero-subtitle mb-0">
            <?php echo htmlspecialchars($effective_subtitle); ?>
          </p>
        </div>
        <div class="ml-md-4 mt-2 mt-md-0 text-center flex-shrink-0">
          <div class="btn-group p-1 bg-white rounded-pill shadow-sm" style="border: 1px solid rgba(255,255,255,0.25);">
            <a href="./?view=externalreport&tab=solicitud<?php echo $team_query; ?><?php echo !empty($search_code) ? '&ref_code='.urlencode($search_code) : (!empty($ref_code) ? '&ref_code='.urlencode($ref_code) : ''); ?>" class="btn rounded-pill font-weight-bold px-3 py-2 <?php echo ($active_tab === 'solicitud') ? 'btn-primary shadow-sm text-white' : 'btn-light text-muted'; ?>" style="font-size: 0.88rem; text-decoration: none;">
              Registrar Solicitud
            </a>
            <a href="./?view=externalreport&tab=seguimiento<?php echo $team_query; ?><?php echo !empty($search_code) ? '&code='.urlencode($search_code) : (!empty($ref_code) ? '&code='.urlencode($ref_code) : ''); ?>" class="btn rounded-pill font-weight-bold px-3 py-2 <?php echo ($active_tab === 'seguimiento') ? 'btn-primary shadow-sm text-white' : 'btn-light text-muted'; ?>" style="font-size: 0.88rem; text-decoration: none;">
              Consultar Seguimiento
            </a>
          </div>
        </div>
      </div>
    </header>

        <!-- ========================================== -->
        <!-- PESTANA 1: NUEVA SOLICITUD                 -->
        <!-- ========================================== -->
        <?php if($active_tab === "solicitud"): ?>

          <?php if($submitted): ?>
            <div class="alert alert-success shadow-sm p-4 mb-4" role="alert">
              <h4 class="alert-heading font-weight-bold">Solicitud Registrada Exitosamente</h4>
              <p class="mb-2">Tu iniciativa ha sido ingresada con tu Firma Digital / Folio personal:</p>
              <div class="my-3 d-flex align-items-center flex-wrap">
                <span class="badge badge-primary px-4 py-2 font-weight-bold mr-3 shadow-sm" style="font-size: 1.35rem; letter-spacing: 1px;">
                  <?php echo $last_code; ?>
                </span>
                <button type="button" class="btn btn-outline-success font-weight-bold px-3 py-2" onclick="navigator.clipboard.writeText('<?php echo $last_code; ?>'); alert('Firma digital copiada al portapapeles: <?php echo $last_code; ?>');">
                  Copiar Firma
                </button>
              </div>
              <p class="text-muted small mb-3">
                Guarda esta firma. Es tu clave única para consultar en cualquier momento el avance de tu desarrollo, leer respuestas del equipo y reportar cualquier ajuste o falla.
              </p>
              <hr>
              <div class="d-flex justify-content-between align-items-center flex-wrap">
                <a href="./?view=externalreport&tab=seguimiento&code=<?php echo urlencode($last_code); ?><?php echo $team_query; ?>" class="btn btn-primary font-weight-bold px-4 py-2 shadow-sm">
                  Consultar Seguimiento de esta Solicitud
                </a>
                <a href="./?view=externalreport&tab=solicitud<?php echo $team_query; ?>" class="btn btn-light border font-weight-bold text-muted px-3 py-2 mt-2 mt-sm-0">
                  Registrar Otra Solicitud
                </a>
              </div>
            </div>
          <?php endif; ?>

          <?php if($has_ref_ticket && !$submitted): ?>
            <div class="alert alert-info border shadow-sm py-2 px-3 mb-4">
              <span class="small font-weight-bold text-dark">
                Registrando nueva solicitud para: <strong class="text-primary"><?php echo htmlspecialchars($preset_notificador); ?></strong>
              </span>
            </div>
          <?php endif; ?>

          <form method="post" action="./?action=saveticket&opt=add" id="externalTicketForm">
            <input type="hidden" name="return_to" value="./?view=externalreport&submitted=1<?php echo $team_query; ?>">
            <input type="hidden" name="team_id" value="<?php echo $portal_team_id; ?>">
            <input type="hidden" name="kind_id" value="4"> <!-- Tipo Requerimiento -->
            <input type="hidden" name="status_id" value="1"> <!-- Pendiente -->
            <input type="hidden" name="priority_id" value="2"> <!-- Media default -->

            <!-- Fila Superior: Categorización Tecnológica en Grid Horizontal -->
            <div class="card shadow-sm mb-3 bg-white">
              <div class="card-header bg-white py-2 px-3">
                <h6 class="mb-0 font-weight-bold text-dark"><?php echo htmlspecialchars($effective_cards_title); ?></h6>
              </div>
              <div class="card-body p-2 p-md-3">
                <div class="category-5-grid">
                  <?php foreach($effective_categories as $index => $cat): 
                    $isChecked = ($index === 0) ? 'checked' : '';
                    $activeClass = ($index === 0) ? 'active' : '';
                    $catId = intval($cat['category_id'] ?? 6);
                    $catTitle = trim($cat['title'] ?? 'Requerimiento');
                    $catDesc = trim($cat['desc'] ?? '');
                  ?>
                    <label class="category-radio-card <?php echo $activeClass; ?>" for="cat_<?php echo $cat['id']; ?>">
                      <div class="custom-control custom-radio mb-1">
                        <input type="radio" id="cat_<?php echo $cat['id']; ?>" name="category_id" value="<?php echo $catId; ?>" class="custom-control-input category-radio" <?php echo $isChecked; ?> required>
                        <span class="custom-control-label font-weight-bold text-primary" style="font-size: 0.82rem; line-height: 1.25;">
                          <?php echo htmlspecialchars($catTitle); ?>
                        </span>
                      </div>
                      <?php if($catDesc): ?>
                        <div class="small text-muted ml-4 pl-1" style="font-size: 0.72rem; line-height: 1.25;">
                          <?php echo htmlspecialchars($catDesc); ?>
                        </div>
                      <?php endif; ?>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <div class="row">
              <!-- Columna Izquierda: Identificación del Solicitante y Firma Digital -->
              <div class="col-lg-5 col-xl-5 mb-3">
                <div class="card shadow-sm h-100 bg-white">
                  <div class="card-header bg-white py-2 px-3">
                    <h6 class="mb-0 font-weight-bold text-dark">2. <?php echo $has_ref_ticket ? 'Datos del Solicitante' : 'Información del Solicitante'; ?></h6>
                  </div>
                  <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <?php if($has_ref_ticket): ?>
                      <div>
                        <div class="small mb-2">
                          <span class="text-muted font-weight-bold text-uppercase" style="font-size: 0.72rem;">Solicitante:</span>
                          <div class="text-dark font-weight-bold" style="font-size: 0.95rem;"><?php echo htmlspecialchars($preset_notificador); ?></div>
                        </div>
                        <div class="small mb-3">
                          <span class="text-muted font-weight-bold text-uppercase" style="font-size: 0.72rem;">Correo Institucional:</span>
                          <div class="text-dark font-weight-bold" style="font-size: 0.92rem;"><?php echo htmlspecialchars($preset_email); ?></div>
                        </div>
                        <input type="hidden" name="notificador" value="<?php echo htmlspecialchars($preset_notificador); ?>">
                        <input type="hidden" name="email" value="<?php echo htmlspecialchars($preset_email); ?>">
                        <input type="hidden" name="project_id" value="<?php echo $preset_project_id; ?>">
                        <input type="hidden" name="person_id" value="<?php echo $preset_person_id; ?>">
                      </div>

                      <div class="form-group mb-0 pt-3 border-top mt-auto">
                        <label class="font-weight-bold small text-muted text-uppercase">Firma Digital *</label>
                        <input type="text" name="code" id="digitalSignatureInput" class="form-control text-uppercase font-weight-bold" value="<?php echo htmlspecialchars($ref_code); ?>" placeholder="Ingresa tu firma digital" required autocomplete="off" maxlength="40">
                        <small class="text-muted">Tu clave única para consultar el avance y comunicarte.</small>
                      </div>
                    <?php else: ?>
                      <div>
                        <div class="form-group mb-2">
                          <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">Nombre y Puesto *</label>
                          <input type="text" name="notificador" class="form-control form-control-sm" value="<?php echo htmlspecialchars($preset_notificador); ?>" placeholder="Ej. Lic. Mariana Torres - Gerente de Operaciones" required>
                        </div>
                        <div class="form-group mb-2">
                          <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">Correo Institucional *</label>
                          <input type="email" name="email" class="form-control form-control-sm" value="<?php echo htmlspecialchars($preset_email); ?>" placeholder="mariana.torres@psicofarma.com.mx" required>
                        </div>
                        <div class="form-row mb-2">
                          <div class="form-group col-6 mb-0">
                            <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">Área *</label>
                            <select name="project_id" class="form-control form-control-sm" required>
                              <?php foreach($projects as $pr): ?>
                                <option value="<?php echo $pr->id; ?>" <?php echo ($pr->id == $preset_project_id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($pr->name); ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="form-group col-6 mb-0">
                            <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">Sede</label>
                            <select name="person_id" class="form-control form-control-sm">
                              <?php foreach($persons as $pe): ?>
                                <option value="<?php echo $pe->id; ?>" <?php echo ($pe->id == $preset_person_id) ? 'selected' : ''; ?>><?php echo htmlspecialchars(trim($pe->name." ".$pe->lastname)); ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>
                      </div>

                      <div class="form-group mb-0 pt-2 border-top mt-auto">
                        <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">Firma Digital *</label>
                        <input type="text" name="code" id="digitalSignatureInput" class="form-control text-uppercase font-weight-bold" placeholder="Coloca tu número de empleado" required autocomplete="off" maxlength="40">
                        <div id="signatureFeedbackAlert" class="alert alert-info py-2 px-3 mt-1 mb-1 border-0 shadow-sm" style="display: none; background-color: #e0f2fe; color: #0369a1; border-left: 4px solid #0284c7 !important;">
                          <span class="small font-weight-bold" id="signatureFeedbackText"></span>
                        </div>
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Ésta será tu clave para consultar el avance.</small>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <!-- Columna Derecha: Detalle de Requerimiento + Enviar -->
              <div class="col-lg-7 col-xl-7 mb-3">
                <div class="card shadow-sm h-100 bg-white">
                  <div class="card-header bg-white py-2 px-3">
                    <h6 class="mb-0 font-weight-bold text-dark">3. Detalle de la Iniciativa</h6>
                  </div>
                  <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                      <div class="form-group mb-2">
                        <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">Título del Requerimiento *</label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Ej. Agente que reporte métricas semanalmente" required>
                      </div>

                      <div class="form-group mb-3">
                        <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">
                          <?php echo htmlspecialchars($effective_desc_title); ?>
                        </label>
                        <textarea name="description" rows="5" class="form-control form-control-sm" placeholder="<?php echo htmlspecialchars($effective_desc_ph); ?>" required></textarea>
                      </div>

                      <?php if ($custom_field_enabled): ?>
                        <div class="form-group mb-3">
                          <label class="font-weight-bold small text-muted text-uppercase" style="font-size: 0.74rem;">
                            <?php echo htmlspecialchars($custom_field_label); ?>
                          </label>
                          <input type="hidden" name="custom_field_label" value="<?php echo htmlspecialchars($custom_field_label); ?>">
                          <input type="text" name="custom_field_val" class="form-control form-control-sm" placeholder="<?php echo htmlspecialchars($custom_field_placeholder); ?>">
                        </div>
                      <?php endif; ?>
                    </div>

                    <div class="pt-3 border-top mt-auto d-flex flex-column flex-sm-row justify-content-between align-items-center">
                      <div class="text-muted small mb-2 mb-sm-0 mr-sm-2" style="font-size: 0.75rem;">
                        Asegúrate de recordar o anotar tu firma digital.
                      </div>
                      <button type="submit" class="btn btn-primary font-weight-bold px-4 py-2 shadow-sm text-nowrap" id="btnSubmitTicket">
                        Enviar Solicitud de Proyecto
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </form>

        <!-- ========================================== -->
        <!-- PESTAÑA 2: SEGUIMIENTO POR FOLIO           -->
        <!-- ========================================== -->
        <?php else: ?>

          <?php if(!$tracked_ticket): ?>
            <!-- Tarjeta de Búsqueda de Folio (solo cuando no hay ticket cargado) -->
            <div class="card shadow-sm mb-4">
              <div class="card-body p-4">
                <form method="get" action="./" class="form-row align-items-end">
                  <input type="hidden" name="view" value="externalreport">
                  <input type="hidden" name="tab" value="seguimiento">
                  <?php if ($portal_team_id > 0): ?>
                    <input type="hidden" name="team_id" value="<?php echo $portal_team_id; ?>">
                  <?php endif; ?>
                  <div class="col-md-8 col-sm-7 mb-3 mb-sm-0">
                    <label class="small text-muted font-weight-bold text-uppercase mb-1">Firma Digital</label>
                    <div class="input-group">
                      <input type="password" id="trackingCodeInput" name="code" class="form-control form-control-lg font-weight-bold text-uppercase" value="<?php echo htmlspecialchars($search_code); ?>" required autocomplete="off">
                      <div class="input-group-append">
                        <button class="btn btn-outline-secondary" type="button" id="toggleTrackingCodeVisibility" style="border-color: #ced4da;" title="Mostrar u ocultar firma">
                          <svg id="eyeIconOpen" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                          </svg>
                          <svg id="eyeIconClosed" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" style="display:none;">
                            <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486l.708.709z"/>
                            <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829l.822.822zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829z"/>
                            <path d="M3.35 5.47c-.18.16-.353.322-.518.487A13.134 13.134 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7.029 7.029 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12-.708.708z"/>
                          </svg>
                        </button>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-4 col-sm-5">
                    <button type="submit" class="btn btn-primary btn-lg btn-block font-weight-bold shadow-sm">
                      Consultar Avance
                    </button>
                  </div>
                </form>
              </div>
            </div>
          <?php endif; ?>

          <?php if(!$has_searched): ?>
            <!-- Estado inicial sin búsqueda -->
            <div class="card shadow-sm mb-4 border-0 text-center py-5 px-3 bg-white">
              <h4 class="font-weight-bold text-dark mt-2">Consulta el Estado y Avance de tu Iniciativa</h4>
              <p class="text-muted mx-auto mb-0" style="max-width: 550px;">
                Ingresa tu firma digital o folio en el recuadro superior para conocer en qué etapa se encuentra tu solicitud, revisar los mensajes del equipo, agregar información complementaria o reportar cualquier ajuste o falla.
              </p>
            </div>

          <?php elseif(!$tracked_ticket): ?>
            <!-- Folio no encontrado -->
            <div class="alert alert-warning shadow-sm p-4 mb-4" role="alert">
              <h5 class="alert-heading font-weight-bold">No encontramos ninguna solicitud con la firma digital o folio "<?php echo htmlspecialchars($search_code); ?>"</h5>
              <p class="mb-0 text-muted">
                Verifica que la clave esté escrita tal como la guardaste al enviar tu solicitud (ejemplo: <code>MARIANA-2026</code> o <code>TK-2026-001</code>). Si apenas la enviaste, confirma que haya concluido el registro correctamente.
              </p>
            </div>

          <?php else: ?>
            <!-- Detalle de Solicitudes Encontradas -->
            <?php
              // Obtener nombre completo y primer nombre del solicitante
              $raw_notificador = trim($tracked_ticket->notificador);
              $user_full_name  = $raw_notificador;

              if (preg_match('/^(.+?)\s*[-–—\/]\s*(.+)$/u', $raw_notificador, $matches)) {
                  $user_full_name = trim($matches[1]);
              }

              $clean_first_name = preg_replace('/^(Lic\.|Ing\.|Dr\.|Dra\.|C\.P\.|Mtro\.|Mtra\.|Sr\.|Sra\.)\s+/i', '', $user_full_name);
              $clean_first_name = trim($clean_first_name);
              $name_parts       = preg_split('/\s+/', $clean_first_name);
              $first_name       = !empty($name_parts[0]) ? $name_parts[0] : (!empty($user_full_name) ? $user_full_name : 'Usuario');
            ?>

            <!-- Cabecera de Bienvenida y Firma Digital -->
            <div class="card shadow-sm mb-4 bg-white border-0" style="border-left: 4px solid #321fdb !important;">
              <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                  <div>
                    <h4 class="mb-1 font-weight-bold text-dark">
                      Bienvenido: 
                      <span class="d-inline d-lg-none"><?php echo htmlspecialchars($first_name); ?></span>
                      <span class="d-none d-lg-inline"><?php echo htmlspecialchars($user_full_name); ?></span>
                    </h4>
                    <div class="text-muted small font-weight-bold d-flex align-items-center flex-wrap">
                      <span class="d-inline-flex align-items-center">
                        <span>Firma Digital:</span>
                        <span id="signatureBadgeMasked" class="text-primary font-weight-bold font-monospace ml-1" data-real="<?php echo htmlspecialchars($tracked_ticket->code); ?>"><?php echo str_repeat('*', strlen($tracked_ticket->code)); ?></span>
                        <button type="button" id="toggleTicketSignature" class="btn btn-link btn-sm py-0 px-1 text-muted" title="Mostrar u ocultar firma" style="vertical-align: middle;">
                          <svg id="ticketEyeOpen" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                          </svg>
                          <svg id="ticketEyeClosed" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16" style="display:none;">
                            <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486l.708.709z"/>
                            <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829l.822.822zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829z"/>
                            <path d="M3.35 5.47c-.18.16-.353.322-.518.487A13.134 13.134 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7.029 7.029 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12-.708.708z"/>
                          </svg>
                        </button>
                      </span>
                    </div>
                  </div>
                  <div class="mt-2 mt-sm-0">
                    <a href="./?view=externalreport&tab=solicitud&ref_code=<?php echo urlencode($tracked_ticket->code); ?><?php echo $team_query; ?>" class="btn btn-sm btn-outline-primary font-weight-bold rounded-pill px-3 py-1 shadow-sm" title="Registrar otro requerimiento usando mis datos">
                      <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" class="mr-1" viewBox="0 0 16 16">
                        <path d="M8 2a.5.5 0 0 1 .5.5v5h5a.5.5 0 0 1 0 1h-5v5a.5.5 0 0 1-1 0v-5h-5a.5.5 0 0 1 0-1h5v-5A.5.5 0 0 1 8 2z"/>
                      </svg>
                      <span>Nueva Solicitud</span>
                    </a>
                  </div>
                </div>
              </div>
            </div>

            <?php if($submitted): ?>
              <div class="alert alert-success border-0 shadow-sm mb-4" style="background-color: #d1e7dd; color: #0f5132; border-left: 4px solid #198754 !important;">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                  <div>
                    <h6 class="font-weight-bold mb-1">Solicitud Registrada Exitosamente</h6>
                    <span class="small font-weight-bold">
                      Tu iniciativa ha sido ingresada y vinculada a tu firma digital y perfil institucional. Su detalle se muestra desplegado a continuación.
                    </span>
                  </div>
                  <span class="badge badge-success px-3 py-2 font-weight-bold mt-2 mt-sm-0" style="font-size: 0.85rem;">
                    Firma: <?php echo htmlspecialchars($search_code); ?>
                  </span>
                </div>
              </div>
            <?php endif; ?>

            <?php
              // Preprocesar tickets para optimizar consultas y renderizar vistas de escritorio y móvil
              $processed_tickets = array();
              foreach($tracked_tickets as $tk_idx => $tk) {
                $tk_status_id = intval($tk->status_id);
                $tk_step_1 = 'pending';
                $tk_step_2 = 'pending';
                $tk_step_3 = 'pending';
                $tk_step_4 = 'pending';

                $tk_status_label = 'Recibida';
                $tk_status_badge = 'badge-warning text-dark';
                $tk_status_desc = 'Tu solicitud fue recibida correctamente y está programada para su análisis inicial por el equipo de tecnología.';
                $tk_progress = 25;

                if ($tk_status_id == 1) { // Recibida
                    $tk_step_1 = 'active';
                    $tk_progress = 25;
                    $tk_status_label = 'Recibida';
                    $tk_status_badge = 'badge-warning text-dark';
                    $tk_status_desc = 'Tu solicitud fue recibida correctamente y está programada para su análisis inicial por el equipo de tecnología.';
                } else if ($tk_status_id == 2) { // En Desarrollo Activo
                    $tk_step_1 = 'completed';
                    $tk_step_2 = 'active';
                    $tk_status_label = 'En Desarrollo Activo';
                    $tk_status_badge = 'badge-primary text-white';
                    $tk_status_desc = 'El equipo se encuentra trabajando activamente en el diseño, desarrollo o automatización de tu solución.';
                    $tk_progress = 60;
                } else if ($tk_status_id == 5) { // Entregada / En Revisión
                    $tk_step_1 = 'completed';
                    $tk_step_2 = 'completed';
                    $tk_step_3 = 'active';
                    $tk_status_label = 'Entregada / En Revisión';
                    $tk_status_badge = 'badge-info text-white';
                    $tk_status_desc = 'El equipo técnico ha entregado la solución. Por favor revísala y pruébala. Al verificar su correcto funcionamiento, pulsa el botón "Aprobar y Finalizar Proyecto".';
                    $tk_progress = 85;
                } else if ($tk_status_id == 3) { // Finalizada
                    $tk_step_1 = 'completed';
                    $tk_step_2 = 'completed';
                    $tk_step_3 = 'completed';
                    $tk_step_4 = 'completed';
                    $tk_status_label = 'Finalizada';
                    $tk_status_badge = 'badge-success text-white';
                    $tk_status_desc = 'La iniciativa ha sido revisada, aprobada y finalizada con éxito a tu entera satisfacción.';
                    $tk_progress = 100;
                } else if ($tk_status_id == 4) { // Cancelado
                    $tk_status_label = 'Solicitud Cancelada';
                    $tk_status_badge = 'badge-secondary text-white';
                    $tk_status_desc = 'Esta iniciativa fue cancelada o reorientada hacia otro proyecto institucional.';
                    $tk_progress = 0;
                }

                $tk_cat  = $tk->getCategory();
                $tk_proj = $tk->getProject();
                $tk_msgs = MessageData::getAllByTicketId($tk->id);
                $tk_dev  = $tk->getAsigned();

                $is_selected = ($selected_ticket_id > 0) ? ($tk->id == $selected_ticket_id) : ($tk_idx === 0);
                if ($is_selected) {
                    MessageData::markAsReadByAuthorType($tk->id, 'equipo_tech');
                }

                $processed_tickets[] = (object) array(
                    'ticket'        => $tk,
                    'status_id'     => $tk_status_id,
                    'status_label'  => $tk_status_label,
                    'status_badge'  => $tk_status_badge,
                    'status_desc'   => $tk_status_desc,
                    'progress'      => $tk_progress,
                    'step_1'        => $tk_step_1,
                    'step_2'        => $tk_step_2,
                    'step_3'        => $tk_step_3,
                    'step_4'        => $tk_step_4,
                    'category'      => $tk_cat,
                    'project'       => $tk_proj,
                    'dev'           => $tk_dev,
                    'messages'      => $tk_msgs,
                    'collapse_id'   => 'collapseTicket_' . $tk->id,
                    'modal_id'      => 'modalHistorial_' . $tk->id,
                    'pane_id'       => 'paneTicket_' . $tk->id,
                    'is_selected'   => $is_selected
                );
              }

              // Renderizador de Componente de Chat Moderno con CSS Scroll y Bubbles estándar
              function renderModernChatWidget($pt, $contextSuffix = 'desktop') {
                  global $team_query, $portal_team_id;
                  $uniqueStreamId   = 'chatStream_' . $contextSuffix . '_' . $pt->ticket->id;
                  $uniqueAnchorId   = 'chatAnchor_' . $contextSuffix . '_' . $pt->ticket->id;
                  $uniqueCardId     = 'chatCard_' . $contextSuffix . '_' . $pt->ticket->id;
                  $uniqueTextareaId = 'chatTextarea_' . $contextSuffix . '_' . $pt->ticket->id;
                  $totalMsgs        = count($pt->messages);
                  ?>
                  <div class="card chat-card border-0 shadow-sm mt-3" id="<?php echo $uniqueCardId; ?>" style="border-radius: 12px; overflow: hidden; border: 1.5px solid #e2e8f0 !important;">
                    <!-- Encabezado de la Conversación -->
                    <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                      <div class="d-flex align-items-center">
                        <div class="mr-2" style="width: 10px; height: 10px; border-radius: 50%; background-color: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);"></div>
                        <div>
                          <div class="font-weight-bold text-dark" style="font-size: 0.92rem; line-height: 1.2;">
                            Canal de Mensajería con Desarrollo
                          </div>
                          <small class="text-muted" style="font-size: 0.74rem;">
                            <?php if($pt->dev): ?>
                              Especialista asignado: <strong class="text-primary"><?php echo htmlspecialchars($pt->dev->name . " " . $pt->dev->lastname); ?></strong>
                            <?php else: ?>
                              Célula de Desarrollo &bull; Psicofarma Tech
                            <?php endif; ?>
                          </small>
                        </div>
                      </div>
                      <div class="d-flex align-items-center">
                        <span class="badge badge-light border text-muted px-2 py-1 font-weight-bold" style="font-size: 0.74rem;">
                          <?php echo $totalMsgs; ?> <?php echo $totalMsgs == 1 ? 'mensaje' : 'mensajes'; ?>
                        </span>
                      </div>
                    </div>

                    <!-- Feed de Conversación con Contenedor CSS Scroll -->
                    <div class="position-relative">
                      <div class="chat-stream-viewport px-3 py-3" id="<?php echo $uniqueStreamId; ?>" style="background-color: #f8fafc; max-height: 380px; overflow-y: auto; scroll-behavior: smooth; overscroll-behavior: contain;">
                        
                        <div class="text-center my-1 mb-3">
                          <span class="badge badge-light border text-muted font-weight-bold px-3 py-1" style="font-size: 0.7rem; border-radius: 12px; background-color: #f1f5f9;">
                            Inicio del historial de interacción
                          </span>
                        </div>

                        <?php if(empty($pt->messages)): ?>
                          <div class="chat-empty-state text-center py-4 px-3 my-2" style="background-color: #ffffff; border-radius: 10px; border: 1.5px dashed #cbd5e1;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="#94a3b8" class="mb-2" viewBox="0 0 16 16">
                              <path d="M14 1a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H4.414A2 2 0 0 0 3 11.586l-2 2V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12.793a.5.5 0 0 0 .854.353l2.853-2.853A1 1 0 0 1 4.414 12H14a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/>
                              <path d="M5 6a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm4 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm4 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0z"/>
                            </svg>
                            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 0.88rem;">Sin mensajes registrados aún</h6>
                            <p class="text-muted small mb-0" style="font-size: 0.78rem;">
                              Envía tus dudas, notas aclaratorias o solicita estatus directamente a través del formulario inferior.
                            </p>
                          </div>
                        <?php else: ?>
                          <?php foreach($pt->messages as $msg): 
                            $isTech = ($msg->author_type === "equipo_tech");
                            $kindBadgeClass = "badge-light text-muted border";
                            $kindTitle = "Mensaje";
                            if ($msg->kind === "complemento") {
                              $kindBadgeClass = "badge-primary text-white";
                              $kindTitle = "Información Extra";
                            } else if ($msg->kind === "ajuste_falla") {
                              $kindBadgeClass = "badge-danger text-white";
                              $kindTitle = "Ajuste / Falla";
                            }
                          ?>
                            <?php if($isTech): ?>
                              <!-- Mensaje DEV (Izquierda) -->
                              <div class="chat-message-row d-flex justify-content-start mb-3">
                                <div class="chat-avatar dev-avatar flex-shrink-0 mr-2" style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #38bdf8; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.72rem; box-shadow: 0 2px 5px rgba(0,0,0,0.12);">
                                  DEV
                                </div>
                                <div class="chat-bubble dev-bubble p-3" style="max-width: 82%; background-color: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 4px 16px 16px 16px; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);">
                                  <div class="d-flex align-items-center justify-content-between mb-1" style="gap: 8px;">
                                    <div>
                                      <strong class="text-dark" style="font-size: 0.82rem;"><?php echo htmlspecialchars($msg->author_name); ?></strong>
                                      <span class="badge text-white font-weight-bold ml-1" style="font-size: 0.65rem; background-color: #0f172a;">Equipo DEV</span>
                                    </div>
                                    <span class="badge <?php echo $kindBadgeClass; ?> font-weight-bold" style="font-size: 0.65rem;"><?php echo $kindTitle; ?></span>
                                  </div>
                                  <div class="chat-text text-dark" style="font-size: 0.86rem; line-height: 1.5; white-space: pre-line;">
                                    <?php echo htmlspecialchars($msg->message); ?>
                                  </div>
                                  <?php if(!empty($msg->attachment)): ?>
                                    <div class="mt-2 pt-2 border-top">
                                      <a href="<?php echo htmlspecialchars($msg->attachment); ?>" target="_blank" class="btn btn-sm btn-light border text-primary font-weight-bold" style="font-size: 0.74rem;">
                                        Ver archivo de referencia
                                      </a>
                                    </div>
                                  <?php endif; ?>
                                  <div class="text-right mt-1">
                                    <span class="text-muted" style="font-size: 0.68rem;"><?php echo date("d/m/Y H:i", strtotime($msg->created_at)); ?> hrs</span>
                                  </div>
                                </div>
                              </div>
                            <?php else: ?>
                              <!-- Mensaje Solicitante (Derecha) -->
                              <div class="chat-message-row d-flex justify-content-end mb-3">
                                <div class="chat-bubble user-bubble p-3" style="max-width: 82%; background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%); border: 1.5px solid #c7d2fe; border-radius: 16px 4px 16px 16px; box-shadow: 0 2px 6px rgba(79, 70, 229, 0.08); color: #1e1b4b;">
                                  <div class="d-flex align-items-center justify-content-between mb-1" style="gap: 8px;">
                                    <span class="badge <?php echo $kindBadgeClass; ?> font-weight-bold" style="font-size: 0.65rem;"><?php echo $kindTitle; ?></span>
                                    <div>
                                      <span class="badge badge-light border text-primary font-weight-bold mr-1" style="font-size: 0.65rem;">Solicitante</span>
                                      <strong style="color: #312e81; font-size: 0.82rem;"><?php echo htmlspecialchars($msg->author_name); ?></strong>
                                    </div>
                                  </div>
                                  <div class="chat-text" style="font-size: 0.86rem; line-height: 1.5; white-space: pre-line; color: #1e1b4b;">
                                    <?php echo htmlspecialchars($msg->message); ?>
                                  </div>
                                  <?php if(!empty($msg->attachment)): ?>
                                    <div class="mt-2 pt-2 border-top">
                                      <a href="<?php echo htmlspecialchars($msg->attachment); ?>" target="_blank" class="btn btn-sm btn-light border text-primary font-weight-bold" style="font-size: 0.74rem;">
                                        Ver archivo adjunto
                                      </a>
                                    </div>
                                  <?php endif; ?>
                                  <div class="d-flex align-items-center justify-content-end mt-1" style="gap: 4px;">
                                    <span class="text-muted" style="font-size: 0.68rem;"><?php echo date("d/m/Y H:i", strtotime($msg->created_at)); ?> hrs</span>
                                    <?php if (!empty($msg->is_read) && $msg->is_read == 1): ?>
                                      <span title="Leído por el equipo de desarrollo" class="d-inline-flex align-items-center ml-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="#2563eb" viewBox="0 0 16 16">
                                          <path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.208 7-.896-.897.707-.707.543.543 6.646-6.647a.5.5 0 0 1 .708.708l-7 7a.5.5 0 0 1-.708 0z"/>
                                        </svg>
                                      </span>
                                    <?php else: ?>
                                      <span title="Enviado (pendiente de lectura por el desarrollador)" class="d-inline-flex align-items-center ml-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="#94a3b8" viewBox="0 0 16 16">
                                          <path d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z"/>
                                        </svg>
                                      </span>
                                    <?php endif; ?>
                                  </div>
                                </div>
                                <div class="chat-avatar user-avatar flex-shrink-0 ml-2" style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.72rem; box-shadow: 0 2px 5px rgba(79, 70, 229, 0.25);">
                                  TU
                                </div>
                              </div>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        <?php endif; ?>

                        <div class="chat-bottom-anchor" id="<?php echo $uniqueAnchorId; ?>"></div>
                      </div>

                      <!-- Boton Flotante CSS Scroll al Final -->
                      <button type="button" class="btn btn-sm btn-white border shadow chat-scroll-bottom-btn" data-target="#<?php echo $uniqueStreamId; ?>" style="position: absolute; bottom: 12px; right: 16px; border-radius: 20px; font-size: 0.72rem; font-weight: 700; color: #4338ca; display: none; z-index: 5; background: #ffffff; padding: 4px 12px; box-shadow: 0 3px 8px rgba(0,0,0,0.12) !important;">
                        Desplazar al final &darr;
                      </button>
                    </div>

                    <!-- Barra de Envio de Mensajes (Sin adjuntos) -->
                    <div class="card-footer bg-white p-3 border-top">
                      <form method="post" action="./?action=saveticket&opt=addmessage" class="chat-composer-form">
                        <input type="hidden" name="code" value="<?php echo htmlspecialchars($pt->ticket->code); ?>">
                        <input type="hidden" name="ticket_id" value="<?php echo $pt->ticket->id; ?>">
                        <input type="hidden" name="team_id" value="<?php echo $portal_team_id; ?>">
                        <input type="hidden" name="author_name" value="<?php echo htmlspecialchars($pt->ticket->notificador); ?>">
                        <input type="hidden" name="author_type" value="solicitante">
                        <input type="hidden" name="return_to" value="./?view=externalreport&tab=seguimiento&code=<?php echo urlencode($pt->ticket->code); ?>&ticket_id=<?php echo $pt->ticket->id; ?><?php echo $team_query; ?>#<?php echo $uniqueCardId; ?>">

                        <input type="hidden" name="kind" value="mensaje">

                        <!-- Campo de Mensaje y Botón de Envío -->
                        <div class="d-flex align-items-end" style="gap: 8px;">
                          <div class="flex-grow-1">
                            <textarea name="message" id="<?php echo $uniqueTextareaId; ?>" rows="2" class="form-control form-control-sm chat-textarea" placeholder="Escribe un mensaje para el equipo de desarrollo... (Enter para enviar)" required style="border-radius: 10px; resize: none; font-size: 0.86rem; border: 1.5px solid #cbd5e1; background-color: #f8fafc; line-height: 1.45;"></textarea>
                          </div>
                          <div>
                            <button type="submit" class="btn btn-primary font-weight-bold px-3 py-2 shadow-sm d-flex align-items-center justify-content-center" style="border-radius: 10px; font-size: 0.84rem; height: 56px; background-color: #321fdb; border-color: #321fdb; min-width: 95px;">
                              <span class="mr-1 d-none d-sm-inline">Enviar</span>
                              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M15.854.146a.5.5 0 0 1 .11.54l-5.8 14.5a.5.5 0 0 1-.928-.008L6.87 9.87l-5.308-2.366a.5.5 0 0 1-.008-.928L15.314.036a.5.5 0 0 1 .54.11zM6.636 10.07l2.761 4.338L14.13 2.576 6.636 10.07zm-1.06-.525L13.424 1.87 1.592 6.603l4.338 2.761z"/>
                              </svg>
                            </button>
                          </div>
                        </div>
                      </form>
                    </div>
                  </div>
                  <?php
              }
            ?>

            <!-- ==================================================== -->
            <!-- VISTA ESCRITORIO (>= 992px): MASTER-DETAIL INTEGRADO -->
            <!-- ==================================================== -->
            <div class="d-none d-lg-block mb-4">
              <div class="row">
                <!-- Columna Izquierda: Master List de Solicitudes -->
                <div class="col-lg-4 col-xl-4">
                  <div class="card shadow-sm border-0 mb-3 bg-white">
                    <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                      <span class="small font-weight-bold text-uppercase text-muted">Mis Solicitudes</span>
                      <span class="badge badge-primary px-2 py-1 font-weight-bold"><?php echo count($processed_tickets); ?></span>
                    </div>
                    <div class="card-body p-2 ticket-master-list">
                      <?php foreach($processed_tickets as $pt): ?>
                        <a href="#<?php echo $pt->pane_id; ?>" class="ticket-master-item <?php echo $pt->is_selected ? 'active-item' : ''; ?>" data-target="#<?php echo $pt->pane_id; ?>" data-id="<?php echo $pt->ticket->id; ?>" data-area="<?php echo htmlspecialchars($pt->project ? $pt->project->name : ''); ?>">
                          <div class="d-flex justify-content-between align-items-start mb-1">
                            <h6 class="font-weight-bold text-dark mb-0 text-truncate mr-2" style="font-size: 0.95rem; max-width: 76%;" title="<?php echo htmlspecialchars($pt->ticket->title); ?>">
                              <?php echo htmlspecialchars($pt->ticket->title); ?>
                            </h6>
                            <span class="badge <?php echo $pt->status_badge; ?> font-weight-bold" style="font-size: 0.68rem;"><?php echo $pt->status_label; ?></span>
                          </div>
                          <div class="small text-muted mb-2 text-truncate" style="font-size: 0.78rem;">
                            <?php echo htmlspecialchars(explode(':', $pt->category ? $pt->category->name : '')[0]); ?> &bull; <?php echo date("d/m/Y", strtotime($pt->ticket->created_at)); ?>
                          </div>
                          <div class="d-flex align-items-center justify-content-between">
                            <div class="progress flex-grow-1 mr-2" style="height: 5px;">
                              <div class="progress-bar bg-success" style="width: <?php echo $pt->progress; ?>%;"></div>
                            </div>
                            <span class="small text-muted font-weight-bold" style="font-size: 0.72rem;"><?php echo $pt->progress; ?>%</span>
                            <?php if(count($pt->messages) > 0): ?>
                              <span class="badge badge-info text-white ml-2 px-2 py-0" style="font-size: 0.7rem; border-radius: 10px;">
                                <?php echo count($pt->messages); ?> msgs
                              </span>
                            <?php endif; ?>
                          </div>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>

                <!-- Columna Derecha: Detail Pane de la Solicitud Seleccionada -->
                <div class="col-lg-8 col-xl-8">
                  <?php foreach($processed_tickets as $pt): ?>
                    <div class="ticket-detail-pane card shadow-sm border-0 bg-white mb-3 <?php echo $pt->is_selected ? 'active-pane' : ''; ?>" id="<?php echo $pt->pane_id; ?>" style="<?php echo $pt->is_selected ? 'display: block;' : 'display: none;'; ?>">
                      <div class="card-body p-4">
                        <!-- Título y Estatus -->
                        <div class="d-flex justify-content-between align-items-start flex-wrap border-bottom pb-3 mb-3">
                          <div class="mr-3 mb-2 mb-md-0" style="max-width: 75%;">
                            <h4 class="font-weight-bold text-dark mb-1" style="line-height: 1.3;">
                              <?php echo htmlspecialchars($pt->ticket->title); ?>
                            </h4>
                            <div class="d-flex align-items-center flex-wrap">
                              <span class="badge <?php echo $pt->status_badge; ?> font-weight-bold mr-2" style="font-size: 0.82rem;"><?php echo $pt->status_label; ?></span>
                              <?php if($pt->dev): ?>
                                <span class="badge badge-light border text-primary font-weight-bold mr-2" style="font-size: 0.78rem;">
                                  Especialista: <?php echo htmlspecialchars($pt->dev->name . " " . $pt->dev->lastname); ?>
                                </span>
                              <?php endif; ?>
                              <small class="text-muted font-weight-bold">
                                <?php echo htmlspecialchars(explode(':', $pt->category ? $pt->category->name : '')[0]); ?> &bull; 
                                <?php echo htmlspecialchars($pt->project ? $pt->project->name : ''); ?> &bull; 
                                Registrada: <?php echo date("d/m/Y H:i", strtotime($pt->ticket->created_at)); ?> hrs
                              </small>
                            </div>
                          </div>
                          <div class="text-right">
                            <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold d-inline-flex align-items-center" data-toggle="modal" data-target="#<?php echo $pt->modal_id; ?>" style="border-radius: 20px; padding: 6px 16px; font-size: 0.85rem;">
                              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" class="mr-1" viewBox="0 0 16 16">
                                <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
                                <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
                              </svg>
                              <span>Historial de Reportes</span>
                              <?php if(count($pt->messages) > 0): ?>
                                <span class="badge badge-primary text-white ml-2 font-weight-bold" style="border-radius: 10px; padding: 2px 7px; font-size: 0.75rem;"><?php echo count($pt->messages); ?></span>
                              <?php endif; ?>
                            </button>
                          </div>
                        </div>

                        <!-- Descripción del Proceso (Primero) -->
                        <div class="p-3 bg-light rounded mb-3">
                          <small class="text-muted text-uppercase font-weight-bold d-block mb-1">Descripción del Proceso:</small>
                          <p class="mb-0 text-dark small" style="white-space: pre-line;"><?php echo htmlspecialchars($pt->ticket->description); ?></p>
                        </div>

                        <!-- Stepper y Avance -->
                        <div class="mb-3">
                          <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted font-weight-bold text-uppercase">Avance de la Solicitud:</span>
                            <span class="small font-weight-bold text-primary"><?php echo $pt->progress; ?>%</span>
                          </div>
                          <div class="progress mb-2" style="height: 7px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pt->progress; ?>%;"></div>
                          </div>

                          <div class="stepper-box mb-3">
                            <div class="stepper-step <?php echo $pt->step_1; ?>">
                              <div class="stepper-icon">1</div>
                              <div class="stepper-name">Recibida</div>
                            </div>
                            <div class="stepper-step <?php echo $pt->step_2; ?>">
                              <div class="stepper-icon">2</div>
                              <div class="stepper-name">En Desarrollo</div>
                            </div>
                            <div class="stepper-step <?php echo $pt->step_3; ?>">
                              <div class="stepper-icon">3</div>
                              <div class="stepper-name">En Revisión</div>
                            </div>
                            <div class="stepper-step <?php echo $pt->step_4; ?>">
                              <div class="stepper-icon">4</div>
                              <div class="stepper-name">Finalizada</div>
                            </div>
                          </div>

                        <!-- Panel de Conformidad y Cierre por el Usuario cuando la solución está Entregada/En Revisión -->
                        <?php if ($pt->ticket->status_id == 5): ?>
                          <div class="card border-0 mb-3 shadow-sm" style="background: linear-gradient(135deg, #f5f3ff 0%, #ecfdf5 100%); border-left: 5px solid #10b981 !important; border-radius: 8px;">
                            <div class="card-body p-3">
                              <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
                                <div style="max-width: 68%;">
                                  <h6 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 0.95rem;">
                                    Solución lista para tu validación y visto bueno
                                  </h6>
                                  <p class="small mb-0" style="color: #475569; line-height: 1.45;">
                                    El equipo técnico ha entregado el desarrollo. Por favor revísalo y pruébalo. Si opera conforme a tu requerimiento, confirma la recepción para dar por finalizada la iniciativa.
                                  </p>
                                </div>
                                <div>
                                  <form method="post" action="./?action=saveticket&opt=userfinish" onsubmit="return confirm('¿Confirmas que has revisado la solución y funciona a tu entera satisfacción para finalizar el proyecto?');">
                                    <input type="hidden" name="id" value="<?php echo $pt->ticket->id; ?>">
                                    <input type="hidden" name="code" value="<?php echo htmlspecialchars($pt->ticket->code); ?>">
                                    <input type="hidden" name="team_id" value="<?php echo $portal_team_id; ?>">
                                    <input type="hidden" name="author_name" value="<?php echo htmlspecialchars($pt->ticket->notificador); ?>">
                                    <input type="hidden" name="return_to" value="./?view=externalreport&tab=seguimiento&code=<?php echo urlencode($pt->ticket->code); ?>&ticket_id=<?php echo $pt->ticket->id; ?><?php echo $team_query; ?>&approved=1">
                                    <button type="submit" class="btn btn-success font-weight-bold py-2 px-3 shadow-sm" style="border-radius: 20px; font-size: 0.85rem; background-color: #10b981; border-color: #10b981;">
                                      Aprobar y Finalizar Proyecto
                                    </button>
                                  </form>
                                </div>
                              </div>
                            </div>
                          </div>
                        <?php endif; ?>

                        <?php if ($pt->ticket->status_id == 3): ?>
                          <div class="alert alert-success border-0 py-2 px-3 mb-3 d-flex align-items-center justify-content-between" style="background-color: #ecfdf5; color: #047857; border-left: 4px solid #10b981 !important; border-radius: 6px;">
                            <span class="small font-weight-bold">
                              Proyecto Aprobado y Finalizado por el Solicitante
                            </span>
                            <span class="badge badge-success px-2 py-1" style="font-size: 0.72rem;">Concluido 100%</span>
                          </div>
                        <?php endif; ?>

                          <div class="alert alert-light border py-2 px-3 mb-3">
                            <span class="text-dark small font-weight-bold"><?php echo $pt->status_desc; ?></span>
                          </div>
                        </div>

                        <!-- Conversación y Mensajería Directa con el Desarrollador -->
                        <?php renderModernChatWidget($pt, 'desktop'); ?>

                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <!-- ==================================================== -->
            <!-- VISTA MÓVIL (< 992px): ACORDEÓN DESPLEGABLE FLUIDO  -->
            <!-- ==================================================== -->
            <div id="accordionTickets" class="d-block d-lg-none mb-4">
              <?php foreach($processed_tickets as $pt): 
                $isOpenMobile = ($selected_ticket_id > 0) ? ($pt->ticket->id == $selected_ticket_id) : false;
              ?>
                <div class="card shadow-sm mb-3 ticket-card <?php echo $isOpenMobile ? 'border-primary is-active' : ''; ?>" style="border-radius: 8px; <?php echo $isOpenMobile ? 'border-width: 2px !important;' : ''; ?>">
                  <!-- Encabezado de la Card Móvil -->
                  <div class="card-header bg-white py-3 card-header-toggle" data-id="<?php echo $pt->ticket->id; ?>" style="cursor: pointer;" aria-expanded="<?php echo $isOpenMobile ? 'true' : 'false'; ?>">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                      <div class="mr-3 mb-2 mb-md-0" style="max-width: 68%;">
                        <h5 class="font-weight-bold text-dark mb-1" style="font-size: 1.15rem; line-height: 1.3;">
                          <?php echo htmlspecialchars($pt->ticket->title); ?>
                        </h5>
                        <div class="d-flex align-items-center mb-1 flex-wrap">
                          <span class="badge <?php echo $pt->status_badge; ?> font-weight-bold mr-2" style="font-size: 0.8rem;"><?php echo $pt->status_label; ?></span>
                          <?php if(count($pt->messages) > 0): ?>
                            <span class="badge badge-info text-white font-weight-bold small mr-2">
                              <?php echo count($pt->messages); ?> mensajes
                            </span>
                          <?php endif; ?>
                        </div>
                        <small class="text-muted font-weight-bold d-block">
                          <?php echo htmlspecialchars(explode(':', $pt->category ? $pt->category->name : '')[0]); ?> &bull; 
                          <?php echo htmlspecialchars($pt->project ? $pt->project->name : ''); ?> &bull; 
                          Registrada: <?php echo date("d/m/Y H:i", strtotime($pt->ticket->created_at)); ?> hrs
                        </small>
                      </div>
                      <div class="text-right d-flex align-items-center">
                        <div class="mr-3 d-none d-sm-block text-right" style="min-width: 110px;">
                          <div class="progress mb-1" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $pt->progress; ?>%;"></div>
                          </div>
                          <small class="text-muted font-weight-bold">Avance: <strong><?php echo $pt->progress; ?>%</strong></small>
                        </div>
                        <button type="button" class="btn btn-sm btn-toggle-ticket font-weight-bold px-3 py-1 shadow-sm <?php echo $isOpenMobile ? 'btn-primary text-white' : 'btn-outline-primary'; ?>" style="border-radius: 20px; font-size: 0.85rem;">
                          <?php echo $isOpenMobile ? 'Contraer ▲' : 'Ver Seguimiento ▼'; ?>
                        </button>
                      </div>
                    </div>
                  </div>

                  <!-- Contenido Desplegable Móvil -->
                  <div id="<?php echo $pt->collapse_id; ?>" class="collapse <?php echo $isOpenMobile ? 'show' : ''; ?>" data-parent="#accordionTickets">
                    <div class="card-body border-top bg-white p-4">
                      
                      <!-- Descripción del Proceso (Primero) -->
                      <div class="p-3 bg-light rounded mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block mb-1">Descripción del Proceso:</small>
                        <p class="mb-0 text-dark small" style="white-space: pre-line;"><?php echo htmlspecialchars($pt->ticket->description); ?></p>
                      </div>

                      <!-- Botón Historial de Reportes (Abajo de la Descripción) -->
                      <div class="mb-4">
                        <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold d-inline-flex align-items-center" data-toggle="modal" data-target="#<?php echo $pt->modal_id; ?>" style="border-radius: 20px; padding: 5px 16px; font-size: 0.85rem;">
                          <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" class="mr-1" viewBox="0 0 16 16">
                            <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
                            <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
                          </svg>
                          <span>Historial de Reportes</span>
                          <?php if(count($pt->messages) > 0): ?>
                            <span class="badge badge-primary text-white ml-2 font-weight-bold" style="border-radius: 10px; padding: 2px 7px; font-size: 0.75rem;"><?php echo count($pt->messages); ?></span>
                          <?php endif; ?>
                        </button>
                      </div>

                      <!-- Barra de Progreso y Stepper -->
                      <label class="small text-muted font-weight-bold text-uppercase mb-2">Avance de la Solicitud:</label>
                      <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pt->progress; ?>%;"></div>
                      </div>

                      <div class="stepper-box mb-4">
                        <div class="stepper-step <?php echo $pt->step_1; ?>">
                          <div class="stepper-icon">1</div>
                          <div class="stepper-name">Recibida</div>
                        </div>
                        <div class="stepper-step <?php echo $pt->step_2; ?>">
                          <div class="stepper-icon">2</div>
                          <div class="stepper-name">En Desarrollo</div>
                        </div>
                        <div class="stepper-step <?php echo $pt->step_3; ?>">
                          <div class="stepper-icon">3</div>
                          <div class="stepper-name">En Revisión</div>
                        </div>
                        <div class="stepper-step <?php echo $pt->step_4; ?>">
                          <div class="stepper-icon">4</div>
                          <div class="stepper-name">Finalizada</div>
                        </div>
                      </div>

                      <!-- Panel de Conformidad y Cierre por el Usuario cuando la solución está Entregada/En Revisión (Móvil) -->
                      <?php if ($pt->ticket->status_id == 5): ?>
                        <div class="card border-0 mb-3 shadow-sm" style="background: linear-gradient(135deg, #f5f3ff 0%, #ecfdf5 100%); border-left: 5px solid #10b981 !important; border-radius: 8px;">
                          <div class="card-body p-3">
                            <h6 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 0.95rem;">
                              Solución lista para tu validación y visto bueno
                            </h6>
                            <p class="small mb-2" style="color: #475569; line-height: 1.45;">
                              El equipo técnico ha entregado el desarrollo. Por favor revísalo y pruébalo. Si opera conforme a tu requerimiento, confirma la recepción para dar por finalizada la iniciativa.
                            </p>
                            <form method="post" action="./?action=saveticket&opt=userfinish" onsubmit="return confirm('¿Confirmas que has revisado la solución y funciona a tu entera satisfacción para finalizar el proyecto?');">
                              <input type="hidden" name="id" value="<?php echo $pt->ticket->id; ?>">
                              <input type="hidden" name="code" value="<?php echo htmlspecialchars($pt->ticket->code); ?>">
                              <input type="hidden" name="team_id" value="<?php echo $portal_team_id; ?>">
                              <input type="hidden" name="author_name" value="<?php echo htmlspecialchars($pt->ticket->notificador); ?>">
                              <input type="hidden" name="return_to" value="./?view=externalreport&tab=seguimiento&code=<?php echo urlencode($pt->ticket->code); ?>&ticket_id=<?php echo $pt->ticket->id; ?><?php echo $team_query; ?>&approved=1">
                              <button type="submit" class="btn btn-success font-weight-bold py-2 px-3 btn-block shadow-sm" style="border-radius: 20px; font-size: 0.85rem; background-color: #10b981; border-color: #10b981;">
                                Aprobar y Finalizar Proyecto
                              </button>
                            </form>
                          </div>
                        </div>
                      <?php endif; ?>

                      <!-- Explicación amigable del estatus -->
                      <div class="alert alert-light border mb-4">
                        <span class="text-dark small font-weight-bold"><?php echo $pt->status_desc; ?></span>
                      </div>

                      <!-- Conversación y Mensajería Directa con el Desarrollador (Móvil) -->
                      <?php renderModernChatWidget($pt, 'mobile'); ?>

                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- ==================================================== -->
            <!-- MODALES DE HISTORIAL (COMPARTIDOS ESCRITORIO/MÓVIL)  -->
            <!-- ==================================================== -->
            <?php foreach($processed_tickets as $pt): ?>
              <div class="modal fade" id="<?php echo $pt->modal_id; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered" role="document">
                  <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                      <div>
                        <h5 class="modal-title font-weight-bold text-dark mb-0">
                          Historial de Reportes
                        </h5>
                        <small class="text-muted"><?php echo htmlspecialchars($pt->ticket->title); ?></small>
                      </div>
                      <div class="d-flex align-items-center">
                        <span class="badge badge-light border text-muted font-weight-bold mr-2"><?php echo count($pt->messages); ?> registros</span>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                          <span aria-hidden="true">&times;</span>
                        </button>
                      </div>
                    </div>
                    <div class="modal-body p-3 bg-light">
                      <div class="chat-stream-viewport px-3 py-3" style="background-color: #f8fafc; max-height: 520px; overflow-y: auto; scroll-behavior: smooth; border-radius: 8px;">
                        <?php if(empty($pt->messages)): ?>
                          <div class="text-center py-5 text-muted bg-white rounded p-4 border">
                            <p class="mb-0 font-weight-bold">Aún no hay mensajes ni reportes registrados en esta solicitud.</p>
                            <small class="text-muted d-block mt-1">Si deseas agregar información o reportar algún detalle, utiliza el canal disponible en la pantalla principal.</small>
                          </div>
                        <?php else: ?>
                          <?php foreach($pt->messages as $msg): 
                            $isTech = ($msg->author_type === "equipo_tech");
                            $kindBadgeClass = "badge-light text-muted border";
                            $kindTitle = "Mensaje";
                            if ($msg->kind === "complemento") {
                              $kindBadgeClass = "badge-primary text-white";
                              $kindTitle = "Información Extra";
                            } else if ($msg->kind === "ajuste_falla") {
                              $kindBadgeClass = "badge-danger text-white";
                              $kindTitle = "Ajuste / Falla";
                            }
                          ?>
                            <?php if($isTech): ?>
                              <div class="chat-message-row d-flex justify-content-start mb-3">
                                <div class="chat-avatar dev-avatar flex-shrink-0 mr-2" style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #38bdf8; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.72rem; box-shadow: 0 2px 5px rgba(0,0,0,0.12);">
                                  DEV
                                </div>
                                <div class="chat-bubble dev-bubble p-3" style="max-width: 82%; background-color: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 4px 16px 16px 16px; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);">
                                  <div class="d-flex align-items-center justify-content-between mb-1" style="gap: 8px;">
                                    <div>
                                      <strong class="text-dark" style="font-size: 0.82rem;"><?php echo htmlspecialchars($msg->author_name); ?></strong>
                                      <span class="badge text-white font-weight-bold ml-1" style="font-size: 0.65rem; background-color: #0f172a;">Equipo DEV</span>
                                    </div>
                                    <span class="badge <?php echo $kindBadgeClass; ?> font-weight-bold" style="font-size: 0.65rem;"><?php echo $kindTitle; ?></span>
                                  </div>
                                  <div class="chat-text text-dark" style="font-size: 0.86rem; line-height: 1.5; white-space: pre-line;">
                                    <?php echo htmlspecialchars($msg->message); ?>
                                  </div>
                                  <?php if(!empty($msg->attachment)): ?>
                                    <div class="mt-2 pt-2 border-top">
                                      <a href="<?php echo htmlspecialchars($msg->attachment); ?>" target="_blank" class="btn btn-sm btn-light border text-primary font-weight-bold" style="font-size: 0.74rem;">
                                        Ver archivo de referencia
                                      </a>
                                    </div>
                                  <?php endif; ?>
                                  <div class="text-right mt-1">
                                    <span class="text-muted" style="font-size: 0.68rem;"><?php echo date("d/m/Y H:i", strtotime($msg->created_at)); ?> hrs</span>
                                  </div>
                                </div>
                              </div>
                            <?php else: ?>
                              <div class="chat-message-row d-flex justify-content-end mb-3">
                                <div class="chat-bubble user-bubble p-3" style="max-width: 82%; background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%); border: 1.5px solid #c7d2fe; border-radius: 16px 4px 16px 16px; box-shadow: 0 2px 6px rgba(79, 70, 229, 0.08); color: #1e1b4b;">
                                  <div class="d-flex align-items-center justify-content-between mb-1" style="gap: 8px;">
                                    <span class="badge <?php echo $kindBadgeClass; ?> font-weight-bold" style="font-size: 0.65rem;"><?php echo $kindTitle; ?></span>
                                    <div>
                                      <span class="badge badge-light border text-primary font-weight-bold mr-1" style="font-size: 0.65rem;">Solicitante</span>
                                      <strong style="color: #312e81; font-size: 0.82rem;"><?php echo htmlspecialchars($msg->author_name); ?></strong>
                                    </div>
                                  </div>
                                  <div class="chat-text" style="font-size: 0.86rem; line-height: 1.5; white-space: pre-line; color: #1e1b4b;">
                                    <?php echo htmlspecialchars($msg->message); ?>
                                  </div>
                                  <?php if(!empty($msg->attachment)): ?>
                                    <div class="mt-2 pt-2 border-top">
                                      <a href="<?php echo htmlspecialchars($msg->attachment); ?>" target="_blank" class="btn btn-sm btn-light border text-primary font-weight-bold" style="font-size: 0.74rem;">
                                        Ver archivo adjunto
                                      </a>
                                    </div>
                                  <?php endif; ?>
                                  <div class="d-flex align-items-center justify-content-end mt-1" style="gap: 4px;">
                                    <span class="text-muted" style="font-size: 0.68rem;"><?php echo date("d/m/Y H:i", strtotime($msg->created_at)); ?> hrs</span>
                                    <?php if (!empty($msg->is_read) && $msg->is_read == 1): ?>
                                      <span title="Leído por el equipo de desarrollo" class="d-inline-flex align-items-center ml-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="#2563eb" viewBox="0 0 16 16">
                                          <path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.208 7-.896-.897.707-.707.543.543 6.646-6.647a.5.5 0 0 1 .708.708l-7 7a.5.5 0 0 1-.708 0z"/>
                                        </svg>
                                      </span>
                                    <?php else: ?>
                                      <span title="Enviado (pendiente de lectura por el desarrollador)" class="d-inline-flex align-items-center ml-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="#94a3b8" viewBox="0 0 16 16">
                                          <path d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z"/>
                                        </svg>
                                      </span>
                                    <?php endif; ?>
                                  </div>
                                </div>
                                <div class="chat-avatar user-avatar flex-shrink-0 ml-2" style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.72rem; box-shadow: 0 2px 5px rgba(79, 70, 229, 0.25);">
                                  TU
                                </div>
                              </div>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </div>
                    </div>
                    <div class="modal-footer bg-white border-top py-2">
                      <button type="button" class="btn btn-secondary font-weight-bold px-4" data-dismiss="modal">
                        Cerrar
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>

            <!-- Banner Invitación a Nueva Solicitud -->
            <div class="card shadow-sm border-0 mb-4 bg-white" style="border-left: 4px solid #321fdb !important;">
              <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap">
                <div>
                  <h6 class="mb-1 font-weight-bold text-dark">¿Tienes otra necesidad o idea tecnológica para tu área?</h6>
                  <small class="text-muted">Puedes registrar una nueva iniciativa conservando tus datos de solicitante.</small>
                </div>
                <div class="mt-2 mt-sm-0">
                  <a href="./?view=externalreport&tab=solicitud&ref_code=<?php echo urlencode($tracked_ticket->code); ?>" class="btn btn-outline-primary font-weight-bold px-3 py-2 shadow-sm rounded-pill" style="font-size: 0.9rem;">
                    Registrar Nueva Solicitud
                  </a>
                </div>
              </div>
            </div>

          <?php endif; ?>

        <?php endif; ?>

  </div>

  <script>
    $(document).ready(function() {
      $('.category-radio').on('change', function() {
        $('.category-radio-card').removeClass('active');
        $(this).closest('.category-radio-card').addClass('active');
      });

      $('#messageKindSelect').on('change', function() {
        var val = $(this).val();
        var placeholder = "Escribe aquí tu duda, aclaración o mensaje...";
        var label = "Mensaje / Detalle *:";
        if (val === "complemento") {
          label = "Información Complementaria *:";
          placeholder = "Describe los nuevos datos, especificaciones o formatos que estás agregando a tu solicitud original...";
        } else if (val === "ajuste_falla") {
          label = "Descripción del Ajuste o Detalle a Corregir *:";
          placeholder = "Describe qué detalle encontraste, qué pasos realizaste y qué esperabas que sucediera...";
        }
        $('#messageTextLabel').text(label);
        $('#messageTextarea').attr('placeholder', placeholder);
      });

      // Formato y saneamiento de Firma Digital
      function sanitizeSignature(val) {
        return val.toUpperCase().replace(/\s+/g, '-').replace(/[^A-Z0-9_-]/g, '');
      }

      var checkSigTimer = null;
      $('#digitalSignatureInput').on('input', function() {
        var clean = sanitizeSignature($(this).val());
        $(this).val(clean);
        clearTimeout(checkSigTimer);
        if (clean.length >= 3) {
          checkSigTimer = setTimeout(function() {
            $.getJSON('./?action=saveticket&opt=checkcode&code=' + encodeURIComponent(clean) + '<?php echo ($portal_team_id > 0 ? "&team_id=".$portal_team_id : ""); ?>', function(data) {
              if (data && data.exists) {
                $('#signatureFeedbackAlert').slideDown(150);
                $('#signatureFeedbackText').text('Firma existente reconocida: Esta solicitud se vinculará automáticamente a ' + data.notificador + ' (' + data.email + ') y se sumará a su seguimiento.');
              } else {
                $('#signatureFeedbackAlert').slideUp(150);
              }
            });
          }, 300);
        } else {
          $('#signatureFeedbackAlert').slideUp(150);
        }
      });

      // Validación previa al envío
      $('#externalTicketForm').on('submit', function(e) {
        var sig = $.trim($('#digitalSignatureInput').val());

        if (!sig || sig.length < 3) {
          e.preventDefault();
          alert('Por favor ingresa tu firma para enviar nueva solicitud (mínimo 3 caracteres).');
          $('#digitalSignatureInput').focus();
          return false;
        }
      });

      // Alternar visibilidad de Firma Digital en el buscador de seguimiento
      $('#toggleTrackingCodeVisibility').on('click', function() {
        var input = $('#trackingCodeInput');
        var isPass = input.attr('type') === 'password';
        if (isPass) {
          input.attr('type', 'text');
          $('#eyeIconOpen').hide();
          $('#eyeIconClosed').show();
        } else {
          input.attr('type', 'password');
          $('#eyeIconOpen').show();
          $('#eyeIconClosed').hide();
        }
      });

      // Alternar visibilidad de Firma Digital en el detalle de la solicitud
      $('#toggleTicketSignature').on('click', function() {
        var span = $('#signatureBadgeMasked');
        var realCode = span.attr('data-real');
        var isMasked = span.text().indexOf('*') !== -1;
        if (isMasked) {
          span.text(realCode);
          $('#ticketEyeOpen').hide();
          $('#ticketEyeClosed').show();
        } else {
          span.text('*'.repeat(realCode ? realCode.length : 6));
          $('#ticketEyeOpen').show();
          $('#ticketEyeClosed').hide();
        }
      });

      // Seleccion interactiva en vista de escritorio (Master-Detail)
      $(document).on('click', '.ticket-master-item', function(e) {
        e.preventDefault();
        var target = $(this).attr('data-target');
        var tid = $(this).attr('data-id');
        if (tid) {
          $.get('./?action=saveticket&opt=markread&ticket_id=' + tid + '&type=equipo_tech');
        }
        if (target && $(target).length) {
          $('.ticket-master-item').removeClass('active-item');
          $(this).addClass('active-item');
          $('.ticket-detail-pane').hide().removeClass('active-pane');
          $(target).fadeIn(150).addClass('active-pane');
        }
      });

      // Acordeon interactivo para solicitudes: despliegue y contraccion fluida
      $(document).on('click', '.card-header-toggle', function(e) {
        e.preventDefault();
        var card = $(this).closest('.ticket-card');
        var tid = $(this).attr('data-id');
        if (tid) {
          $.get('./?action=saveticket&opt=markread&ticket_id=' + tid + '&type=equipo_tech');
        }
        var collapseContent = card.find('.collapse');
        var isCurrentlyOpen = collapseContent.hasClass('show');

        // Cerrar las demas cards en el acordeon
        $('#accordionTickets .ticket-card').not(card).each(function() {
          $(this).removeClass('is-active border-primary').css('border-width', '1px');
          $(this).find('.collapse').removeClass('show').slideUp(200);
          $(this).find('.btn-toggle-ticket').removeClass('btn-primary text-white').addClass('btn-outline-primary').text('Ver Seguimiento ▼');
          $(this).find('.card-header-toggle').attr('aria-expanded', 'false');
        });

        // Alternar el estado de la card seleccionada
        if (isCurrentlyOpen) {
          collapseContent.removeClass('show').slideUp(200);
          card.removeClass('is-active border-primary').css('border-width', '1px');
          card.find('.btn-toggle-ticket').removeClass('btn-primary text-white').addClass('btn-outline-primary').text('Ver Seguimiento ▼');
          $(this).attr('aria-expanded', 'false');
        } else {
          collapseContent.addClass('show').hide().slideDown(200);
          card.addClass('is-active border-primary').css('border-width', '2px');
          card.find('.btn-toggle-ticket').removeClass('btn-outline-primary').addClass('btn-primary text-white').text('Contraer ▲');
          $(this).attr('aria-expanded', 'true');
        }
      });

      // Manejo universal de modales de historial
      $(document).on('click', '[data-toggle="modal"]', function(e) {
        e.preventDefault();
        var target = $(this).attr('data-target');
        if (target && $(target).length) {
          if (typeof $.fn.modal === 'function') {
            try {
              $(target).modal('show');
              setTimeout(function() {
                var modalChat = $(target).find('.chat-stream-viewport');
                if (modalChat.length) { modalChat.scrollTop(modalChat[0].scrollHeight); }
              }, 200);
              return;
            } catch(err) {}
          }
          $(target).addClass('show').css({'display': 'block', 'background': 'rgba(0,0,0,0.5)'});
          $('body').addClass('modal-open');
          setTimeout(function() {
            var modalChat = $(target).find('.chat-stream-viewport');
            if (modalChat.length) { modalChat.scrollTop(modalChat[0].scrollHeight); }
          }, 200);
        }
      });

      $(document).on('click', '[data-dismiss="modal"], .modal .close', function(e) {
        var modal = $(this).closest('.modal');
        if (typeof $.fn.modal === 'function') {
          try {
            modal.modal('hide');
          } catch(err) {}
        }
        modal.removeClass('show').css('display', 'none');
        $('body').removeClass('modal-open');
      });

      $(document).on('click', '.modal', function(e) {
        if ($(e.target).hasClass('modal')) {
          if (typeof $.fn.modal === 'function') {
            try {
              $(this).modal('hide');
            } catch(err) {}
          }
          $(this).removeClass('show').css('display', 'none');
          $('body').removeClass('modal-open');
        }
      });

      // =========================================================
      // INTERACCIÓN DE CHAT MODERNO Y CONTROL DE CSS SCROLL
      // =========================================================

      function scrollChatToBottom(el, smooth) {
        if (!el) return;
        var node = el.jquery ? el[0] : el;
        if (!node) return;
        if (smooth) {
          $(node).animate({ scrollTop: node.scrollHeight }, 300);
        } else {
          node.scrollTop = node.scrollHeight;
        }
      }

      // Desplazamiento inicial al último mensaje en chats visibles
      $('.ticket-detail-pane.active-pane .chat-stream-viewport, .ticket-card.is-active .chat-stream-viewport').each(function() {
        scrollChatToBottom(this, false);
      });

      // Auto-scroll al cambiar de ticket en vista de escritorio
      $(document).on('click', '.ticket-master-item', function() {
        var target = $(this).attr('data-target');
        if (target) {
          setTimeout(function() {
            var chatBox = $(target).find('.chat-stream-viewport');
            if (chatBox.length) { scrollChatToBottom(chatBox[0], false); }
          }, 180);
        }
      });

      // Auto-scroll al abrir acordeón en vista móvil
      $(document).on('click', '.card-header-toggle', function() {
        var card = $(this).closest('.ticket-card');
        setTimeout(function() {
          var chatBox = card.find('.chat-stream-viewport');
          if (chatBox.length) { scrollChatToBottom(chatBox[0], false); }
        }, 250);
      });

      // Detección de scroll para mostrar / ocultar botón flotante de retorno al fondo
      $(document).on('scroll', '.chat-stream-viewport', function() {
        var viewport = this;
        var btn = $(viewport).siblings('.chat-scroll-bottom-btn');
        var distance = viewport.scrollHeight - viewport.scrollTop - viewport.clientHeight;
        if (distance > 110) {
          btn.fadeIn(150);
        } else {
          btn.fadeOut(150);
        }
      });

      // Clic en botón flotante para volver suavemente al último mensaje
      $(document).on('click', '.chat-scroll-bottom-btn', function(e) {
        e.preventDefault();
        var targetSelector = $(this).attr('data-target');
        var el = $(targetSelector);
        if (el.length) {
          scrollChatToBottom(el, true);
        }
        $(this).fadeOut(150);
      });

      // Atajo de teclado: Enter para enviar mensaje directo (Shift+Enter para salto de línea)
      $(document).on('keydown', '.chat-textarea', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
          e.preventDefault();
          var form = $(this).closest('form');
          if ($.trim($(this).val()).length > 0) {
            form.submit();
          }
        }
      });

      // Cambio dinámico de placeholder según el motivo del mensaje
      $(document).on('change', '.chat-kind-radio', function() {
        var form = $(this).closest('form');
        var textarea = form.find('.chat-textarea');
        var val = $(this).val();
        if (val === 'ajuste_falla') {
          textarea.attr('placeholder', 'Describe el ajuste, comportamiento o falla a corregir... (Enter para enviar)');
        } else if (val === 'complemento') {
          textarea.attr('placeholder', 'Escribe los datos, formato o especificaciones adicionales... (Enter para enviar)');
        } else {
          textarea.attr('placeholder', 'Escribe un mensaje para el equipo de desarrollo... (Enter para enviar)');
        }
      });
    });
  </script>
</body>
</html>
