<?php
// portalsettings-view.php
// Panel de Personalización del Portal de Solicitudes Externo (Logo, Colores, Tarjetas y Campos)

if (!isset($_SESSION["user_id"])) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$current_user = UserData::getById($_SESSION["user_id"]);
$is_admin = ($current_user && intval($current_user->kind) === 1);
$is_team = UserData::isTeamAccount();

if (!$is_admin && !$is_team) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$target_team_id = 0;
if ($is_team) {
    $target_team_id = UserData::getCurrentTeamId();
} else if ($is_admin) {
    $target_team_id = intval($_GET["team_id"] ?? 0);
}

$team_account = ($target_team_id > 0) ? UserData::getById($target_team_id) : null;
$team_name = $team_account ? trim($team_account->name) : "Transformación Digital";
$team_avatar = $team_account ? $team_account->image : "";

$cfg = TeamPortalConfigData::getByTeamId($target_team_id);
$categories = $cfg->getParsedCategories();
$all_db_categories = CategoryData::getAll();
$all_teams = $is_admin ? UserData::getAllTeams() : [];

$saved = isset($_GET["saved"]) && is_string($_GET["saved"]) ? $_GET["saved"] : "";
$portal_url = "./?view=externalreport" . ($target_team_id > 0 ? "&team_id=" . $target_team_id : "");

// Valores actuales o predeterminados
$curr_title = !empty($cfg->portal_title) ? $cfg->portal_title : "Desarrollo de Soluciones & Solicitudes";
$curr_subtitle = !empty($cfg->portal_subtitle) ? $cfg->portal_subtitle : "Portal institucional de iniciativas, requerimientos y seguimiento para " . $team_name;
$curr_pcolor = !empty($cfg->primary_color) ? $cfg->primary_color : "#321fdb";
$curr_bg_start = !empty($cfg->hero_bg_start) ? $cfg->hero_bg_start : "#0f172a";
$curr_bg_mid   = !empty($cfg->hero_bg_mid) ? $cfg->hero_bg_mid : "#1e1b4b";
$curr_bg_end   = !empty($cfg->hero_bg_end) ? $cfg->hero_bg_end : "#172554";

$curr_cards_title = !empty($cfg->cards_section_title) ? $cfg->cards_section_title : "1. Selecciona el tipo de solución que mejor describe el requerimiento:";
$curr_desc_title  = !empty($cfg->desc_field_title) ? $cfg->desc_field_title : "Descripción del Proceso Actual y Problema *";
$curr_desc_ph     = !empty($cfg->desc_field_placeholder) ? $cfg->desc_field_placeholder : "Explique brevemente qué pasos manuales se realizan hoy, los cuellos de botella y qué se espera obtener con la solución digital...";

$curr_cf_enabled = intval($cfg->custom_field_enabled ?? 0);
$curr_cf_label   = !empty($cfg->custom_field_label) ? $cfg->custom_field_label : "Área o Planta Solicitante";
$curr_cf_ph      = !empty($cfg->custom_field_placeholder) ? $cfg->custom_field_placeholder : "Ej. Planta Cruz Azul Tula / Almacén Central";
?>

<div class="container-fluid px-0 px-md-3 py-2">

  <!-- Encabezado Estilo Vercel -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap pb-3 border-bottom" style="border-bottom: 1.5px solid #e2e8f0 !important; gap: 12px;">
    <div>
      <div class="d-flex align-items-center mb-1" style="gap: 8px;">
        <span class="badge" style="background-color: #ecfdf5; color: #047857; font-weight: 700; border: 1px solid #a7f3d0; font-size: 0.72rem; padding: 3px 8px; border-radius: 6px;">
          Portal Externo
        </span>
        <span class="text-muted small">&bull;</span>
        <span class="text-muted small font-weight-bold"><?php echo htmlspecialchars($team_name); ?></span>
      </div>
      <h3 class="font-weight-bold text-dark mb-0" style="letter-spacing: -0.02em;">
        Personalización del Portal de Solicitudes
      </h3>
      <p class="text-muted mb-0 small mt-1">
        Personaliza el logotipo, la paleta de colores, las tarjetas de requerimientos y los campos del formulario para tu equipo.
      </p>
    </div>

    <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
      <a href="<?php echo htmlspecialchars($portal_url); ?>" target="_blank" class="btn btn-outline-primary btn-sm font-weight-bold px-3 py-2 d-flex align-items-center" style="border-radius: 8px; font-size: 0.84rem;">
        <svg class="c-icon mr-1" style="width: 14px; height: 14px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use></svg>
        <span>Ver Portal en Vivo</span>
      </a>
      <button type="submit" form="formPortalSettings" class="btn btn-primary btn-sm font-weight-bold px-4 py-2 shadow-sm d-flex align-items-center" style="border-radius: 8px; font-size: 0.84rem; background-color: #0f172a; border-color: #0f172a;">
        <svg class="c-icon mr-1" style="width: 14px; height: 14px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-check"></use></svg>
        <span>Guardar Cambios</span>
      </button>
    </div>
  </div>

  <?php if ($is_admin): ?>
    <!-- Selector de Equipo para Administradores -->
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
      <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
        <div class="d-flex align-items-center">
          <svg class="c-icon text-primary mr-2" style="width: 20px; height: 20px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-people"></use></svg>
          <div>
            <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">Seleccionar Célula / Equipo a Configurar:</div>
            <div class="small text-muted">Como administrador puedes ajustar el portal de cualquier equipo registrado.</div>
          </div>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
          <select class="form-control font-weight-bold text-dark" onchange="window.location.href='./?view=portalsettings&team_id=' + this.value;" style="min-width: 260px; height: 40px; border-radius: 8px;">
            <option value="0" <?php echo ($target_team_id === 0) ? 'selected' : ''; ?>>Portal General (Transformación Digital)</option>
            <?php foreach ($all_teams as $tmItem): ?>
              <option value="<?php echo $tmItem->id; ?>" <?php echo ($target_team_id === intval($tmItem->id)) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($tmItem->name); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($saved === "1"): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #ecfdf5; color: #047857; border-left: 4px solid #10b981 !important; border-radius: 8px;">
      <svg class="c-icon mr-2 flex-shrink-0" style="width: 20px; height: 20px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-check-circle"></use></svg>
      <div>
        <strong class="font-weight-bold">¡Configuración guardada exitosamente!</strong> Los cambios en colores, tarjetas y campos ya están activos en el portal público de tu equipo.
      </div>
    </div>
  <?php elseif ($saved === "categories_reset"): ?>
    <div class="alert alert-info border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #eff6ff; color: #1e40af; border-left: 4px solid #3b82f6 !important; border-radius: 8px;">
      <svg class="c-icon mr-2 flex-shrink-0" style="width: 20px; height: 20px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-info"></use></svg>
      <div>Las tarjetas del paso 1 se han restablecido a los valores predeterminados.</div>
    </div>
  <?php endif; ?>

  <form method="post" action="./?action=portalsettings&opt=save" enctype="multipart/form-data" id="formPortalSettings">
    <input type="hidden" name="team_id" value="<?php echo $target_team_id; ?>">

    <!-- VISTA PREVIA DINÁMICA DEL ENCABEZADO HERO -->
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important; overflow: hidden;">
      <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
        <div class="font-weight-bold text-dark d-flex align-items-center" style="font-size: 0.95rem;">
          <svg class="c-icon mr-2 text-primary" style="width: 18px; height: 18px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-tv"></use></svg>
          Vista Previa en Tiempo Real de la Cabecera del Portal
        </div>
        <span class="badge badge-light border text-muted">Vista del Solicitante</span>
      </div>
      <div class="card-body p-4 bg-light">
        <div id="heroPreviewBox" class="p-4 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, <?php echo $curr_bg_start; ?> 0%, <?php echo $curr_bg_mid; ?> 60%, <?php echo $curr_bg_end; ?> 100%); color: #ffffff; border-bottom: 3px solid <?php echo $curr_pcolor; ?>; transition: all 0.2s ease;">
          <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div>
              <div class="d-inline-flex align-items-center mb-2 px-3 py-1" style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25); border-radius: 20px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;">
                <span id="previewLogoContainer" class="mr-2" style="display: <?php echo (!empty($cfg->portal_logo) || !empty($team_avatar)) ? 'inline-block' : 'none'; ?>;">
                  <img id="previewLogoImg" src="<?php echo htmlspecialchars(!empty($cfg->portal_logo) ? $cfg->portal_logo : $team_avatar); ?>" style="width: 18px; height: 18px; border-radius: 3px; object-fit: cover;">
                </span>
                <span id="previewTeamName"><?php echo htmlspecialchars($team_name); ?></span> &bull; Portal de Solicitudes
              </div>
              <h2 id="previewPortalTitle" class="font-weight-bold mb-1" style="font-size: 1.35rem; color: #ffffff; letter-spacing: -0.02em;">
                <?php echo htmlspecialchars($curr_title); ?>
              </h2>
              <p id="previewPortalSubtitle" class="mb-0 small" style="color: #cbd5e1; max-width: 650px;">
                <?php echo htmlspecialchars($curr_subtitle); ?>
              </p>
            </div>
            <div class="mt-3 mt-md-0 text-md-right">
              <div class="btn-group p-1 bg-white rounded-pill shadow-sm" style="border: 1px solid rgba(255,255,255,0.25);">
                <button type="button" class="btn btn-sm rounded-pill font-weight-bold px-3 py-2 text-white" id="previewBtnSample" style="background-color: <?php echo $curr_pcolor; ?>; border-color: <?php echo $curr_pcolor; ?>;">
                  Registrar Solicitud
                </button>
                <button type="button" class="btn btn-sm btn-light rounded-pill font-weight-bold px-3 py-2 text-muted">
                  Consultar Seguimiento
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- SECCIÓN 1: IDENTIDAD VISUAL Y LOGOTIPO -->
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
      <div class="card-header bg-white py-3 px-4 border-bottom">
        <h5 class="font-weight-bold text-dark mb-0" style="font-size: 1rem;">
          1. Identidad Visual y Logotipo
        </h5>
        <small class="text-muted">Define el logo y los textos institucionales que verán los usuarios.</small>
      </div>
      <div class="card-body p-4">
        <div class="row">
          <!-- Logotipo del Portal -->
          <div class="col-md-4 mb-3">
            <label class="font-weight-bold small text-muted text-uppercase mb-2">Logotipo del Portal:</label>
            <div class="d-flex align-items-center mb-3">
              <div id="currentLogoBox" class="d-flex align-items-center justify-content-center mr-3 border rounded shadow-sm" style="width: 72px; height: 72px; background-color: #f8fafc; overflow: hidden; border-color: #cbd5e1 !important;">
                <?php if (!empty($cfg->portal_logo) && file_exists($cfg->portal_logo)): ?>
                  <img src="<?php echo htmlspecialchars($cfg->portal_logo); ?>" id="logoDisplay" style="width:100%;height:100%;object-fit:cover;">
                <?php elseif (!empty($team_avatar) && file_exists($team_avatar)): ?>
                  <img src="<?php echo htmlspecialchars($team_avatar); ?>" id="logoDisplay" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                  <span class="font-weight-bold text-primary" style="font-size: 1.25rem;">
                    <?php echo htmlspecialchars(strtoupper(substr($team_name, 0, 2))); ?>
                  </span>
                <?php endif; ?>
              </div>
              <div>
                <input type="file" name="portal_logo" id="portalLogoInput" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="d-none">
                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold px-3 py-1 mb-1" onclick="$('#portalLogoInput').click();">
                  Subir nuevo logo
                </button>
                <div class="small text-muted" style="font-size: 0.72rem;">PNG, JPG, WEBP o SVG (máx. 3 MB)</div>
                <?php if (!empty($cfg->portal_logo)): ?>
                  <div class="custom-control custom-checkbox mt-1">
                    <input type="checkbox" class="custom-control-input" id="remove_logo" name="remove_logo" value="1">
                    <label class="custom-control-label small text-danger font-weight-bold" for="remove_logo">Usar avatar del equipo</label>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Título y Subtítulo -->
          <div class="col-md-8 mb-3">
            <div class="form-group mb-3">
              <label class="font-weight-bold small text-muted text-uppercase">Título Principal del Portal:</label>
              <input type="text" name="portal_title" id="inputPortalTitle" class="form-control font-weight-bold text-dark" value="<?php echo htmlspecialchars($curr_title); ?>" placeholder="Ej. Solicitudes y Requerimientos de Software" required style="border-radius: 8px;">
            </div>
            <div class="form-group mb-0">
              <label class="font-weight-bold small text-muted text-uppercase">Subtítulo / Mensaje Institucional:</label>
              <input type="text" name="portal_subtitle" id="inputPortalSubtitle" class="form-control" value="<?php echo htmlspecialchars($curr_subtitle); ?>" placeholder="Ej. Portal oficial de recepción de solicitudes para Cruz Azul" style="border-radius: 8px;">
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- SECCIÓN 2: PALETA DE COLORES Y DEGRADADOS -->
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
      <div class="card-header bg-white py-3 px-4 border-bottom">
        <h5 class="font-weight-bold text-dark mb-0" style="font-size: 1rem;">
          2. Paleta de Colores y Estilo Visual
        </h5>
        <small class="text-muted">Elige los tonos corporativos para el botón principal, las tarjetas seleccionadas y el degradado superior.</small>
      </div>
      <div class="card-body p-4">
        <!-- Paletas Predefinidas de 1 Clic -->
        <label class="font-weight-bold small text-muted text-uppercase mb-2">Paletas Rápidas Corporativas:</label>
        <div class="d-flex align-items-center flex-wrap mb-4" style="gap: 8px;">
          <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 preset-btn" data-primary="#2563eb" data-start="#0f172a" data-mid="#1e293b" data-end="#172554" style="border-radius: 8px; background-color: #eff6ff; color: #1d4ed8; border: 1.5px solid #bfdbfe;">
            🔵 Azul Vercel / Pro
          </button>
          <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 preset-btn" data-primary="#0284c7" data-start="#082f49" data-mid="#0c4a6e" data-end="#0369a1" style="border-radius: 8px; background-color: #f0f9ff; color: #0369a1; border: 1.5px solid #bae6fd;">
            🔷 Cruz Azul Tech
          </button>
          <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 preset-btn" data-primary="#059669" data-start="#064e3b" data-mid="#065f46" data-end="#047857" style="border-radius: 8px; background-color: #ecfdf5; color: #047857; border: 1.5px solid #a7f3d0;">
            🟢 Verde Esmeralda
          </button>
          <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 preset-btn" data-primary="#6366f1" data-start="#1e1b4b" data-mid="#312e81" data-end="#4338ca" style="border-radius: 8px; background-color: #eef2ff; color: #4338ca; border: 1.5px solid #c7d2fe;">
            🟣 Púrpura Índigo
          </button>
          <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 preset-btn" data-primary="#dc2626" data-start="#450a0a" data-mid="#7f1d1d" data-end="#991b1b" style="border-radius: 8px; background-color: #fef2f2; color: #b91c1c; border: 1.5px solid #fecaca;">
            🔴 Rojo Neol
          </button>
          <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 preset-btn" data-primary="#d97706" data-start="#451a03" data-mid="#78350f" data-end="#b45309" style="border-radius: 8px; background-color: #fffbeb; color: #b45309; border: 1.5px solid #fde68a;">
            🟠 Ámbar Corporativo
          </button>
          <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 preset-btn" data-primary="#0f172a" data-start="#020617" data-mid="#0f172a" data-end="#1e293b" style="border-radius: 8px; background-color: #f8fafc; color: #0f172a; border: 1.5px solid #cbd5e1;">
            ⚫ Slate Minimalista
          </button>
        </div>

        <div class="row">
          <!-- Color Primario -->
          <div class="col-md-3 mb-3">
            <label class="font-weight-bold small text-muted text-uppercase">Color Primario (Botones y Acentos):</label>
            <div class="input-group">
              <input type="color" id="primaryColorPicker" class="form-control p-1" value="<?php echo htmlspecialchars($curr_pcolor); ?>" style="max-width: 48px; height: 38px; border-radius: 8px 0 0 8px; cursor: pointer;">
              <input type="text" name="primary_color" id="primaryColorInput" class="form-control font-weight-bold font-monospace" value="<?php echo htmlspecialchars($curr_pcolor); ?>" maxlength="7" style="border-radius: 0 8px 8px 0;">
            </div>
            <small class="text-muted">Aplica a botones, bordes activos y firmas.</small>
          </div>

          <!-- Degradado Inicio -->
          <div class="col-md-3 mb-3">
            <label class="font-weight-bold small text-muted text-uppercase">Degradado Inicio (Cabecera):</label>
            <div class="input-group">
              <input type="color" id="heroStartPicker" class="form-control p-1" value="<?php echo htmlspecialchars($curr_bg_start); ?>" style="max-width: 48px; height: 38px; border-radius: 8px 0 0 8px; cursor: pointer;">
              <input type="text" name="hero_bg_start" id="heroStartInput" class="form-control font-weight-bold font-monospace" value="<?php echo htmlspecialchars($curr_bg_start); ?>" maxlength="7" style="border-radius: 0 8px 8px 0;">
            </div>
          </div>

          <!-- Degradado Medio -->
          <div class="col-md-3 mb-3">
            <label class="font-weight-bold small text-muted text-uppercase">Degradado Centro (Cabecera):</label>
            <div class="input-group">
              <input type="color" id="heroMidPicker" class="form-control p-1" value="<?php echo htmlspecialchars($curr_bg_mid); ?>" style="max-width: 48px; height: 38px; border-radius: 8px 0 0 8px; cursor: pointer;">
              <input type="text" name="hero_bg_mid" id="heroMidInput" class="form-control font-weight-bold font-monospace" value="<?php echo htmlspecialchars($curr_bg_mid); ?>" maxlength="7" style="border-radius: 0 8px 8px 0;">
            </div>
          </div>

          <!-- Degradado Fin -->
          <div class="col-md-3 mb-3">
            <label class="font-weight-bold small text-muted text-uppercase">Degradado Final (Cabecera):</label>
            <div class="input-group">
              <input type="color" id="heroEndPicker" class="form-control p-1" value="<?php echo htmlspecialchars($curr_bg_end); ?>" style="max-width: 48px; height: 38px; border-radius: 8px 0 0 8px; cursor: pointer;">
              <input type="text" name="hero_bg_end" id="heroEndInput" class="form-control font-weight-bold font-monospace" value="<?php echo htmlspecialchars($curr_bg_end); ?>" maxlength="7" style="border-radius: 0 8px 8px 0;">
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- SECCIÓN 3: TARJETAS DE TIPOS DE SOLUCIÓN / REQUERIMIENTO (PASO 1) -->
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
      <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
        <div>
          <h5 class="font-weight-bold text-dark mb-0" style="font-size: 1rem;">
            3. Tarjetas de Requerimientos (Paso 1 del Portal)
          </h5>
          <small class="text-muted">Personaliza las 5 tarjetas de tipo de solución para que reflejen los servicios exactos de tu equipo.</small>
        </div>
        <a href="./?action=portalsettings&opt=reset_categories<?php echo ($is_admin && $target_team_id > 0) ? '&team_id='.$target_team_id : ''; ?>" class="btn btn-sm btn-outline-secondary font-weight-bold" onclick="return confirm('¿Restablecer las tarjetas a los valores predeterminados?');">
          Restablecer a valores por defecto
        </a>
      </div>
      <div class="card-body p-4">
        <div class="form-group mb-4">
          <label class="font-weight-bold small text-muted text-uppercase">Título del Paso 1 en el Portal:</label>
          <input type="text" name="cards_section_title" class="form-control font-weight-bold text-dark" value="<?php echo htmlspecialchars($curr_cards_title); ?>" placeholder="1. Selecciona el tipo de solución que mejor describe el requerimiento:" style="border-radius: 8px;">
        </div>

        <div class="row">
          <?php foreach ($categories as $cIdx => $catItem): ?>
            <div class="col-lg-6 col-xl-4 mb-3">
              <div class="card border p-3 bg-light h-100 shadow-sm" style="border-radius: 10px; border: 1.5px solid #cbd5e1 !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <span class="badge badge-dark font-weight-bold px-2 py-1" style="font-size: 0.72rem;">
                    Tarjeta #<?php echo ($cIdx + 1); ?>
                  </span>
                  <small class="text-muted font-weight-bold">ID Cat: #<?php echo intval($catItem["category_id"] ?? 6); ?></small>
                </div>
                <div class="form-group mb-2">
                  <label class="small font-weight-bold text-dark mb-1">Título de la Tarjeta *</label>
                  <input type="text" name="categories[<?php echo $cIdx; ?>][title]" class="form-control form-control-sm font-weight-bold text-primary" value="<?php echo htmlspecialchars($catItem["title"] ?? ""); ?>" required style="border-radius: 6px;">
                </div>
                <div class="form-group mb-2">
                  <label class="small font-weight-bold text-muted mb-1">Descripción Explicativa</label>
                  <textarea name="categories[<?php echo $cIdx; ?>][desc]" rows="2" class="form-control form-control-sm" style="border-radius: 6px; font-size: 0.78rem; resize: none;"><?php echo htmlspecialchars($catItem["desc"] ?? ""); ?></textarea>
                </div>
                <div class="form-group mb-0">
                  <label class="small font-weight-bold text-muted mb-1">Categoría Interna Asociada:</label>
                  <select name="categories[<?php echo $cIdx; ?>][category_id]" class="form-control form-control-sm font-weight-bold" style="border-radius: 6px;">
                    <?php foreach ($all_db_categories as $dbc): ?>
                      <option value="<?php echo $dbc->id; ?>" <?php echo (intval($catItem["category_id"] ?? 6) === intval($dbc->id)) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(explode(':', $dbc->name)[0]); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- SECCIÓN 4: CAMPOS DE CAPTURA Y FORMULARIO -->
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
      <div class="card-header bg-white py-3 px-4 border-bottom">
        <h5 class="font-weight-bold text-dark mb-0" style="font-size: 1rem;">
          4. Campos de Captura y Descripción del Requerimiento
        </h5>
        <small class="text-muted">Personaliza el texto de ayuda del problema y agrega campos específicos si tu equipo lo requiere.</small>
      </div>
      <div class="card-body p-4">
        <!-- Campo de Descripción -->
        <div class="row mb-4 pb-3 border-bottom">
          <div class="col-md-6 mb-3">
            <label class="font-weight-bold small text-muted text-uppercase">Título del Campo de Descripción:</label>
            <input type="text" name="desc_field_title" class="form-control font-weight-bold text-dark" value="<?php echo htmlspecialchars($curr_desc_title); ?>" placeholder="Descripción del Proceso Actual y Problema *" style="border-radius: 8px;">
          </div>
          <div class="col-md-6 mb-3">
            <label class="font-weight-bold small text-muted text-uppercase">Texto de Ayuda / Placeholder:</label>
            <input type="text" name="desc_field_placeholder" class="form-control" value="<?php echo htmlspecialchars($curr_desc_ph); ?>" placeholder="Explique brevemente qué pasos manuales se realizan hoy..." style="border-radius: 8px;">
          </div>
        </div>

        <!-- Campo Adicional Personalizado -->
        <div class="p-3 rounded border bg-light" style="border-radius: 10px; border: 1.5px solid #cbd5e1 !important;">
          <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 8px;">
            <div>
              <h6 class="font-weight-bold text-dark mb-1">Campo Adicional de Captura (Opcional)</h6>
              <div class="small text-muted">Permite solicitar un dato complementario como Planta, Área, Extensión telefónica o Centro de Costos.</div>
            </div>
            <div class="custom-control custom-switch">
              <input type="checkbox" class="custom-control-input" id="custom_field_enabled" name="custom_field_enabled" value="1" <?php echo ($curr_cf_enabled === 1) ? 'checked' : ''; ?>>
              <label class="custom-control-label font-weight-bold text-primary" for="custom_field_enabled">
                Habilitar Campo Adicional
              </label>
            </div>
          </div>

          <div id="customFieldConfigRow" class="row" style="display: <?php echo ($curr_cf_enabled === 1) ? 'flex' : 'none'; ?>;">
            <div class="col-md-6 mb-2">
              <label class="small font-weight-bold text-dark">Etiqueta del Campo Adicional:</label>
              <input type="text" name="custom_field_label" class="form-control form-control-sm font-weight-bold" value="<?php echo htmlspecialchars($curr_cf_label); ?>" placeholder="Ej. Planta o Sucursal Solicitante" style="border-radius: 6px;">
            </div>
            <div class="col-md-6 mb-2">
              <label class="small font-weight-bold text-dark">Texto de Ayuda / Placeholder:</label>
              <input type="text" name="custom_field_placeholder" class="form-control form-control-sm" value="<?php echo htmlspecialchars($curr_cf_ph); ?>" placeholder="Ej. Planta Tula / Turno Matutino" style="border-radius: 6px;">
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Barra Inferior Fija de Guardado -->
    <div class="card p-3 bg-white border shadow-sm mb-5 d-flex flex-row justify-content-between align-items-center" style="border-radius: 12px;">
      <div class="text-muted small">
        Recuerda probar tu portal después de guardar para verificar cómo luce la experiencia de tus solicitantes.
      </div>
      <div class="d-flex align-items-center" style="gap: 10px;">
        <a href="<?php echo htmlspecialchars($portal_url); ?>" target="_blank" class="btn btn-outline-primary btn-sm font-weight-bold px-3 py-2">
          Ver Portal
        </a>
        <button type="submit" class="btn btn-primary font-weight-bold px-4 py-2 shadow-sm" style="background-color: #0f172a; border-color: #0f172a; border-radius: 8px;">
          Guardar Cambios
        </button>
      </div>
    </div>
  </form>
</div>

<script>
$(document).ready(function() {
  // Toggle del campo adicional
  $('#custom_field_enabled').on('change', function() {
    if ($(this).is(':checked')) {
      $('#customFieldConfigRow').slideDown(150);
    } else {
      $('#customFieldConfigRow').slideUp(150);
    }
  });

  // Sincronización de color pickers e inputs HEX
  function syncColor(pickerId, inputId) {
    $('#' + pickerId).on('input change', function() {
      $('#' + inputId).val($(this).val().toUpperCase());
      updateHeroLivePreview();
    });
    $('#' + inputId).on('input change', function() {
      var val = $(this).val();
      if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
        $('#' + pickerId).val(val);
        updateHeroLivePreview();
      }
    });
  }
  syncColor('primaryColorPicker', 'primaryColorInput');
  syncColor('heroStartPicker', 'heroStartInput');
  syncColor('heroMidPicker', 'heroMidInput');
  syncColor('heroEndPicker', 'heroEndInput');

  // Actualización de Vista Previa Hero
  function updateHeroLivePreview() {
    var pColor = $('#primaryColorInput').val() || '#321fdb';
    var start  = $('#heroStartInput').val() || '#0f172a';
    var mid    = $('#heroMidInput').val() || '#1e1b4b';
    var end    = $('#heroEndInput').val() || '#172554';
    var grad   = 'linear-gradient(135deg, ' + start + ' 0%, ' + mid + ' 60%, ' + end + ' 100%)';

    $('#heroPreviewBox').css({
      'background': grad,
      'border-bottom-color': pColor
    });
    $('#previewBtnSample').css({
      'background-color': pColor,
      'border-color': pColor
    });
  }

  // Textos en vivo en el preview
  $('#inputPortalTitle').on('input', function() {
    $('#previewPortalTitle').text($(this).val() || 'Desarrollo de Soluciones & Solicitudes');
  });
  $('#inputPortalSubtitle').on('input', function() {
    $('#previewPortalSubtitle').text($(this).val() || 'Portal institucional de solicitudes');
  });

  // Preview de logo al subir archivo
  $('#portalLogoInput').on('change', function(e) {
    if (this.files && this.files[0]) {
      var reader = new FileReader();
      reader.onload = function(event) {
        $('#logoDisplay').attr('src', event.target.result);
        $('#previewLogoImg').attr('src', event.target.result);
        $('#previewLogoContainer').show();
      };
      reader.readAsDataURL(this.files[0]);
    }
  });

  // Presets de 1 clic
  $('.preset-btn').on('click', function() {
    var p = $(this).data('primary');
    var s = $(this).data('start');
    var m = $(this).data('mid');
    var e = $(this).data('end');

    $('#primaryColorPicker').val(p);
    $('#primaryColorInput').val(p);

    $('#heroStartPicker').val(s);
    $('#heroStartInput').val(s);

    $('#heroMidPicker').val(m);
    $('#heroMidInput').val(m);

    $('#heroEndPicker').val(e);
    $('#heroEndInput').val(e);

    updateHeroLivePreview();
  });
});
</script>
