<?php
// portalsettings-action.php
// Guarda la personalización visual y campos de captura del portal de solicitudes del equipo

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    exit("Sesión no autorizada");
}

$current_user = UserData::getById($_SESSION["user_id"]);
$is_admin = ($current_user && intval($current_user->kind) === 1);
$is_team = UserData::isTeamAccount();

if (!$is_admin && !$is_team) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$opt = isset($_GET["opt"]) ? $_GET["opt"] : "save";

// Determinar el equipo objetivo
$target_team_id = 0;
if ($is_team) {
    $target_team_id = UserData::getCurrentTeamId();
} else if ($is_admin) {
    $target_team_id = intval($_POST["team_id"] ?? $_GET["team_id"] ?? 0);
}

$cfg = TeamPortalConfigData::getByTeamId($target_team_id);

if ($opt === "save" && $_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Manejo de Logotipo
    if (isset($_POST["remove_logo"]) && $_POST["remove_logo"] === "1") {
        $cfg->portal_logo = "";
    } else if (isset($_FILES["portal_logo"]) && $_FILES["portal_logo"]["error"] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES["portal_logo"]["tmp_name"];
        $file_name = $_FILES["portal_logo"]["name"];
        $file_size = $_FILES["portal_logo"]["size"];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed = ["png", "jpg", "jpeg", "webp", "svg"];
        if (in_array($ext, $allowed, true) && $file_size <= 3 * 1024 * 1024) {
            $dest_dir = "assets/attachments/";
            if (!is_dir($dest_dir)) {
                @mkdir($dest_dir, 0777, true);
            }
            $target_file = $dest_dir . "portal_logo_" . $target_team_id . "_" . time() . "." . $ext;
            if (move_uploaded_file($file_tmp, $target_file)) {
                $cfg->portal_logo = $target_file;
            }
        }
    }

    // 2. Textos de Identidad y Cabecera
    $cfg->portal_title = trim($_POST["portal_title"] ?? "");
    $cfg->portal_subtitle = trim($_POST["portal_subtitle"] ?? "");

    // 3. Colores y Degradado
    $p_color = trim($_POST["primary_color"] ?? "#321fdb");
    if (preg_match('/^#[a-fA-F0-9]{6}$/', $p_color)) {
        $cfg->primary_color = $p_color;
    }

    $bg_start = trim($_POST["hero_bg_start"] ?? "#0f172a");
    $bg_mid   = trim($_POST["hero_bg_mid"] ?? "#1e1b4b");
    $bg_end   = trim($_POST["hero_bg_end"] ?? "#172554");
    if (preg_match('/^#[a-fA-F0-9]{6}$/', $bg_start)) $cfg->hero_bg_start = $bg_start;
    if (preg_match('/^#[a-fA-F0-9]{6}$/', $bg_mid))   $cfg->hero_bg_mid = $bg_mid;
    if (preg_match('/^#[a-fA-F0-9]{6}$/', $bg_end))   $cfg->hero_bg_end = $bg_end;

    // 4. Tarjetas de Requerimiento (Paso 1)
    $cfg->cards_section_title = trim($_POST["cards_section_title"] ?? "");
    
    if (isset($_POST["categories"]) && is_array($_POST["categories"])) {
        $custom_cats = [];
        foreach ($_POST["categories"] as $idx => $cat_row) {
            $c_title = trim($cat_row["title"] ?? "");
            $c_desc  = trim($cat_row["desc"] ?? "");
            $c_id    = intval($cat_row["category_id"] ?? 6);
            if (!empty($c_title)) {
                $custom_cats[] = [
                    "id" => count($custom_cats) + 1,
                    "category_id" => $c_id,
                    "title" => $c_title,
                    "desc" => $c_desc
                ];
            }
        }
        if (!empty($custom_cats)) {
            $cfg->categories_config = json_encode($custom_cats, JSON_UNESCAPED_UNICODE);
        }
    }

    // 5. Campos de Captura y Descripción
    $cfg->desc_field_title = trim($_POST["desc_field_title"] ?? "");
    $cfg->desc_field_placeholder = trim($_POST["desc_field_placeholder"] ?? "");

    // Campo adicional personalizado
    $cfg->custom_field_enabled = isset($_POST["custom_field_enabled"]) && $_POST["custom_field_enabled"] == "1" ? 1 : 0;
    $cfg->custom_field_label = trim($_POST["custom_field_label"] ?? "");
    $cfg->custom_field_placeholder = trim($_POST["custom_field_placeholder"] ?? "");

    $cfg->save();

    $teamParam = ($is_admin && $target_team_id > 0) ? "&team_id=" . $target_team_id : "";
    Core::redir("./?view=portalsettings" . $teamParam . "&saved=1");
}

if ($opt === "reset_categories") {
    $cfg->categories_config = "";
    $cfg->save();
    $teamParam = ($is_admin && $target_team_id > 0) ? "&team_id=" . $target_team_id : "";
    Core::redir("./?view=portalsettings" . $teamParam . "&saved=categories_reset");
}
?>
