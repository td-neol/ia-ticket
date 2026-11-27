<?php
// saveticket-action.php
// Crea un nuevo ticket o actualiza rápidamente el estado/prioridad/integrante asignado de un ticket

$opt = isset($_GET["opt"]) ? $_GET["opt"] : "";
$con = Database::getCon();

if ($opt === "checkcode") {
    $code = trim($_GET["code"] ?? "");
    $code = strtoupper(preg_replace('/[\s]+/', '-', $code));
    $code = preg_replace('/[^A-Z0-9_-]/', '', $code);
    $check_team_id = isset($_GET["team_id"]) ? intval($_GET["team_id"]) : (UserData::isTeamAccount() ? UserData::getCurrentTeamId() : null);
    $existing = (!empty($code)) ? TicketData::getAllByCodeAndTeam($code, $check_team_id) : [];
    $exists = !empty($existing);
    $response = [
        "code" => $code,
        "exists" => $exists
    ];
    if ($exists) {
        $first = $existing[0];
        $person = PersonData::getById($first->person_id);
        $project = $first->getProject();
        $response["notificador"] = $first->notificador;
        $response["email"] = $first->email;
        $response["project_id"] = $first->project_id;
        $response["project_name"] = $project ? $project->name : "";
        $response["person_id"] = $first->person_id;
        $response["person_name"] = $person ? trim($person->name." ".$person->lastname) : "";
        $response["total_requests"] = count($existing);
    }
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($response);
    exit;
}

if ($opt === "markread") {
    $ticket_id = intval($_GET["ticket_id"] ?? $_POST["ticket_id"] ?? 0);
    $author_type = trim($_GET["type"] ?? $_POST["type"] ?? "solicitante");
    if (UserData::isTeamAccount() && !TicketData::getById($ticket_id)) {
        http_response_code(404);
        echo json_encode(["success" => false, "error" => "Ticket no encontrado"]);
        exit;
    }
    if ($ticket_id > 0) {
        MessageData::markAsReadByAuthorType($ticket_id, $author_type);
    }
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["success" => true]);
    exit;
}

if ($opt === "add" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $t = new TicketData();
    $posted_code    = trim($_POST["code"] ?? "");
    $posted_code    = strtoupper(preg_replace('/[\s]+/', '-', $posted_code));
    $posted_code    = preg_replace('/[^A-Z0-9_-]/', '', $posted_code);
    if (empty($posted_code)) {
        $posted_code = "REQ-" . date("Y") . "-" . str_pad(rand(1, 999), 3, "0", STR_PAD_LEFT);
    }

    $t->code = $con->real_escape_string($posted_code);

    // Determinar team_id del ticket (cuenta de equipo autenticada o parámetro de portal de equipo)
    $target_team_id = 0;
    if (isset($_POST["team_id"])) {
        $candidate_id = intval($_POST["team_id"]);
        if ($candidate_id > 0) {
            $teamObj = UserData::getTeamById($candidate_id);
            if ($teamObj) {
                $target_team_id = $candidate_id;
            }
        }
    } else if (UserData::isTeamAccount()) {
        $target_team_id = UserData::getCurrentTeamId();
    }
    $t->team_id = $target_team_id;

    // Validar si el código / firma ya tiene registros previos en este equipo
    $existing_tickets = TicketData::getAllByCodeAndTeam($posted_code, $target_team_id);
    if (!empty($existing_tickets)) {
        // Adoptar automáticamente el perfil canónico del primer registro para evitar inconsistencias
        $first_ticket   = $existing_tickets[0];
        $t->notificador = $con->real_escape_string($first_ticket->notificador);
        $t->email       = $con->real_escape_string($first_ticket->email);
        $t->project_id  = intval($first_ticket->project_id);
        $t->person_id   = intval($first_ticket->person_id);
    } else {
        // Primer registro con esta firma: tomar los datos capturados
        $t->notificador = $con->real_escape_string($_POST["notificador"] ?? "");
        $t->email       = $con->real_escape_string($_POST["email"] ?? "");
        $t->project_id  = intval($_POST["project_id"] ?? 1);
        $t->person_id   = intval($_POST["person_id"] ?? 1);
    }

    $t->title       = $con->real_escape_string($_POST["title"] ?? "");
    
    $raw_description = trim($_POST["description"] ?? "");
    if (isset($_POST["custom_field_val"]) && !empty(trim($_POST["custom_field_val"]))) {
        $cf_lbl = !empty($_POST["custom_field_label"]) ? trim($_POST["custom_field_label"]) : "Dato Adicional";
        $cf_val = trim($_POST["custom_field_val"]);
        $raw_description = "[$cf_lbl: $cf_val]\n\n" . $raw_description;
    }
    $t->description = $con->real_escape_string($raw_description);
    $t->category_id = intval($_POST["category_id"] ?? 1);
    $t->priority_id = intval($_POST["priority_id"] ?? 2);
    $t->status_id   = intval($_POST["status_id"] ?? 1);
    $t->kind_id     = intval($_POST["kind_id"] ?? 1);
    $t->subkind_id  = 1;
    if (UserData::isTeamAccount()) {
        $teamId = UserData::getCurrentTeamId();
        $assignedMemberId = intval($_POST["assigned_member_id"] ?? 0);
        if ($assignedMemberId < 0 || ($assignedMemberId > 0 && !TeamMemberData::getByIdForTeam($assignedMemberId, $teamId))) {
            http_response_code(403);
            exit("Integrante no autorizado");
        }
        $t->asigned_id = $teamId;
        $t->assigned_member_id = $assignedMemberId;
    } else {
        $t->asigned_id = $target_team_id > 0 ? $target_team_id : intval($_POST["asigned_id"] ?? 1);
        $t->assigned_member_id = 0;
    }
    $t->user_id     = isset($_SESSION["user_id"]) ? intval($_SESSION["user_id"]) : 1;
    $t->file        = "";
    $t->file2       = "";

    $result = $t->add();
    $new_ticket_id = is_array($result) ? intval($result[0]) : 0;

    $redirect = isset($_POST["return_to"]) ? $_POST["return_to"] : "./?view=ticketreports";
    if (strpos($redirect, "view=externalreport") !== false) {
        $teamParam = ($target_team_id > 0) ? "&team_id=" . $target_team_id : "";
        $redirect = "./?view=externalreport&tab=seguimiento&code=" . urlencode($posted_code) . ($new_ticket_id > 0 ? "&ticket_id=" . $new_ticket_id : "") . $teamParam . "&submitted=1";
    } else {
        if (strpos($redirect, "code=") === false && !empty($posted_code)) {
            $redirect .= (strpos($redirect, "?") !== false ? "&" : "?") . "code=" . urlencode($posted_code);
        }
    }
    Core::redir($redirect);
}

if ($opt === "quickupdate") {
    if (!isset($_SESSION["user_id"])) {
        http_response_code(401);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["success" => false, "error" => "Sesión no autorizada"]);
        exit;
    }
    $req = ($_SERVER["REQUEST_METHOD"] === "POST") ? $_POST : $_GET;
    $id          = intval($req["id"] ?? 0);
    $status_id   = intval($req["status_id"] ?? 1);
    $priority_id = intval($req["priority_id"] ?? 2);
    $asigned_id  = UserData::isTeamAccount() ? UserData::getCurrentTeamId() : intval($req["asigned_id"] ?? 0);

    $ticket = ($id > 0) ? TicketData::getById($id) : null;
    if ($ticket) {
        $assigned_member_id = 0;
        if (UserData::isTeamAccount()) {
            $assigned_member_id = isset($req["assigned_member_id"])
                ? intval($req["assigned_member_id"])
                : intval($ticket->assigned_member_id ?? 0);
            if ($assigned_member_id < 0 || ($assigned_member_id > 0 && !TeamMemberData::getByIdForTeam($assigned_member_id, UserData::getCurrentTeamId()))) {
                http_response_code(403);
                exit("Integrante no autorizado");
            }
        } else {
            if ($asigned_id <= 0) {
                $asigned_id = intval($ticket->asigned_id);
            }
            if ($asigned_id === intval($ticket->asigned_id)) {
                $assigned_member_id = intval($ticket->assigned_member_id ?? 0);
            }
        }

        $sql = "UPDATE legticket SET 
            status_id = $status_id, 
            priority_id = $priority_id, 
            asigned_id = $asigned_id,
            assigned_member_id = $assigned_member_id,
            updated_at = NOW() 
            WHERE id = $id" . (UserData::isTeamAccount() ? " AND team_id = " . UserData::getCurrentTeamId() : "");
        Executor::doit($sql);
        $return_to = isset($req["return_to"]) ? $req["return_to"] : "./?view=ticketreports";
        if (isset($req["is_ajax"]) && $req["is_ajax"] == "1") {
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(["success" => true, "id" => $id]);
            exit;
        }
        Core::redir($return_to);
    } else {
        if (isset($req["is_ajax"]) && $req["is_ajax"] == "1") {
            http_response_code(404);
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(["success" => false, "error" => "Ticket no encontrado"]);
            exit;
        }
        Core::redir("./?view=ticketreports");
    }
}

if ($opt === "userfinish" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $id = intval($_POST["id"] ?? 0);
    $ticket = ($id > 0) ? TicketData::getById($id) : null;
    if ($ticket) {
        $author_name = !empty($_POST["author_name"]) ? trim($_POST["author_name"]) : (!empty($ticket->notificador) ? $ticket->notificador : "Solicitante");
        
        // Actualizar ticket a status 3: Finalizada
        $sql = "UPDATE legticket SET status_id = 3, updated_at = NOW() WHERE id = " . intval($ticket->id) . (UserData::isTeamAccount() ? " AND team_id = " . UserData::getCurrentTeamId() : "");
        Executor::doit($sql);

        // Registrar mensaje de conformidad en la conversación
        $m = new MessageData();
        $m->ticket_id   = $ticket->id;
        $m->author_name = $author_name;
        $m->author_type = "solicitante";
        $m->kind        = "mensaje";
        $m->message     = "El solicitante ha probado y aprobado formalmente la entrega de esta solución tecnológica. Proyecto finalizado con éxito a entera satisfacción.";
        $m->attachment  = "";
        $m->add();
    }
    $redir = isset($_POST["return_to"]) ? $_POST["return_to"] : "./?view=externalreport";
    Core::redir($redir);
}

if ($opt === "addmessage" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $code = trim($_POST["code"] ?? "");
    $ticket_id = intval($_POST["ticket_id"] ?? 0);
    $ticket = null;
    if ($ticket_id > 0) {
        $ticket = TicketData::getById($ticket_id);
    }
    if ($ticket == null) {
        $ticket = TicketData::getByCode($code);
    }
    if ($ticket != null) {
        $author_type = trim($_POST["author_type"] ?? "solicitante");
        if (!in_array($author_type, ["solicitante", "equipo_tech"])) {
            $author_type = "solicitante";
        }

        $author_name = trim($_POST["author_name"] ?? "");
        if (empty($author_name)) {
            if ($author_type === "equipo_tech") {
                if (UserData::isTeamAccount()) {
                    $activeMember = UserData::getActiveTeamMember();
                    if ($activeMember) {
                        $author_name = trim($activeMember->name);
                    } else if (isset($_SESSION["user_id"])) {
                        $u = UserData::getById($_SESSION["user_id"]);
                        $author_name = $u ? trim($u->name) : "Equipo";
                    } else {
                        $author_name = "Equipo";
                    }
                } else if (isset($_SESSION["user_id"])) {
                    $u = UserData::getById($_SESSION["user_id"]);
                    $author_name = $u ? trim($u->name." ".$u->lastname) : "Equipo Tech";
                } else {
                    $author_name = "Equipo Tech";
                }
            } else {
                $author_name = !empty($ticket->notificador) ? $ticket->notificador : "Solicitante";
            }
        }

        $kind = trim($_POST["kind"] ?? "mensaje");
        if (!in_array($kind, ["mensaje", "complemento", "ajuste_falla"])) {
            $kind = "mensaje";
        }
        $message = trim($_POST["message"] ?? "");

        $attachment = "";
        if (isset($_FILES["attachment"]) && $_FILES["attachment"]["error"] === UPLOAD_ERR_OK) {
            $upload_dir = "assets/attachments/";
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0777, true);
            }
            $orig_name = basename($_FILES["attachment"]["name"]);
            $safe_name = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $orig_name);
            $target_file = $upload_dir . $safe_name;
            if (move_uploaded_file($_FILES["attachment"]["tmp_name"], $target_file)) {
                $attachment = $target_file;
            }
        }

        if (!empty($message) || !empty($attachment)) {
            $m = new MessageData();
            $m->ticket_id   = $ticket->id;
            $m->author_name = $author_name;
            $m->author_type = $author_type;
            $m->kind        = $kind;
            $m->message     = $message;
            $m->attachment  = $attachment;
            $m->add();

            $extraStatusSql = "";
            if ($kind === "ajuste_falla" && $ticket->status_id == 5) {
                $extraStatusSql = ", status_id = 2";
            }
            $sql = "UPDATE legticket SET updated_at = NOW() $extraStatusSql WHERE id = " . intval($ticket->id) . (UserData::isTeamAccount() ? " AND team_id = " . UserData::getCurrentTeamId() : "");
            Executor::doit($sql);
        }
    }

    if (isset($_POST["is_ajax"]) && $_POST["is_ajax"] == "1") {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["success" => true, "ticket_id" => ($ticket ? $ticket->id : 0)]);
        exit;
    }

    $ticketParam = ($ticket && $ticket->id > 0) ? "&ticket_id=" . $ticket->id : "";
    $teamParam = ($ticket && intval($ticket->team_id) > 0) ? "&team_id=" . intval($ticket->team_id) : "";
    $defaultRedir = "./?view=externalreport&tab=seguimiento&code=" . urlencode($code) . $ticketParam . $teamParam;
    $redir = isset($_POST["return_to"]) ? $_POST["return_to"] : $defaultRedir;
    Core::redir($redir);
}
?>
