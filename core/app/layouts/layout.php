<!DOCTYPE html>
<html lang="es">
  <head>
    <base href="./">
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="description" content="Asiste by Psicofarma Tech">
    <meta name="keyword" content="Asiste, Psicofarma Tech, Tickets, Reportes">
    <title>Asiste | Psicofarma Tech</title>
    <!-- Main styles for this application-->
    <link href="css/style.css" rel="stylesheet">
    <link href="vendors/@coreui/chartjs/css/coreui-chartjs.css" rel="stylesheet">
    <link href="vendors/datatables.net-bs4/css/dataTables.bootstrap4.css" rel="stylesheet">
    <link href="vendors/select2/css/select2.min.css" rel="stylesheet">
    <!-- jQuery loaded in head so inline view scripts work seamlessly -->
    <script src="vendors/jquery/js/jquery.min.js"></script>
    <style>
      .badge-status-1 { background-color: #f9b115; color: #fff; }
      .badge-status-2 { background-color: #3399ff; color: #fff; }
      .badge-status-3 { background-color: #2eb85c; color: #fff; }
      .badge-status-4 { background-color: #e55353; color: #fff; }
      .badge-priority-1 { background-color: #e55353; color: #fff; }
      .badge-priority-2 { background-color: #f9b115; color: #fff; }
      .badge-priority-3 { background-color: #39f; color: #fff; }
      .kpi-card { border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); }
      .filter-label { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #4f5d73; margin-bottom: 4px; }

      /* Vercel Dropdown Scope Navigation */
      .vercel-scope-btn {
        background-color: #ffffff !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 8px !important;
        color: #0f172a !important;
        height: 42px !important;
        padding: 0.35rem 0.75rem !important;
        transition: all 0.15s ease-in-out !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
      }
      .vercel-scope-btn:hover,
      .vercel-scope-btn:focus,
      .vercel-scope-btn[aria-expanded="true"] {
        border-color: #94a3b8 !important;
        background-color: #f8fafc !important;
        box-shadow: 0 2px 5px rgba(15, 23, 42, 0.08) !important;
      }
      .vercel-dropdown-menu {
        min-width: 280px !important;
        border-radius: 12px !important;
        border: 1.5px solid #cbd5e1 !important;
        background-color: #ffffff !important;
        box-shadow: 0 12px 30px -4px rgba(15, 23, 42, 0.12), 0 4px 6px -2px rgba(15, 23, 42, 0.04) !important;
        padding: 8px !important;
        animation: vercelFadeIn 0.15s ease-out;
      }
      @keyframes vercelFadeIn {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
      }
      .vercel-dropdown-menu .dropdown-item {
        font-size: 0.88rem !important;
        font-weight: 500 !important;
        color: #334155 !important;
        padding: 8px 12px !important;
        border-radius: 6px !important;
        transition: background-color 0.12s ease, color 0.12s ease;
      }
      .vercel-dropdown-menu .dropdown-item:hover {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
      }
      .vercel-dropdown-menu .dropdown-item.active-vercel-link {
        background-color: #eff6ff !important;
        color: #2563eb !important;
        font-weight: 600 !important;
      }
      .asiste-auth-card {
        max-width: 980px;
        margin: 3rem auto;
        border: 0;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 24px 70px rgba(15, 23, 42, 0.16);
      }
      .asiste-auth-panel { padding: 3rem !important; }
      .asiste-brand {
        color: #111827;
        font-size: 2rem;
        font-weight: 800;
        letter-spacing: -0.06em;
      }
      .asiste-brand small {
        display: block;
        margin-top: 0.15rem;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.02em;
      }
      .asiste-hero {
        background: linear-gradient(145deg, #102a43, #155e75 58%, #0f766e);
      }
      @media (max-width: 767.98px) {
        .asiste-auth-card { margin: 1rem auto; }
        .asiste-auth-panel { padding: 2rem !important; }
      }
    </style>
  </head>
  <body class="c-app<?php if(!isset($_SESSION["user_id"])) echo ' flex-row align-items-center'; ?>">
    <?php if(!isset($_SESSION["user_id"])):?>
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-12">
          <?php if(isset($_GET["view"]) && $_GET["view"] === "teamregister"): ?>
            <?php include "core/app/view/teamregister-view.php"; ?>
          <?php else: ?>
          <div class="card-group asiste-auth-card">
            <div class="card asiste-auth-panel">
              <div class="card-body">
                <div class="asiste-brand">Asiste<small>by Psicofarma Tech</small></div>
                <p class="text-muted mt-4 mb-4">Ingresa al espacio de trabajo de tu equipo.</p>
                <?php if(isset($_GET["registered"]) && $_GET["registered"] === "team"): ?>
                  <div class="alert alert-success py-2">Tu equipo quedó registrado. Ya puedes iniciar sesión.</div>
                <?php endif; ?>
                <?php if(isset($_GET["err"])): ?>
                  <div class="alert alert-danger py-2">No se pudo iniciar sesión. Revisa el nombre del equipo y la contraseña.</div>
                <?php endif; ?>
                <?php $loginTeam = isset($_GET["team"]) && is_string($_GET["team"]) ? $_GET["team"] : ""; ?>
                <form method="post" action="./?action=access&opt=login">
                <div class="input-group mb-3">
                  <div class="input-group-prepend"><span class="input-group-text">
                      <svg class="c-icon">
                        <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-people"></use>
                      </svg></span></div>
                 <input class="form-control" type="text" name="team" maxlength="50" autocomplete="username" placeholder="Nombre del equipo" value="<?php echo htmlspecialchars($loginTeam, ENT_QUOTES, "UTF-8"); ?>" required>
                </div>
                <div class="input-group mb-4">
                  <div class="input-group-prepend"><span class="input-group-text">
                      <svg class="c-icon">
                        <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-lock-locked"></use>
                      </svg></span></div>
                  <input class="form-control" type="password" name="password" autocomplete="current-password" placeholder="Contraseña" required>
                </div>
                <button class="btn btn-primary btn-block py-2 font-weight-bold" type="submit">Iniciar sesión</button>
                </form>
                <div class="text-center mt-4">
                  <span class="text-muted">¿Aún no tienes un espacio?</span>
                  <a class="d-inline-block font-weight-bold mt-1" href="./?view=teamregister">Registra tu equipo</a>
                </div>
              </div>
            </div>
            <div class="card text-white py-5 d-md-down-none asiste-hero" style="width:44%">
              <div class="card-body text-center d-flex align-items-center justify-content-center">
                <div>
                  <div class="display-4 font-weight-bold">Asiste</div>
                  <p class="mt-3">El espacio de tu equipo para organizar solicitudes, proyectos y soluciones digitales.</p>
                  <span class="badge badge-light px-3 py-2 mt-2">by Psicofarma Tech</span>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
<?php else: ?>
<?php
  $current_user = UserData::getById($_SESSION["user_id"]);
  $current_view = isset($_GET["view"]) ? $_GET["view"] : "index";
  $header_team_name_set = SettingData::getByPreffix("team_name");
  $header_team_name = ($header_team_name_set && !empty($header_team_name_set->val)) ? $header_team_name_set->val : "Transformación Digital";
  if (UserData::isTeamAccount() && $current_user) {
    $header_team_name = $current_user->name;
  }
  if ($current_view === "roireport") {
    header("Location: ./?view=ticketreports");
    exit;
  }
  $team_allowed_views = ['index', 'devcockpit', 'ticketreports', 'ticketsAll', 'externalreport', 'help', 'teamsettings', 'portalsettings'];
  if (UserData::isTeamAccount() && !in_array($current_view, $team_allowed_views, true)) {
    header("Location: ./?view=devcockpit");
    exit;
  }
  $is_team_session = UserData::isTeamAccount();
  $active_team_member = $is_team_session ? UserData::getActiveTeamMember() : null;
  $header_team_avatar_set = SettingData::getByPreffix("team_avatar");
  $header_team_avatar = ($header_team_avatar_set && !empty($header_team_avatar_set->val)) ? $header_team_avatar_set->val : "";
  if ($is_team_session && $current_user) {
    $header_team_avatar = $current_user->image;
  }
  $header_team_initials = $is_team_session
    ? (strtoupper(substr(trim($header_team_name), 0, 2)) ?: 'EQ')
    : 'TD';
  $user_has_avatar = ($current_user && !empty($current_user->image) && file_exists($current_user->image));
  $user_avatar_bgs = [
    1 => '#4f46e5',
    2 => '#0284c7',
    3 => '#059669',
    4 => '#d97706',
    5 => '#7c3aed'
  ];
  $user_bg = ($current_user && isset($user_avatar_bgs[$current_user->id])) ? $user_avatar_bgs[$current_user->id] : '#475569';
  $user_initials = $current_user ? strtoupper(substr($current_user->name, 0, 1) . substr($current_user->lastname, 0, 1)) : 'U';

  if ($is_team_session) {
    if ($active_team_member) {
      $profile_display_name = $active_team_member->name;
      $profile_display_role = $active_team_member->getRoleTitle();
      $profile_avatar_path = $active_team_member->image;
      $profile_has_avatar = !empty($profile_avatar_path) && file_exists($profile_avatar_path);
      $member_name_parts = preg_split('/\s+/', trim($active_team_member->name));
      $profile_initials = strtoupper(substr($member_name_parts[0] ?? 'I', 0, 1) . substr($member_name_parts[1] ?? '', 0, 1));
      $member_palette = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed'];
      $profile_bg = $member_palette[intval($active_team_member->id) % count($member_palette)];
    } else {
      $profile_display_name = $current_user ? trim($current_user->name) : "Equipo";
      $profile_display_role = "Vista general del equipo";
      $profile_avatar_path = $current_user ? $current_user->image : "";
      $profile_has_avatar = !empty($profile_avatar_path) && file_exists($profile_avatar_path);
      $profile_initials = $header_team_initials;
      $profile_bg = '#0f172a';
    }
  } else {
    $profile_display_name = $current_user ? trim($current_user->name . " " . $current_user->lastname) : "Usuario";
    $profile_display_role = $current_user ? explode('&', $current_user->getRoleTitle())[0] : "";
    $profile_avatar_path = $current_user ? $current_user->image : "";
    $profile_has_avatar = $user_has_avatar;
    $profile_initials = $user_initials;
    $profile_bg = $user_bg;
  }
  $can_switch_user = $current_user && ($is_team_session || intval($current_user->kind) === 1 || isset($_SESSION["switcher_admin_id"]));

  // URL base del portal de solicitudes y enlaces compartibles
  $portal_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
  $portal_host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8088';
  $portal_base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
  $portal_origin = $portal_protocol . $portal_host . ($portal_base_path ? $portal_base_path : "") . "/";

  $my_team_id = UserData::getCurrentTeamId();
  if ($is_team_session && $my_team_id > 0) {
    $my_share_url = $portal_origin . "?view=externalreport&team_id=" . $my_team_id;
  } else {
    $my_share_url = $portal_origin . "?view=externalreport";
  }
  $all_registered_teams = UserData::getAllTeams();
?>
  <div class="c-sidebar c-sidebar-dark c-sidebar-fixed" id="sidebar">
    <div class="c-sidebar-brand d-md-down-none font-weight-bold" style="font-size: 0.95rem; letter-spacing: -0.01em;">
      <?php echo htmlspecialchars($header_team_name); ?>
    </div>
    <ul class="c-sidebar-nav">
      <li class="c-sidebar-nav-title">Módulo de Proyectos</li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo in_array($current_view, ['index', 'devcockpit'])?'c-active':''; ?> font-weight-bold" href="./?view=devcockpit" style="background-color: rgba(99, 102, 241, 0.12); color: #818cf8;">
          <svg class="c-sidebar-nav-icon" style="color: #818cf8;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-laptop"></use>
          </svg> Mesa de Soporte
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='ticketsAll')?'c-active':''; ?>" href="./?view=ticketsAll">
          <svg class="c-sidebar-nav-icon">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-layers"></use>
          </svg> Solicitudes
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='ticketreports')?'c-active':''; ?>" href="./?view=ticketreports">
          <svg class="c-sidebar-nav-icon">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-chart-pie"></use>
          </svg> Reporte
        </a>
      </li>

      <?php if (!UserData::isTeamAccount()): ?>
      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo in_array($current_view, ['clients', 'persons'])?'c-active':''; ?>" href="./?view=clients">
          <svg class="c-sidebar-nav-icon">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-building"></use>
          </svg> Clientes
        </a>
      </li>
      <?php else: ?>
      <li class="c-sidebar-nav-title">Configuración</li>
      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='teamsettings')?'c-active':''; ?>" href="./?view=teamsettings">
          <svg class="c-sidebar-nav-icon">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-settings"></use>
          </svg> Configuración de equipo
        </a>
      </li>
      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='portalsettings')?'c-active':''; ?>" href="./?view=portalsettings">
          <svg class="c-sidebar-nav-icon" style="color: #6366f1;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-paint"></use>
          </svg> Personalizar Portal
        </a>
      </li>
      <?php endif; ?>

      <?php if (!UserData::isTeamAccount()): ?>
      <li class="c-sidebar-nav-title">Plataformas</li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo (($current_view=='embed' && isset($_GET['app']) && $_GET['app']=='superset') || $current_view=='superset')?'c-active':''; ?>" href="./?view=embed&app=superset">
          <svg class="c-sidebar-nav-icon text-info">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-chart-line"></use>
          </svg> Superset (BI)
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo (($current_view=='embed' && isset($_GET['app']) && $_GET['app']=='agentplatform') || $current_view=='agentplatform')?'c-active':''; ?>" href="./?view=embed&app=agentplatform">
          <svg class="c-sidebar-nav-icon text-primary">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-speech"></use>
          </svg> Agent Platform
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo (($current_view=='embed' && isset($_GET['app']) && $_GET['app']=='whatsappapi') || $current_view=='whatsappapi')?'c-active':''; ?>" href="./?view=embed&app=whatsappapi">
          <svg class="c-sidebar-nav-icon text-success">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-paper-plane"></use>
          </svg> WhatsApp API
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link d-flex align-items-center justify-content-between" href="javascript:void(0);" onclick="launchAppWindow('https://platform.deepseek.com/usage', 'DeepSeek Platform');" title="Abrir en ventana independiente">
          <div class="d-flex align-items-center">
            <svg class="c-sidebar-nav-icon" style="color: #3b82f6;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-code"></use>
            </svg> DeepSeek Platform
          </div>
          <svg class="c-icon mr-2 text-muted" style="width: 12px; height: 12px;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
          </svg>
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link d-flex align-items-center justify-content-between" href="javascript:void(0);" onclick="launchAppWindow('https://neolpharma.app.n8n.cloud/home/workflows', 'n8n Workflows');" title="Abrir en ventana independiente">
          <div class="d-flex align-items-center">
            <svg class="c-sidebar-nav-icon" style="color: #ea580c;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-sitemap"></use>
            </svg> n8n Workflows
          </div>
          <svg class="c-icon mr-2 text-muted" style="width: 12px; height: 12px;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
          </svg>
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link d-flex align-items-center justify-content-between" href="javascript:void(0);" onclick="launchAppWindow('https://dash.cloudflare.com/', 'Cloudflare Dashboard');" title="Abrir en ventana independiente">
          <div class="d-flex align-items-center">
            <svg class="c-sidebar-nav-icon" style="color: #f38020;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-cloud"></use>
            </svg> Cloudflare
          </div>
          <svg class="c-icon mr-2 text-muted" style="width: 12px; height: 12px;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
          </svg>
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='mcphub')?'c-active':''; ?>" href="./?view=mcphub">
          <svg class="c-sidebar-nav-icon text-warning">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-layers"></use>
          </svg> MCP Hub
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='nescode')?'c-active':''; ?>" href="./?view=nescode">
          <svg class="c-sidebar-nav-icon" style="color: #6366f1;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-terminal"></use>
          </svg> NesCode Sandbox
        </a>
      </li>

      <li class="c-sidebar-nav-title">Configuración</li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='settings')?'c-active':''; ?>" href="./?view=settings">
          <svg class="c-sidebar-nav-icon">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-settings"></use>
          </svg> Settings
        </a>
      </li>
      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link <?php echo ($current_view=='portalsettings')?'c-active':''; ?>" href="./?view=portalsettings">
          <svg class="c-sidebar-nav-icon" style="color: #6366f1;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-paint"></use>
          </svg> Personalizar Portales
        </a>
      </li>
      <?php endif; ?>

      <li class="c-sidebar-nav-title">Exportación de Datos</li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link text-success" href="./?action=exporttickets&format=xlsx">
          <svg class="c-sidebar-nav-icon text-success">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-spreadsheet"></use>
          </svg> Exportar a Excel (.xlsx)
        </a>
      </li>

      <li class="c-sidebar-nav-item">
        <a class="c-sidebar-nav-link text-danger" href="./?action=exporttickets&format=pdf" target="_blank">
          <svg class="c-sidebar-nav-icon text-danger">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-description"></use>
          </svg> Exportar a PDF (.pdf)
        </a>
      </li>
    </ul>
    <button class="c-sidebar-minimizer c-class-toggler" type="button" data-target="_parent" data-class="c-sidebar-unfoldable"></button>
  </div>

  <div class="c-wrapper">
    <header class="c-header c-header-light c-header-fixed shadow-sm" style="min-height: 72px; height: 72px; padding: 0 1.5rem; display: flex; align-items: center; border-bottom: 1px solid #e2e8f0; background-color: #ffffff;">
      <!-- Botón Móvil Engrane -->
      <button class="c-header-toggler c-class-toggler d-lg-none mfe-auto btn btn-link p-2" type="button" data-target="#sidebar" data-class="c-sidebar-show" title="Menú lateral">
        <svg class="c-icon" style="width: 24px; height: 24px; color: #475569;">
          <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-settings"></use>
        </svg>
      </button>

      <!-- Menú Desplegable Estilo Vercel en Colores Claros -->
      <div class="dropdown d-flex align-items-center">
        <button class="btn d-flex align-items-center py-2 px-3 vercel-scope-btn" type="button" id="vercelMenuDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="border: 1.5px solid #cbd5e1; border-radius: 9px; background-color: #ffffff; color: #0f172a; height: 44px; transition: all 0.15s ease; box-shadow: 0 1px 3px rgba(15,23,42,0.05);">
          <!-- Logo / Avatar del Equipo -->
          <div class="mr-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 26px; height: 26px; border-radius: 6px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #ffffff; font-weight: 800; font-size: 0.72rem; overflow: hidden;">
            <?php 
              if (!empty($header_team_avatar) && file_exists($header_team_avatar)) {
                echo '<img src="'.htmlspecialchars($header_team_avatar).'" style="width:100%;height:100%;object-fit:cover;">';
              } else {
                echo htmlspecialchars($header_team_initials);
              }
            ?>
          </div>
          <span class="font-weight-bold mr-2 text-truncate" style="font-size: 0.94rem; letter-spacing: -0.01em; color: #0f172a;">
            <?php echo htmlspecialchars($header_team_name); ?>
          </span>
          <svg class="c-icon" style="width: 14px; height: 14px; color: #64748b;">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-chevron-bottom"></use>
          </svg>
        </button>

        <!-- Dropdown Estilo Vercel (Colores Claros) -->
        <div class="dropdown-menu shadow-lg p-2 vercel-dropdown-menu" aria-labelledby="vercelMenuDropdown" style="min-width: 290px; border-radius: 12px; border: 1.5px solid #cbd5e1; background-color: #ffffff; box-shadow: 0 12px 30px -4px rgba(15, 23, 42, 0.12), 0 4px 6px -2px rgba(15, 23, 42, 0.04) !important;">
          
          <!-- Encabezado del Equipo -->
          <div class="px-3 py-2 mb-2 d-flex align-items-center justify-content-between rounded" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
            <div class="d-flex align-items-center text-truncate">
              <div class="mr-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px; border-radius: 6px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #ffffff; font-weight: 800; font-size: 0.72rem; overflow: hidden;">
                <?php 
                  if (!empty($header_team_avatar) && file_exists($header_team_avatar)) {
                    echo '<img src="'.htmlspecialchars($header_team_avatar).'" style="width:100%;height:100%;object-fit:cover;">';
                  } else {
                    echo htmlspecialchars($header_team_initials);
                  }
                ?>
              </div>
              <div class="text-truncate">
                <div class="font-weight-bold text-truncate" style="font-size: 0.88rem; color: #0f172a;">
                  <?php echo htmlspecialchars($header_team_name); ?>
                </div>
                <div class="small text-muted" style="font-size: 0.7rem;">Célula de Soluciones &bull; Pro</div>
              </div>
            </div>
            <span class="badge badge-light border text-primary font-weight-bold ml-2" style="font-size: 0.68rem;">Equipo</span>
          </div>

          <div class="text-uppercase font-weight-bold px-3 py-1 text-muted" style="font-size: 0.68rem; letter-spacing: 0.05em;">
            Navegación
          </div>

          <!-- 1. Mesa de Soporte (sin celula) -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo in_array($current_view, ['index', 'devcockpit']) ? 'active-vercel-link' : ''; ?>" href="./?view=devcockpit" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-primary" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-laptop"></use>
            </svg>
            <span>Mesa de Soporte</span>
          </a>

          <!-- 2. Solicitudes -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo ($current_view == 'ticketsAll') ? 'active-vercel-link' : ''; ?>" href="./?view=ticketsAll" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-secondary" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-layers"></use>
            </svg>
            <span>Solicitudes</span>
          </a>

          <!-- 3. Reporte -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo ($current_view == 'ticketreports') ? 'active-vercel-link' : ''; ?>" href="./?view=ticketreports" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-info" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-chart-pie"></use>
            </svg>
            <span>Reporte</span>
          </a>

          <?php if (!UserData::isTeamAccount()): ?>
          <!-- 4. Clientes (solo esa palabra) -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo in_array($current_view, ['clients', 'persons']) ? 'active-vercel-link' : ''; ?>" href="./?view=clients" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-success" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-building"></use>
            </svg>
            <span>Clientes</span>
          </a>

          <div class="dropdown-divider my-2" style="border-top: 1px solid #e2e8f0;"></div>

          <div class="text-uppercase font-weight-bold px-3 py-1 text-muted" style="font-size: 0.68rem; letter-spacing: 0.05em;">
            Plataformas
          </div>

          <!-- Superset (Psicofarma BI) -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo (($current_view == 'embed' && isset($_GET['app']) && $_GET['app'] == 'superset') || $current_view == 'superset') ? 'active-vercel-link' : ''; ?>" href="./?view=embed&app=superset" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-info" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-chart-line"></use>
            </svg>
            <div class="d-flex flex-column" style="line-height: 1.25;">
              <span>Superset</span>
              <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">Psicofarma BI</small>
            </div>
          </a>

          <!-- Agent Platform -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo (($current_view == 'embed' && isset($_GET['app']) && $_GET['app'] == 'agentplatform') || $current_view == 'agentplatform') ? 'active-vercel-link' : ''; ?>" href="./?view=embed&app=agentplatform" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-primary" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-speech"></use>
            </svg>
            <div class="d-flex flex-column" style="line-height: 1.25;">
              <span>Agent Platform</span>
              <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">NeolChat</small>
            </div>
          </a>

          <!-- WhatsApp API -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo (($current_view == 'embed' && isset($_GET['app']) && $_GET['app'] == 'whatsappapi') || $current_view == 'whatsappapi') ? 'active-vercel-link' : ''; ?>" href="./?view=embed&app=whatsappapi" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-success" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-paper-plane"></use>
            </svg>
            <div class="d-flex flex-column" style="line-height: 1.25;">
              <span>WhatsApp API</span>
              <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">Gateway & Webhooks</small>
            </div>
          </a>

          <!-- DeepSeek Platform -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center justify-content-between" href="javascript:void(0);" onclick="launchAppWindow('https://platform.deepseek.com/usage', 'DeepSeek Platform');" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <div class="d-flex align-items-center">
              <svg class="c-icon mfe-2" style="width: 16px; height: 16px; color: #2563eb;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-code"></use>
              </svg>
              <div class="d-flex flex-column" style="line-height: 1.25;">
                <span>DeepSeek Platform</span>
                <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">Consumo & Tokens</small>
              </div>
            </div>
            <svg class="c-icon text-muted" style="width: 13px; height: 13px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
            </svg>
          </a>

          <!-- n8n Workflows -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center justify-content-between" href="javascript:void(0);" onclick="launchAppWindow('https://neolpharma.app.n8n.cloud/home/workflows', 'n8n Workflows');" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <div class="d-flex align-items-center">
              <svg class="c-icon mfe-2" style="width: 16px; height: 16px; color: #ea580c;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-sitemap"></use>
              </svg>
              <div class="d-flex flex-column" style="line-height: 1.25;">
                <span>n8n Workflows</span>
                <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">Automatización Neolpharma</small>
              </div>
            </div>
            <svg class="c-icon text-muted" style="width: 13px; height: 13px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
            </svg>
          </a>

          <!-- Cloudflare -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center justify-content-between" href="javascript:void(0);" onclick="launchAppWindow('https://dash.cloudflare.com/', 'Cloudflare Dashboard');" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <div class="d-flex align-items-center">
              <svg class="c-icon mfe-2" style="width: 16px; height: 16px; color: #f38020;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-cloud"></use>
              </svg>
              <div class="d-flex flex-column" style="line-height: 1.25;">
                <span>Cloudflare</span>
                <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">DNS, CDN & Seguridad</small>
              </div>
            </div>
            <svg class="c-icon text-muted" style="width: 13px; height: 13px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
            </svg>
          </a>

          <!-- MCP Hub -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center justify-content-between <?php echo ($current_view == 'mcphub') ? 'active-vercel-link' : ''; ?>" href="./?view=mcphub" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <div class="d-flex align-items-center">
              <svg class="c-icon mfe-2 text-warning" style="width: 16px; height: 16px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-layers"></use>
              </svg>
              <div class="d-flex flex-column" style="line-height: 1.25;">
                <span>MCP Hub</span>
                <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">Herramientas & Protocolos IA</small>
              </div>
            </div>
            <span class="badge badge-light border text-primary" style="font-size: 0.68rem; font-weight: 700;">8 Servidores</span>
          </a>

          <!-- NesCode Sandbox -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center justify-content-between <?php echo ($current_view == 'nescode') ? 'active-vercel-link' : ''; ?>" href="./?view=nescode" style="font-size: 0.88rem; color: #334155; border-radius: 8px;">
            <div class="d-flex align-items-center">
              <svg class="c-icon mfe-2" style="width: 16px; height: 16px; color: #6366f1;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-terminal"></use>
              </svg>
              <div class="d-flex flex-column" style="line-height: 1.25;">
                <span>NesCode Sandbox</span>
                <small class="text-muted" style="font-size: 0.7rem; font-weight: 500;">Motor Efimero en OCI</small>
              </div>
            </div>
            <span class="badge badge-light border text-success" style="font-size: 0.68rem; font-weight: 700;">Online</span>
          </a>

          <div class="dropdown-divider my-2" style="border-top: 1px solid #e2e8f0;"></div>

          <!-- Settings -->
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo ($current_view == 'settings') ? 'active-vercel-link' : ''; ?>" href="./?view=settings" style="font-size: 0.88rem; color: #0f172a; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-dark" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-settings"></use>
            </svg>
            <span>Settings</span>
          </a>
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo ($current_view == 'portalsettings') ? 'active-vercel-link' : ''; ?>" href="./?view=portalsettings" style="font-size: 0.88rem; color: #0f172a; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-primary" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-paint"></use>
            </svg>
            <span>Personalizar Portales</span>
          </a>
          <?php else: ?>
          <div class="dropdown-divider my-2" style="border-top: 1px solid #e2e8f0;"></div>
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo ($current_view == 'teamsettings') ? 'active-vercel-link' : ''; ?>" href="./?view=teamsettings" style="font-size: 0.88rem; color: #0f172a; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-dark" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-settings"></use>
            </svg>
            <span>Configuración de equipo</span>
          </a>
          <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center <?php echo ($current_view == 'portalsettings') ? 'active-vercel-link' : ''; ?>" href="./?view=portalsettings" style="font-size: 0.88rem; color: #0f172a; border-radius: 8px;">
            <svg class="c-icon mfe-2 text-primary" style="width: 16px; height: 16px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-paint"></use>
            </svg>
            <span>Personalizar Portal</span>
          </a>
          <?php endif; ?>

        </div>
      </div>

      <!-- Línea divisoria de separación amplia respecto al nav -->
      <div class="d-none d-md-block" style="width: 1px; height: 32px; background-color: #cbd5e1; margin-left: 1rem; margin-right: 1.5rem;"></div>

      <!-- Navegación Principal Horizontal -->
      <ul class="c-header-nav d-md-down-none d-flex align-items-center" style="gap: 12px;">
        <li class="c-header-nav-item">
          <a class="c-header-nav-link px-3 py-2 rounded <?php echo in_array($current_view, ['index', 'devcockpit']) ? 'font-weight-bold' : ''; ?>" href="./?view=devcockpit" style="font-size: 0.96rem; font-weight: <?php echo in_array($current_view, ['index', 'devcockpit']) ? '700' : '500'; ?>; letter-spacing: -0.01em; <?php echo in_array($current_view, ['index', 'devcockpit']) ? 'color: #2563eb !important; background-color: rgba(37, 99, 235, 0.09);' : 'color: #64748b;'; ?> transition: all 0.15s ease;">
            Mesa de Soporte
          </a>
        </li>
        <li class="c-header-nav-item">
          <a class="c-header-nav-link px-3 py-2 rounded <?php echo ($current_view == 'ticketsAll') ? 'font-weight-bold' : ''; ?>" href="./?view=ticketsAll" style="font-size: 0.96rem; font-weight: <?php echo ($current_view == 'ticketsAll') ? '700' : '500'; ?>; letter-spacing: -0.01em; <?php echo ($current_view == 'ticketsAll') ? 'color: #2563eb !important; background-color: rgba(37, 99, 235, 0.09);' : 'color: #64748b;'; ?> transition: all 0.15s ease;">
            Solicitudes
          </a>
        </li>
        <li class="c-header-nav-item">
          <a class="c-header-nav-link px-3 py-2 rounded <?php echo ($current_view == 'ticketreports') ? 'font-weight-bold' : ''; ?>" href="./?view=ticketreports" style="font-size: 0.96rem; font-weight: <?php echo ($current_view == 'ticketreports') ? '700' : '500'; ?>; letter-spacing: -0.01em; <?php echo ($current_view == 'ticketreports') ? 'color: #2563eb !important; background-color: rgba(37, 99, 235, 0.09);' : 'color: #64748b;'; ?> transition: all 0.15s ease;">
            Reporte
          </a>
        </li>
        <?php if (!UserData::isTeamAccount()): ?>
        <li class="c-header-nav-item">
          <a class="c-header-nav-link px-3 py-2 rounded <?php echo in_array($current_view, ['clients', 'persons']) ? 'font-weight-bold' : ''; ?>" href="./?view=clients" style="font-size: 0.96rem; font-weight: <?php echo in_array($current_view, ['clients', 'persons']) ? '700' : '500'; ?>; letter-spacing: -0.01em; <?php echo in_array($current_view, ['clients', 'persons']) ? 'color: #2563eb !important; background-color: rgba(37, 99, 235, 0.09);' : 'color: #64748b;'; ?> transition: all 0.15s ease;">
            Clientes
          </a>
        </li>
        <li class="c-header-nav-item">
          <a class="c-header-nav-link px-3 py-2 rounded <?php echo ($current_view == 'settings') ? 'font-weight-bold' : ''; ?>" href="./?view=settings" style="font-size: 0.96rem; font-weight: <?php echo ($current_view == 'settings') ? '700' : '500'; ?>; letter-spacing: -0.01em; <?php echo ($current_view == 'settings') ? 'color: #2563eb !important; background-color: rgba(37, 99, 235, 0.09);' : 'color: #64748b;'; ?> transition: all 0.15s ease;">
            Settings
          </a>
        </li>
        <?php else: ?>
        <li class="c-header-nav-item">
          <a class="c-header-nav-link px-3 py-2 rounded <?php echo ($current_view == 'teamsettings') ? 'font-weight-bold' : ''; ?>" href="./?view=teamsettings" style="font-size: 0.96rem; font-weight: <?php echo ($current_view == 'teamsettings') ? '700' : '500'; ?>; letter-spacing: -0.01em; <?php echo ($current_view == 'teamsettings') ? 'color: #2563eb !important; background-color: rgba(37, 99, 235, 0.09);' : 'color: #64748b;'; ?> transition: all 0.15s ease;">
            Configuración de equipo
          </a>
        </li>
        <li class="c-header-nav-item">
          <a class="c-header-nav-link px-3 py-2 rounded <?php echo ($current_view == 'portalsettings') ? 'font-weight-bold' : ''; ?>" href="./?view=portalsettings" style="font-size: 0.96rem; font-weight: <?php echo ($current_view == 'portalsettings') ? '700' : '500'; ?>; letter-spacing: -0.01em; <?php echo ($current_view == 'portalsettings') ? 'color: #2563eb !important; background-color: rgba(37, 99, 235, 0.09);' : 'color: #64748b;'; ?> transition: all 0.15s ease;">
            Personalizar Portal
          </a>
        </li>
        <?php endif; ?>
      </ul>

      <!-- Perfil Usuario y Acciones en el extremo derecho -->
      <ul class="c-header-nav mfs-auto mr-4 d-flex align-items-center">
        <!-- Botón Compartir Link de Registro / Solicitudes -->
        <li class="c-header-nav-item mr-3">
          <button type="button" class="btn d-flex align-items-center font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalSharePortal" style="border-radius: 9px; font-size: 0.84rem; padding: 7px 14px; background: #f0fdf4; border: 1.5px solid #86efac; color: #15803d; transition: all 0.15s ease;" title="Compartir link de registro de solicitudes">
            <svg class="c-icon mr-2" style="width: 15px; height: 15px; color: #16a34a;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-share-alt"></use>
            </svg>
            <span class="d-none d-sm-inline">Compartir link de registro</span>
          </button>
        </li>

        <li class="c-header-nav-item dropdown">
          <a class="c-header-nav-link d-flex align-items-center py-2 px-3 rounded" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" style="font-size: 1rem; color: #334155;">
            <span class="mr-3 d-none d-md-inline font-weight-bold" style="color: #1e293b;">
              <?php echo htmlspecialchars($profile_display_name); ?>
            </span>
            <div class="c-avatar d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border-radius: 50%; overflow: hidden; border: 1.5px solid #cbd5e1;">
              <?php if ($profile_has_avatar): ?>
                <img class="c-avatar-img" src="<?php echo htmlspecialchars($profile_avatar_path); ?>" alt="<?php echo htmlspecialchars($profile_display_name); ?>" style="width: 100%; height: 100%; object-fit: cover;">
              <?php else: ?>
                <div class="font-weight-bold text-white d-flex align-items-center justify-content-center" style="width: 100%; height: 100%; background-color: <?php echo $profile_bg; ?>; font-size: 0.95rem;">
                  <?php echo htmlspecialchars($profile_initials); ?>
                </div>
              <?php endif; ?>
            </div>
          </a>
          <div class="dropdown-menu dropdown-menu-right shadow-sm p-2" style="border-radius: 10px; min-width: 250px; border: 1.5px solid #cbd5e1;">
            <div class="px-3 py-2 mb-2 border-bottom d-flex align-items-center" style="background-color: #f8fafc; border-radius: 6px;">
              <div class="mr-2 flex-shrink-0" style="width: 36px; height: 36px; border-radius: 50%; overflow: hidden; border: 1px solid #cbd5e1;">
                <?php if ($profile_has_avatar): ?>
                  <img src="<?php echo htmlspecialchars($profile_avatar_path); ?>" alt="<?php echo htmlspecialchars($profile_display_name); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                  <div class="font-weight-bold text-white d-flex align-items-center justify-content-center" style="width: 100%; height: 100%; background-color: <?php echo $profile_bg; ?>; font-size: 0.82rem;">
                    <?php echo htmlspecialchars($profile_initials); ?>
                  </div>
                <?php endif; ?>
              </div>
              <div class="text-truncate">
                <span class="d-block text-muted text-uppercase font-weight-bold" style="font-size: 0.65rem; letter-spacing: 0.04em;">Sesión Activa:</span>
                <strong style="color: #0f172a; font-size: 0.88rem;"><?php echo htmlspecialchars($profile_display_name); ?></strong>
                <div class="text-muted text-truncate" style="font-size: 0.74rem;"><?php echo htmlspecialchars($profile_display_role); ?></div>
              </div>
            </div>

            <!-- Opción 1: Cambio de Usuario -->
            <?php if ($can_switch_user): ?>
            <a class="dropdown-item py-2 px-3 rounded font-weight-bold d-flex align-items-center" href="#" data-toggle="modal" data-target="#modalSwitchUser" style="color: #1e293b; font-size: 0.92rem;">
              <svg class="c-icon mfe-2 text-primary" style="width: 18px; height: 18px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-sync"></use>
              </svg>
              <span>Cambio de Usuario</span>
            </a>

            <div class="dropdown-divider my-1"></div>
            <?php endif; ?>

            <!-- Opción 2: Cerrar Sesión -->
            <a class="dropdown-item py-2 px-3 rounded font-weight-bold text-danger d-flex align-items-center" href="./?action=access&opt=logout" style="font-size: 0.92rem;">
              <svg class="c-icon mfe-2 text-danger" style="width: 18px; height: 18px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-account-logout"></use>
              </svg>
              <span>Cerrar Sesión</span>
            </a>
          </div>
        </li>
      </ul>
    </header>
    <div class="c-body">
      <main class="c-main pt-3">
        <div class="container-fluid">
          <div class="fade-in">
            <?php View::load("index");?>
          </div>
        </div>
      </main>
    </div>
  </div>

  <?php if ($can_switch_user): ?>
  <!-- Modal Cambio Rápido de Usuario Sin Contraseña -->
  <div class="modal fade" id="modalSwitchUser" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 520px;">
      <div class="modal-content shadow-lg border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="modal-header py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff;">
          <div>
            <h5 class="modal-title font-weight-bold mb-0" style="font-size: 1.05rem;">
              Cambio Rápido de Usuario
            </h5>
            <small style="color: #94a3b8; font-size: 0.78rem;">
              Selecciona el integrante del equipo para operar sin necesidad de contraseña
            </small>
          </div>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar" style="opacity: 0.85;">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body p-3 bg-light">
          <?php
            $return_target = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : './';
            $avatar_palette = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed'];
          ?>
          <?php if ($is_team_session): ?>
            <?php
              $team_switch_members = TeamMemberData::getForTeam(UserData::getCurrentTeamId());
              $active_member_id = UserData::getActiveTeamMemberId();
            ?>
            <div class="list-group">
              <!-- Vista General del Equipo -->
              <a href="./?action=access&opt=switchuser&member_id=0&return_to=<?php echo urlencode($return_target); ?>"
                 class="list-group-item list-group-item-action mb-2 rounded border d-flex align-items-center justify-content-between p-3 <?php echo ($active_member_id === 0) ? 'shadow-sm' : ''; ?>"
                 style="<?php echo ($active_member_id === 0) ? 'background-color: #eef2ff; border: 1.5px solid #6366f1 !important;' : 'background-color: #ffffff; border: 1.5px solid #cbd5e1;'; ?> transition: all 0.15s ease;">
                <div class="d-flex align-items-center">
                  <?php if (!empty($current_user->image) && file_exists($current_user->image)): ?>
                    <img src="<?php echo htmlspecialchars($current_user->image); ?>" alt="<?php echo htmlspecialchars($current_user->name); ?>" class="mr-3 flex-shrink-0" style="width: 44px; height: 44px; border-radius: 10px; object-fit: cover; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                  <?php else: ?>
                    <div class="mr-3 font-weight-bold text-white d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; border-radius: 10px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); font-size: 0.95rem; box-shadow: 0 2px 6px rgba(0,0,0,0.12);">
                      <?php echo htmlspecialchars($header_team_initials); ?>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div class="font-weight-bold" style="color: #0f172a; font-size: 0.95rem;">
                      <?php echo htmlspecialchars($current_user->name); ?>
                    </div>
                    <div class="small font-weight-bold" style="color: #475569; font-size: 0.76rem;">
                      Vista general del equipo
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                      Mostrar todas las solicitudes del equipo
                    </div>
                  </div>
                </div>
                <div class="text-right">
                  <?php if ($active_member_id === 0): ?>
                    <span class="badge text-white font-weight-bold px-3 py-2" style="background-color: #4338ca; border-radius: 6px; font-size: 0.75rem;">
                      Sesión Actual
                    </span>
                  <?php else: ?>
                    <span class="btn btn-sm btn-outline-primary font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.78rem;">
                      Cambiar &rarr;
                    </span>
                  <?php endif; ?>
                </div>
              </a>

              <?php if (empty($team_switch_members)): ?>
                <div class="text-center p-4 bg-white rounded border" style="border: 1.5px dashed #cbd5e1 !important;">
                  <div class="font-weight-bold text-dark mb-1" style="font-size: 0.9rem;">Aún no hay integrantes registrados</div>
                  <p class="text-muted small mb-3">Agrega a los miembros de tu equipo para cambiar de perfil y asignar solicitudes.</p>
                  <a href="./?view=teamsettings" class="btn btn-dark btn-sm font-weight-bold px-3 py-1" style="border-radius: 6px; background-color: #0f172a; border-color: #0f172a;">
                    Ir a Configuración de equipo
                  </a>
                </div>
              <?php else: ?>
                <?php foreach ($team_switch_members as $tm):
                  $is_current = ($active_member_id === intval($tm->id));
                  $bg = $avatar_palette[intval($tm->id) % count($avatar_palette)];
                  $tm_parts = preg_split('/\s+/', trim($tm->name));
                  $initials = strtoupper(substr($tm_parts[0] ?? 'I', 0, 1) . substr($tm_parts[1] ?? '', 0, 1));
                ?>
                  <a href="./?action=access&opt=switchuser&member_id=<?php echo intval($tm->id); ?>&return_to=<?php echo urlencode($return_target); ?>"
                     class="list-group-item list-group-item-action mb-2 rounded border d-flex align-items-center justify-content-between p-3 <?php echo $is_current ? 'shadow-sm' : ''; ?>"
                     style="<?php echo $is_current ? 'background-color: #eef2ff; border: 1.5px solid #6366f1 !important;' : 'background-color: #ffffff; border: 1.5px solid #cbd5e1;'; ?> transition: all 0.15s ease;">
                    <div class="d-flex align-items-center">
                      <?php if (!empty($tm->image) && file_exists($tm->image)): ?>
                        <img src="<?php echo htmlspecialchars($tm->image); ?>" alt="<?php echo htmlspecialchars($tm->name); ?>" class="mr-3 flex-shrink-0" style="width: 44px; height: 44px; border-radius: 10px; object-fit: cover; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                      <?php else: ?>
                        <div class="mr-3 font-weight-bold text-white d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; border-radius: 10px; background-color: <?php echo $bg; ?>; font-size: 0.95rem; box-shadow: 0 2px 6px rgba(0,0,0,0.12);">
                          <?php echo htmlspecialchars($initials ?: 'I'); ?>
                        </div>
                      <?php endif; ?>
                      <div>
                        <div class="font-weight-bold" style="color: #0f172a; font-size: 0.95rem;">
                          <?php echo htmlspecialchars($tm->name); ?>
                        </div>
                        <div class="small font-weight-bold" style="color: #475569; font-size: 0.76rem;">
                          <?php echo htmlspecialchars($tm->getRoleTitle()); ?>
                        </div>
                        <div class="text-muted" style="font-size: 0.72rem;">
                          Integrante de <span class="font-weight-bold"><?php echo htmlspecialchars($current_user->name); ?></span>
                        </div>
                      </div>
                    </div>
                    <div class="text-right">
                      <?php if ($is_current): ?>
                        <span class="badge text-white font-weight-bold px-3 py-2" style="background-color: #4338ca; border-radius: 6px; font-size: 0.75rem;">
                          Sesión Actual
                        </span>
                      <?php else: ?>
                        <span class="btn btn-sm btn-outline-primary font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.78rem;">
                          Cambiar &rarr;
                        </span>
                      <?php endif; ?>
                    </div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          <?php else: ?>
          <?php
            if (intval($current_user->kind) === 1) {
              $all_switch_users = array_filter(UserData::getAll(), function($switch_user) {
                return intval($switch_user->kind) !== 3;
              });
            } else {
              $switchback_admin = UserData::getById($_SESSION["switcher_admin_id"]);
              $all_switch_users = $switchback_admin ? array($switchback_admin) : array();
            }
            $cur_uid = isset($_SESSION["user_id"]) ? intval($_SESSION["user_id"]) : 0;
            $avatar_bg = [
              1 => '#4f46e5',
              2 => '#0284c7',
              3 => '#059669',
              4 => '#d97706',
              5 => '#7c3aed'
            ];
          ?>
          <div class="list-group">
            <?php foreach ($all_switch_users as $su): 
              $is_current = ($su->id == $cur_uid);
              $bg = isset($avatar_bg[$su->id]) ? $avatar_bg[$su->id] : '#475569';
              $initials = strtoupper(substr($su->name, 0, 1) . substr($su->lastname, 0, 1));
            ?>
              <a href="./?action=access&opt=switchuser&user_id=<?php echo $su->id; ?>&return_to=<?php echo urlencode($return_target); ?>" 
                 class="list-group-item list-group-item-action mb-2 rounded border d-flex align-items-center justify-content-between p-3 <?php echo $is_current ? 'shadow-sm' : ''; ?>" 
                 style="<?php echo $is_current ? 'background-color: #eef2ff; border: 1.5px solid #6366f1 !important;' : 'background-color: #ffffff; border: 1.5px solid #cbd5e1;'; ?> transition: all 0.15s ease;">
                <div class="d-flex align-items-center">
                  <?php if (!empty($su->image) && file_exists($su->image)): ?>
                    <img src="<?php echo htmlspecialchars($su->image); ?>" alt="<?php echo htmlspecialchars($su->name); ?>" class="mr-3 flex-shrink-0" style="width: 44px; height: 44px; border-radius: 10px; object-fit: cover; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                  <?php else: ?>
                    <div class="mr-3 font-weight-bold text-white d-flex align-items-center justify-content-center flex-shrink-0" 
                         style="width: 44px; height: 44px; border-radius: 10px; background-color: <?php echo $bg; ?>; font-size: 0.95rem; box-shadow: 0 2px 6px rgba(0,0,0,0.12);">
                      <?php echo $initials; ?>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div class="font-weight-bold" style="color: #0f172a; font-size: 0.95rem;">
                      <?php echo htmlspecialchars($su->name . " " . $su->lastname); ?>
                    </div>
                    <div class="small font-weight-bold" style="color: #475569; font-size: 0.76rem;">
                      <?php echo htmlspecialchars($su->getRoleTitle()); ?>
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                      Usuario: <span class="font-monospace font-weight-bold"><?php echo htmlspecialchars($su->username); ?></span>
                    </div>
                  </div>
                </div>
                <div class="text-right">
                  <?php if ($is_current): ?>
                    <span class="badge text-white font-weight-bold px-3 py-2" style="background-color: #4338ca; border-radius: 6px; font-size: 0.75rem;">
                      Sesión Actual
                    </span>
                  <?php else: ?>
                    <span class="btn btn-sm btn-outline-primary font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.78rem;">
                      Cambiar &rarr;
                    </span>
                  <?php endif; ?>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="modal-footer py-2 px-3 bg-white border-top d-flex justify-content-between align-items-center">
          <?php if ($is_team_session): ?>
            <a href="./?view=teamsettings" class="btn btn-link btn-sm font-weight-bold p-0" style="font-size: 0.8rem;">
              + Gestionar integrantes
            </a>
          <?php else: ?>
            <span></span>
          <?php endif; ?>
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">
            Cancelar
          </button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

  <!-- Modal Compartir Link del Portal de Solicitudes -->
  <div class="modal fade" id="modalSharePortal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 580px;">
      <div class="modal-content shadow-lg border-0" style="border-radius: 14px; overflow: hidden;">
        <div class="modal-header py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff;">
          <div class="d-flex align-items-center">
            <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; border-radius: 8px; background: rgba(34, 197, 94, 0.2); border: 1px solid rgba(134, 239, 172, 0.4);">
              <svg class="c-icon" style="width: 20px; height: 20px; color: #4ade80;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-share-alt"></use>
              </svg>
            </div>
            <div>
              <h5 class="modal-title font-weight-bold mb-0" style="font-size: 1.05rem;">
                Compartir Link de Registro
              </h5>
              <small style="color: #94a3b8; font-size: 0.78rem;">
                Portal público para que usuarios externos registren requerimientos y solicitudes
              </small>
            </div>
          </div>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar" style="opacity: 0.85;">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body p-4 bg-light">
          <?php if ($is_team_session): ?>
            <!-- Vista para cuenta de equipo -->
            <div class="card p-3 mb-3 bg-white border shadow-sm" style="border-radius: 10px;">
              <div class="d-flex align-items-center mb-3">
                <div class="mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #ffffff; font-weight: 800; font-size: 0.85rem; overflow: hidden;">
                  <?php 
                    if (!empty($header_team_avatar) && file_exists($header_team_avatar)) {
                      echo '<img src="'.htmlspecialchars($header_team_avatar).'" style="width:100%;height:100%;object-fit:cover;">';
                    } else {
                      echo htmlspecialchars($header_team_initials);
                    }
                  ?>
                </div>
                <div>
                  <div class="font-weight-bold text-dark" style="font-size: 0.95rem;">
                    <?php echo htmlspecialchars($header_team_name); ?>
                  </div>
                  <span class="badge badge-light border text-success font-weight-bold" style="font-size: 0.7rem;">Link exclusivo de tu equipo</span>
                </div>
              </div>

              <label class="small text-muted font-weight-bold text-uppercase mb-1">Enlace de Registro y Portal:</label>
              <div class="input-group mb-2">
                <input type="text" id="shareTeamLinkInput" class="form-control font-weight-bold text-primary" value="<?php echo htmlspecialchars($my_share_url); ?>" readonly style="background-color: #f8fafc; font-size: 0.88rem;">
                <div class="input-group-append">
                  <button type="button" class="btn btn-success font-weight-bold px-3 d-flex align-items-center" onclick="copyShareLink('shareTeamLinkInput', this)">
                    <svg class="c-icon mr-1" style="width: 14px; height: 14px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-copy"></use></svg>
                    <span>Copiar</span>
                  </button>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap" style="gap: 8px;">
                <small class="text-muted">Cualquier solicitud ingresada por este link llegará directo a su mesa de trabajo.</small>
                <a href="<?php echo htmlspecialchars($my_share_url); ?>" target="_blank" class="btn btn-sm btn-outline-primary font-weight-bold px-3 py-1 flex-shrink-0" style="border-radius: 6px; font-size: 0.78rem;">
                  Probar Link &rarr;
                </a>
              </div>
            </div>

          <?php else: ?>
            <!-- Vista para cuenta Administradora / Transformación Digital -->
            <div class="card p-3 mb-3 bg-white border shadow-sm" style="border-radius: 10px;">
              <div class="d-flex align-items-center mb-2">
                <div class="mr-2 font-weight-bold text-dark" style="font-size: 0.9rem;">
                  Portal General (Transformación Digital):
                </div>
                <span class="badge badge-primary px-2 py-0" style="font-size: 0.7rem;">Default</span>
              </div>
              <div class="input-group mb-2">
                <input type="text" id="shareAdminGeneralLink" class="form-control font-weight-bold text-primary" value="<?php echo htmlspecialchars($my_share_url); ?>" readonly style="background-color: #f8fafc; font-size: 0.88rem;">
                <div class="input-group-append">
                  <button type="button" class="btn btn-success font-weight-bold px-3 d-flex align-items-center" onclick="copyShareLink('shareAdminGeneralLink', this)">
                    <svg class="c-icon mr-1" style="width: 14px; height: 14px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-copy"></use></svg>
                    <span>Copiar</span>
                  </button>
                </div>
              </div>
              <div class="text-right">
                <a href="<?php echo htmlspecialchars($my_share_url); ?>" target="_blank" class="btn btn-sm btn-outline-primary font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.78rem;">
                  Abrir portal general &rarr;
                </a>
              </div>
            </div>

            <!-- Listado de enlaces específicos para cada equipo formado -->
            <div class="card p-3 bg-white border shadow-sm" style="border-radius: 10px;">
              <div class="font-weight-bold text-dark mb-2" style="font-size: 0.9rem;">
                Links específicos por Equipo Formado:
              </div>
              <p class="text-muted small mb-3">Cada grupo cuenta con su propio link personalizado. Las solicitudes registradas a través de su enlace quedarán asociadas exclusivamente a ese equipo:</p>

              <?php if (empty($all_registered_teams)): ?>
                <div class="text-center py-3 text-muted small border rounded">No hay otros equipos registrados aún.</div>
              <?php else: ?>
                <div class="list-group" style="max-height: 280px; overflow-y: auto;">
                  <?php foreach ($all_registered_teams as $idx => $tTeam):
                    $team_share_url = $portal_origin . "?view=externalreport&team_id=" . $tTeam->id;
                    $team_inp_id = "shareTeamLink_" . $tTeam->id;
                    $t_initials = strtoupper(substr(trim($tTeam->name), 0, 2)) ?: "EQ";
                  ?>
                    <div class="list-group-item p-2 mb-2 rounded border bg-light">
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center text-truncate mr-2">
                          <div class="mr-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 26px; height: 26px; border-radius: 5px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #ffffff; font-weight: 800; font-size: 0.7rem; overflow: hidden;">
                            <?php if (!empty($tTeam->image) && file_exists($tTeam->image)): ?>
                              <img src="<?php echo htmlspecialchars($tTeam->image); ?>" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                              <?php echo htmlspecialchars($t_initials); ?>
                            <?php endif; ?>
                          </div>
                          <strong class="text-dark font-weight-bold text-truncate" style="font-size: 0.88rem;"><?php echo htmlspecialchars($tTeam->name); ?></strong>
                        </div>
                        <a href="<?php echo htmlspecialchars($team_share_url); ?>" target="_blank" class="btn btn-sm btn-link p-0 font-weight-bold text-primary" style="font-size: 0.75rem;">
                          Ver portal &rarr;
                        </a>
                      </div>
                      <div class="input-group input-group-sm">
                        <input type="text" id="<?php echo $team_inp_id; ?>" class="form-control font-weight-bold text-muted bg-white" value="<?php echo htmlspecialchars($team_share_url); ?>" readonly style="font-size: 0.78rem;">
                        <div class="input-group-append">
                          <button type="button" class="btn btn-outline-success font-weight-bold px-2" onclick="copyShareLink('<?php echo $team_inp_id; ?>', this)">
                            Copiar
                          </button>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="modal-footer py-2 px-3 bg-white border-top d-flex justify-content-end">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">
            Cerrar
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
  function copyShareLink(inputId, btn) {
    var copyText = document.getElementById(inputId);
    if (!copyText) return;
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value).then(function() {
      var originalHtml = $(btn).html();
      $(btn).removeClass('btn-success btn-outline-success').addClass('btn-dark').html('<span>¡Copiado!</span>');
      setTimeout(function() {
        $(btn).removeClass('btn-dark').addClass(originalHtml.indexOf('outline') !== -1 ? 'btn-outline-success' : 'btn-success').html(originalHtml);
      }, 1800);
    }).catch(function() {
      alert('Enlace copiado: ' + copyText.value);
    });
  }
  </script>
<?php endif; ?>
    <!-- CoreUI and necessary plugins-->
    <script src="vendors/@coreui/coreui-pro/js/coreui.bundle.min.js"></script>
    <script src="vendors/@coreui/icons/js/svgxuse.min.js"></script>
    <script src="vendors/@coreui/chartjs/js/coreui-chartjs.bundle.js"></script>
    <script src="vendors/@coreui/utils/js/coreui-utils.js"></script>
    <script src="vendors/datatables.net/js/jquery.dataTables.js"></script>
    <script src="vendors/datatables.net-bs4/js/dataTables.bootstrap4.min.js"></script>
    <script src="vendors/select2/js/select2.min.js"></script>

    <!-- Lanzador de Ventana de Aplicacion Standalone Global -->
    <script>
    function launchAppWindow(url, title) {
      var width = 1380;
      var height = 880;
      var left = Math.max(0, Math.floor((screen.width - width) / 2));
      var top = Math.max(0, Math.floor((screen.height - height) / 2));
      var windowFeatures = 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',scrollbars=yes,resizable=yes,status=no,toolbar=no,menubar=no,location=yes';
      var windowName = 'app_win_' + (title || 'app').replace(/[^a-zA-Z0-9]/g, '_');
      var appWindow = window.open(url, windowName, windowFeatures);
      if (appWindow) {
        appWindow.focus();
      } else {
        window.open(url, '_blank');
      }
    }
    </script>
</body>
</html>
