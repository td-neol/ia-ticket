<?php
// clients-action.php
// Controlador de acciones para Clientes, Áreas de Negocio y Firmas Digitales de Usuarios

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
    exit;
}
if (UserData::isTeamAccount()) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$con = Database::getCon();
$opt = isset($_GET["opt"]) ? $_GET["opt"] : "";
$return_view = "./?view=clients";

// =========================================================================
// 1. ACCIONES DE CLIENTES (SOLICITANTES)
// =========================================================================
if ($opt == "add_client") {
    $name = $con->real_escape_string(trim($_POST["name"] ?? ""));
    $email = $con->real_escape_string(trim($_POST["email"] ?? ""));
    $phone = $con->real_escape_string(trim($_POST["phone"] ?? ""));
    $position = $con->real_escape_string(trim($_POST["position"] ?? ""));
    $project_id = intval($_POST["project_id"] ?? 1);
    $person_id = intval($_POST["person_id"] ?? 1);
    $signature_code = strtoupper($con->real_escape_string(trim($_POST["signature_code"] ?? "")));
    $status = intval($_POST["status"] ?? 1);
    $notes = $con->real_escape_string(trim($_POST["notes"] ?? ""));

    if (empty($signature_code)) {
        $firstWord = preg_replace('/[^A-Za-z0-9]/', '', strtoupper(explode(' ', $name)[0] ?? 'CLI'));
        $signature_code = $firstWord . "-" . date("Y") . "-" . rand(100, 999);
    }

    if (!empty($name) && !empty($email)) {
        $sql = "INSERT INTO legclient (name, email, phone, position, project_id, person_id, signature_code, status, notes, created_at)
                VALUES ('$name', '$email', '$phone', '$position', $project_id, $person_id, '$signature_code', $status, '$notes', NOW())";
        $con->query($sql);

        // Sincronizar o crear la firma en legsignature
        $con->query("INSERT INTO legsignature (signature_code, holder_name, holder_email, holder_type, project_id, status, notes, created_at)
                     VALUES ('$signature_code', '$name', '$email', 'solicitante', $project_id, 'activa', 'Asignada al registrar cliente', NOW())
                     ON DUPLICATE KEY UPDATE holder_name='$name', holder_email='$email', project_id=$project_id, status='activa'");
    }

    Core::redir($return_view . "&tab=clients&msg=client_added");
    exit;
}

if ($opt == "edit_client") {
    $id = intval($_POST["id"] ?? 0);
    $name = $con->real_escape_string(trim($_POST["name"] ?? ""));
    $email = $con->real_escape_string(trim($_POST["email"] ?? ""));
    $phone = $con->real_escape_string(trim($_POST["phone"] ?? ""));
    $position = $con->real_escape_string(trim($_POST["position"] ?? ""));
    $project_id = intval($_POST["project_id"] ?? 1);
    $person_id = intval($_POST["person_id"] ?? 1);
    $signature_code = strtoupper($con->real_escape_string(trim($_POST["signature_code"] ?? "")));
    $status = intval($_POST["status"] ?? 1);
    $notes = $con->real_escape_string(trim($_POST["notes"] ?? ""));

    if ($id > 0 && !empty($name) && !empty($email)) {
        // Obtener código de firma anterior
        $prevCodeRes = $con->query("SELECT signature_code FROM legclient WHERE id=$id");
        $prevCode = ($prevCodeRes && $row = $prevCodeRes->fetch_assoc()) ? $row["signature_code"] : "";

        $sql = "UPDATE legclient 
                SET name='$name', email='$email', phone='$phone', position='$position', 
                    project_id=$project_id, person_id=$person_id, signature_code='$signature_code', 
                    status=$status, notes='$notes'
                WHERE id=$id";
        $con->query($sql);

        // Actualizar firma vinculada en legsignature
        if (!empty($prevCode) && $prevCode !== $signature_code) {
            $con->query("UPDATE legsignature 
                         SET signature_code='$signature_code', holder_name='$name', holder_email='$email', project_id=$project_id
                         WHERE signature_code='$prevCode'");
        } else if (!empty($signature_code)) {
            $con->query("INSERT INTO legsignature (signature_code, holder_name, holder_email, holder_type, project_id, status, notes)
                         VALUES ('$signature_code', '$name', '$email', 'solicitante', $project_id, 'activa', 'Sincronizada con cliente')
                         ON DUPLICATE KEY UPDATE holder_name='$name', holder_email='$email', project_id=$project_id");
        }
    }

    Core::redir($return_view . "&tab=clients&msg=client_updated");
    exit;
}

if ($opt == "del_client") {
    $id = intval($_GET["id"] ?? 0);
    if ($id > 0) {
        $con->query("DELETE FROM legclient WHERE id=$id");
    }
    Core::redir($return_view . "&tab=clients&msg=client_deleted");
    exit;
}

// =========================================================================
// 2. ACCIONES DE ÁREAS DE NEGOCIO (LEGPROJECT)
// =========================================================================
if ($opt == "add_area") {
    $name = $con->real_escape_string(trim($_POST["name"] ?? ""));
    $description = $con->real_escape_string(trim($_POST["description"] ?? ""));
    $leader = $con->real_escape_string(trim($_POST["leader"] ?? ""));
    $email = $con->real_escape_string(trim($_POST["email"] ?? ""));

    if (!empty($name)) {
        $sql = "INSERT INTO legproject (name, description, leader, email) 
                VALUES ('$name', '$description', '$leader', '$email')";
        $con->query($sql);
    }

    Core::redir($return_view . "&tab=areas&msg=area_added");
    exit;
}

if ($opt == "edit_area") {
    $id = intval($_POST["id"] ?? 0);
    $name = $con->real_escape_string(trim($_POST["name"] ?? ""));
    $description = $con->real_escape_string(trim($_POST["description"] ?? ""));
    $leader = $con->real_escape_string(trim($_POST["leader"] ?? ""));
    $email = $con->real_escape_string(trim($_POST["email"] ?? ""));

    if ($id > 0 && !empty($name)) {
        $sql = "UPDATE legproject 
                SET name='$name', description='$description', leader='$leader', email='$email'
                WHERE id=$id";
        $con->query($sql);
    }

    Core::redir($return_view . "&tab=areas&msg=area_updated");
    exit;
}

if ($opt == "del_area") {
    $id = intval($_GET["id"] ?? 0);
    if ($id > 0) {
        // Verificar si tiene tickets asociados antes de borrar
        $check = $con->query("SELECT COUNT(*) as c FROM legticket WHERE project_id=$id")->fetch_assoc()['c'];
        if ($check == 0) {
            $con->query("DELETE FROM legproject WHERE id=$id");
            Core::redir($return_view . "&tab=areas&msg=area_deleted");
        } else {
            Core::redir($return_view . "&tab=areas&msg=area_has_tickets");
        }
    } else {
        Core::redir($return_view . "&tab=areas");
    }
    exit;
}

// =========================================================================
// 3. ACCIONES DE FIRMAS DIGITALES DE USUARIOS (LEGSIGNATURE)
// =========================================================================
if ($opt == "add_signature") {
    $signature_code = strtoupper($con->real_escape_string(trim($_POST["signature_code"] ?? "")));
    $holder_name = $con->real_escape_string(trim($_POST["holder_name"] ?? ""));
    $holder_email = $con->real_escape_string(trim($_POST["holder_email"] ?? ""));
    $holder_type = in_array($_POST["holder_type"] ?? "", ['solicitante', 'usuario_interno']) ? $_POST["holder_type"] : 'solicitante';
    $project_id = intval($_POST["project_id"] ?? 1);
    $status = in_array($_POST["status"] ?? "", ['activa', 'inactiva']) ? $_POST["status"] : 'activa';
    $notes = $con->real_escape_string(trim($_POST["notes"] ?? ""));

    if (!empty($signature_code) && !empty($holder_name)) {
        $sql = "INSERT INTO legsignature (signature_code, holder_name, holder_email, holder_type, project_id, status, notes, created_at)
                VALUES ('$signature_code', '$holder_name', '$holder_email', '$holder_type', $project_id, '$status', '$notes', NOW())
                ON DUPLICATE KEY UPDATE holder_name='$holder_name', holder_email='$holder_email', holder_type='$holder_type', project_id=$project_id, status='$status', notes='$notes'";
        $con->query($sql);
    }

    Core::redir($return_view . "&tab=signatures&msg=signature_added");
    exit;
}

if ($opt == "edit_signature") {
    $id = intval($_POST["id"] ?? 0);
    $signature_code = strtoupper($con->real_escape_string(trim($_POST["signature_code"] ?? "")));
    $holder_name = $con->real_escape_string(trim($_POST["holder_name"] ?? ""));
    $holder_email = $con->real_escape_string(trim($_POST["holder_email"] ?? ""));
    $holder_type = in_array($_POST["holder_type"] ?? "", ['solicitante', 'usuario_interno']) ? $_POST["holder_type"] : 'solicitante';
    $project_id = intval($_POST["project_id"] ?? 1);
    $status = in_array($_POST["status"] ?? "", ['activa', 'inactiva']) ? $_POST["status"] : 'activa';
    $notes = $con->real_escape_string(trim($_POST["notes"] ?? ""));

    if ($id > 0 && !empty($signature_code) && !empty($holder_name)) {
        $sql = "UPDATE legsignature 
                SET signature_code='$signature_code', holder_name='$holder_name', holder_email='$holder_email', 
                    holder_type='$holder_type', project_id=$project_id, status='$status', notes='$notes'
                WHERE id=$id";
        $con->query($sql);
    }

    Core::redir($return_view . "&tab=signatures&msg=signature_updated");
    exit;
}

if ($opt == "del_signature") {
    $id = intval($_GET["id"] ?? 0);
    if ($id > 0) {
        $con->query("DELETE FROM legsignature WHERE id=$id");
    }
    Core::redir($return_view . "&tab=signatures&msg=signature_deleted");
    exit;
}

// Redirección por defecto
Core::redir($return_view);
exit;
