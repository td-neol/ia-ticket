<?php
// settings-action.php
// Procesamiento de ajustes de equipo e integrantes

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
    exit;
}
if (UserData::isTeamAccount()) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$opt = isset($_GET["opt"]) ? $_GET["opt"] : "";

if ($opt === "updateteam") {
    if (isset($_POST["team_name"]) && trim($_POST["team_name"]) !== "") {
        $tname = trim($_POST["team_name"]);
        $existing = SettingData::getByPreffix("team_name");
        if ($existing) {
            SettingData::updateValFromName("team_name", $tname);
        } else {
            $s = new SettingData();
            $s->name = "team_name";
            $s->label = "Nombre del Equipo";
            $s->val = $tname;
            $s->add();
        }
    }

    if (isset($_POST["team_password"]) && trim($_POST["team_password"]) !== "") {
        $tpass = trim($_POST["team_password"]);
        $existing = SettingData::getByPreffix("team_password");
        if ($existing) {
            SettingData::updateValFromName("team_password", $tpass);
        } else {
            $s = new SettingData();
            $s->name = "team_password";
            $s->label = "Contraseña del Equipo";
            $s->val = $tpass;
            $s->add();
        }
    }

    // Avatar del equipo
    if (isset($_FILES["team_avatar"]) && $_FILES["team_avatar"]["error"] === UPLOAD_ERR_OK) {
        $upload_dir = "assets/attachments/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES["team_avatar"]["name"], PATHINFO_EXTENSION));
        if (in_array($ext, ["jpg", "jpeg", "png", "webp", "gif", "svg"])) {
            $filename = "team_avatar_" . time() . "_" . rand(100, 999) . "." . $ext;
            $target = $upload_dir . $filename;
            if (move_uploaded_file($_FILES["team_avatar"]["tmp_name"], $target)) {
                $existing = SettingData::getByPreffix("team_avatar");
                if ($existing) {
                    SettingData::updateValFromName("team_avatar", $target);
                } else {
                    $s = new SettingData();
                    $s->name = "team_avatar";
                    $s->label = "Avatar del Equipo";
                    $s->val = $target;
                    $s->add();
                }
            }
        }
    }

    Core::redir("./?view=settings&saved=team");

} else if ($opt === "updatedev") {
    $dev_id = isset($_POST["dev_id"]) ? intval($_POST["dev_id"]) : 0;
    $dev = UserData::getById($dev_id);
    if ($dev) {
        if (isset($_POST["name"])) $dev->name = trim($_POST["name"]);
        if (isset($_POST["lastname"])) $dev->lastname = trim($_POST["lastname"]);
        if (isset($_POST["username"])) $dev->username = trim($_POST["username"]);
        if (isset($_POST["email"])) $dev->email = trim($_POST["email"]);
        if (isset($_POST["role_title"])) $dev->role_title = trim($_POST["role_title"]);

        // Avatar del dev
        if (isset($_FILES["dev_avatar"]) && $_FILES["dev_avatar"]["error"] === UPLOAD_ERR_OK) {
            $upload_dir = "assets/attachments/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES["dev_avatar"]["name"], PATHINFO_EXTENSION));
            if (in_array($ext, ["jpg", "jpeg", "png", "webp", "gif"])) {
                $filename = "dev_avatar_" . $dev->id . "_" . time() . "." . $ext;
                $target = $upload_dir . $filename;
                if (move_uploaded_file($_FILES["dev_avatar"]["tmp_name"], $target)) {
                    $dev->image = $target;
                }
            }
        }

        $dev->update();
    }

    Core::redir("./?view=settings&saved=dev&dev_id=" . $dev_id);

} else if ($opt === "adddev") {
    $dev = new UserData();
    $dev->name = isset($_POST["name"]) ? trim($_POST["name"]) : "";
    $dev->lastname = isset($_POST["lastname"]) ? trim($_POST["lastname"]) : "";
    $dev->username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
    $dev->email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $dev->role_title = isset($_POST["role_title"]) ? trim($_POST["role_title"]) : "";

    $raw_pass = !empty($_POST["password"]) ? trim($_POST["password"]) : "admin";
    $dev->password = sha1(md5($raw_pass));
    $dev->status = 1;
    $dev->kind = 2;
    $dev->image = "";

    // Avatar del dev
    if (isset($_FILES["dev_avatar"]) && $_FILES["dev_avatar"]["error"] === UPLOAD_ERR_OK) {
        $upload_dir = "assets/attachments/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES["dev_avatar"]["name"], PATHINFO_EXTENSION));
        if (in_array($ext, ["jpg", "jpeg", "png", "webp", "gif"])) {
            $filename = "dev_avatar_new_" . time() . "_" . rand(100, 999) . "." . $ext;
            $target = $upload_dir . $filename;
            if (move_uploaded_file($_FILES["dev_avatar"]["tmp_name"], $target)) {
                $dev->image = $target;
            }
        }
    }

    $dev->add();
    Core::redir("./?view=settings&saved=newdev");

} else if ($opt === "deleteteam") {
    SettingData::updateValFromName("team_name", "Transformación Digital");
    SettingData::updateValFromName("team_avatar", "");
    SettingData::updateValFromName("team_password", "");
    Core::redir("./?view=settings&reset=team");

} else if ($opt === "add") {
    $set = new SettingData();
    $set->name = $_POST['name'];
    $set->label = $_POST['label'];
    $set->val = $_POST['val'];
    $set->add();
    Core::redir("./?view=settings&opt=all");

} else if ($opt === "update") {
    foreach ($_POST as $p => $k) {
        SettingData::updateValFromName($p, $k);
    }
    Core::redir("./?view=settings&opt=all");

} else {
    Core::redir("./?view=settings");
}
?>
