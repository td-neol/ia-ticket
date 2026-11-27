<?php
if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
    exit;
}

$team_id = UserData::getCurrentTeamId();
$user_id = intval($_SESSION["user_id"]);
$team_account = $team_id === $user_id && $team_id > 0 ? UserData::getById($team_id) : null;
if (!$team_account || intval($team_account->kind) !== 3) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Método no permitido");
}

$sessionToken = isset($_SESSION["teamsettings_token"]) && is_string($_SESSION["teamsettings_token"]) ? $_SESSION["teamsettings_token"] : "";
$submittedToken = isset($_POST["csrf_token"]) && is_string($_POST["csrf_token"]) ? $_POST["csrf_token"] : "";
if ($sessionToken === "" || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    exit("Solicitud no autorizada");
}

$con = Database::getCon();
$option = isset($_GET["opt"]) && is_string($_GET["opt"]) ? $_GET["opt"] : "";

if ($option === "updatename") {
    $nameInput = isset($_POST["team_name"]) && is_string($_POST["team_name"]) ? trim($_POST["team_name"]) : "";
    if ($nameInput === "" || strlen($nameInput) > 50) {
        Core::redir("./?view=teamsettings&err=name");
        exit;
    }

    $check = $con->prepare("SELECT id FROM user WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1");
    if (!$check) {
        throw new RuntimeException("No fue posible validar el nombre del equipo: " . $con->error);
    }
    $check->bind_param("ssi", $nameInput, $nameInput, $team_id);
    if (!$check->execute()) {
        $error = $check->error;
        $check->close();
        throw new RuntimeException("No fue posible validar el nombre del equipo: " . $error);
    }
    $existing = $check->get_result();
    $nameInUse = $existing && $existing->num_rows > 0;
    $check->close();

    if ($nameInUse) {
        Core::redir("./?view=teamsettings&err=exists");
        exit;
    }

    $update = $con->prepare("UPDATE user SET name = ?, username = ? WHERE id = ? AND kind = 3");
    if (!$update) {
        throw new RuntimeException("No fue posible preparar la actualización del equipo: " . $con->error);
    }
    $update->bind_param("ssi", $nameInput, $nameInput, $team_id);
    if (!$update->execute()) {
        $error = $update->error;
        $update->close();
        throw new RuntimeException("No fue posible actualizar el equipo: " . $error);
    }
    $update->close();

    Core::redir("./?view=teamsettings&saved=name");
    exit;
}

if ($option === "updateavatar") {
    $upload = isset($_FILES["team_avatar"]) && is_array($_FILES["team_avatar"]) ? $_FILES["team_avatar"] : null;
    if (!$upload || !isset($upload["error"], $upload["size"], $upload["tmp_name"]) || $upload["error"] !== UPLOAD_ERR_OK || intval($upload["size"]) > 2097152 || !is_string($upload["tmp_name"]) || !is_uploaded_file($upload["tmp_name"])) {
        Core::redir("./?view=teamsettings&err=avatar");
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload["tmp_name"]);
    $imageExtensions = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];
    if (!isset($imageExtensions[$mime])) {
        Core::redir("./?view=teamsettings&err=avatar");
        exit;
    }

    $uploadDirectory = "assets/attachments/";
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException("No fue posible crear el directorio para el avatar del equipo.");
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException("El directorio para el avatar del equipo no permite escritura.");
    }

    $avatarPath = $uploadDirectory . "team_avatar_" . $team_id . "_" . bin2hex(random_bytes(8)) . "." . $imageExtensions[$mime];
    if (!move_uploaded_file($upload["tmp_name"], $avatarPath)) {
        throw new RuntimeException("No fue posible guardar el avatar del equipo.");
    }

    $update = $con->prepare("UPDATE user SET image = ? WHERE id = ? AND kind = 3");
    if (!$update) {
        if (is_file($avatarPath)) {
            unlink($avatarPath);
        }
        throw new RuntimeException("No fue posible preparar la actualización del avatar: " . $con->error);
    }
    $update->bind_param("si", $avatarPath, $team_id);
    if (!$update->execute()) {
        $error = $update->error;
        $update->close();
        if (is_file($avatarPath)) {
            unlink($avatarPath);
        }
        throw new RuntimeException("No fue posible actualizar el avatar del equipo: " . $error);
    }
    $update->close();

    Core::redir("./?view=teamsettings&saved=avatar");
    exit;
}

if ($option === "updatepassword") {
    $currentPassword = isset($_POST["current_password"]) && is_string($_POST["current_password"]) ? $_POST["current_password"] : "";
    $newPassword = isset($_POST["new_password"]) && is_string($_POST["new_password"]) ? $_POST["new_password"] : "";
    $confirmPassword = isset($_POST["confirm_password"]) && is_string($_POST["confirm_password"]) ? $_POST["confirm_password"] : "";

    if (strlen($newPassword) < 8) {
        Core::redir("./?view=teamsettings&err=password");
        exit;
    }
    if ($newPassword !== $confirmPassword) {
        Core::redir("./?view=teamsettings&err=confirm");
        exit;
    }

    $storedPassword = (string)$team_account->password;
    $passwordIsValid = password_verify($currentPassword, $storedPassword);
    if (!$passwordIsValid && hash_equals($storedPassword, sha1(md5($currentPassword)))) {
        $passwordIsValid = true;
    }
    if (!$passwordIsValid) {
        Core::redir("./?view=teamsettings&err=current_password");
        exit;
    }

    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
    if ($hashedPassword === false) {
        throw new RuntimeException("No fue posible proteger la nueva contraseña del equipo.");
    }

    $update = $con->prepare("UPDATE user SET password = ? WHERE id = ? AND kind = 3");
    if (!$update) {
        throw new RuntimeException("No fue posible preparar el cambio de contraseña: " . $con->error);
    }
    $update->bind_param("si", $hashedPassword, $team_id);
    if (!$update->execute()) {
        $error = $update->error;
        $update->close();
        throw new RuntimeException("No fue posible cambiar la contraseña del equipo: " . $error);
    }
    $update->close();

    Core::redir("./?view=teamsettings&saved=password");
    exit;
}

if ($option === "addmember") {
    $memberName = isset($_POST["member_name"]) && is_string($_POST["member_name"]) ? trim($_POST["member_name"]) : "";
    $roleTitle = isset($_POST["role_title"]) && is_string($_POST["role_title"]) ? trim($_POST["role_title"]) : "";
    if ($memberName === "" || strlen($memberName) > 100 || $roleTitle === "" || strlen($roleTitle) > 150) {
        Core::redir("./?view=teamsettings&err=member");
        exit;
    }

    $memberUpload = isset($_FILES["member_image"]) && is_array($_FILES["member_image"]) ? $_FILES["member_image"] : null;
    try {
        $memberImage = TeamMemberData::storeUploadedImage($memberUpload, $team_id);
    } catch (InvalidArgumentException $exception) {
        Core::redir("./?view=teamsettings&err=member_avatar");
        exit;
    }
    $memberImage = $memberImage ?? "";

    $insert = $con->prepare("INSERT INTO legteam_member (team_id, name, role_title, image, created_at) VALUES (?, ?, ?, ?, NOW())");
    if (!$insert) {
        if ($memberImage !== "" && is_file($memberImage)) {
            unlink($memberImage);
        }
        throw new RuntimeException("No fue posible preparar el registro del integrante: " . $con->error);
    }
    $insert->bind_param("isss", $team_id, $memberName, $roleTitle, $memberImage);
    if (!$insert->execute()) {
        $error = $insert->error;
        $insert->close();
        if ($memberImage !== "" && is_file($memberImage)) {
            unlink($memberImage);
        }
        throw new RuntimeException("No fue posible agregar el integrante: " . $error);
    }
    $insert->close();

    Core::redir("./?view=teamsettings&saved=member");
    exit;
}

if ($option === "updatemember") {
    $memberId = isset($_POST["member_id"]) ? intval($_POST["member_id"]) : 0;
    $memberName = isset($_POST["member_name"]) && is_string($_POST["member_name"]) ? trim($_POST["member_name"]) : "";
    $roleTitle = isset($_POST["role_title"]) && is_string($_POST["role_title"]) ? trim($_POST["role_title"]) : "";
    if ($memberId <= 0 || $memberName === "" || strlen($memberName) > 100 || $roleTitle === "" || strlen($roleTitle) > 150) {
        Core::redir("./?view=teamsettings&err=member");
        exit;
    }
    $member = TeamMemberData::getByIdForTeam($memberId, $team_id);
    if (!$member) {
        Core::redir("./?view=teamsettings&err=member_not_found");
        exit;
    }

    $memberUpload = isset($_FILES["member_image"]) && is_array($_FILES["member_image"]) ? $_FILES["member_image"] : null;
    try {
        $newMemberImage = TeamMemberData::storeUploadedImage($memberUpload, $team_id);
    } catch (InvalidArgumentException $exception) {
        Core::redir("./?view=teamsettings&err=member_avatar");
        exit;
    }
    $memberImage = $newMemberImage !== null ? $newMemberImage : $member->image;

    $update = $con->prepare("UPDATE legteam_member SET name = ?, role_title = ?, image = ? WHERE id = ? AND team_id = ?");
    if (!$update) {
        if ($newMemberImage !== null && is_file($newMemberImage)) {
            unlink($newMemberImage);
        }
        throw new RuntimeException("No fue posible preparar la actualización del integrante: " . $con->error);
    }
    $update->bind_param("sssii", $memberName, $roleTitle, $memberImage, $memberId, $team_id);
    if (!$update->execute()) {
        $error = $update->error;
        $update->close();
        if ($newMemberImage !== null && is_file($newMemberImage)) {
            unlink($newMemberImage);
        }
        throw new RuntimeException("No fue posible actualizar el integrante: " . $error);
    }
    $update->close();

    Core::redir("./?view=teamsettings&saved=member_updated");
    exit;
}

if ($option === "deletemember") {
    $memberId = isset($_POST["member_id"]) ? intval($_POST["member_id"]) : 0;
    if ($memberId <= 0 || !TeamMemberData::getByIdForTeam($memberId, $team_id)) {
        Core::redir("./?view=teamsettings&err=member_not_found");
        exit;
    }

    if (!$con->begin_transaction()) {
        throw new RuntimeException("No fue posible iniciar la eliminación del integrante: " . $con->error);
    }

    $unassign = $con->prepare("UPDATE legticket SET assigned_member_id = 0 WHERE assigned_member_id = ? AND team_id = ?");
    if (!$unassign) {
        $con->rollback();
        throw new RuntimeException("No fue posible preparar la reasignación de tickets: " . $con->error);
    }
    $unassign->bind_param("ii", $memberId, $team_id);
    if (!$unassign->execute()) {
        $error = $unassign->error;
        $unassign->close();
        $con->rollback();
        throw new RuntimeException("No fue posible reasignar los tickets del integrante: " . $error);
    }
    $unassign->close();

    $delete = $con->prepare("DELETE FROM legteam_member WHERE id = ? AND team_id = ?");
    if (!$delete) {
        $con->rollback();
        throw new RuntimeException("No fue posible preparar la eliminación del integrante: " . $con->error);
    }
    $delete->bind_param("ii", $memberId, $team_id);
    if (!$delete->execute()) {
        $error = $delete->error;
        $delete->close();
        $con->rollback();
        throw new RuntimeException("No fue posible eliminar el integrante: " . $error);
    }
    $deleted = $delete->affected_rows === 1;
    $delete->close();
    if (!$deleted) {
        $con->rollback();
        Core::redir("./?view=teamsettings&err=member_not_found");
        exit;
    }
    if (!$con->commit()) {
        $con->rollback();
        throw new RuntimeException("No fue posible confirmar la eliminación del integrante: " . $con->error);
    }

    if (isset($_SESSION["active_member_id"]) && intval($_SESSION["active_member_id"]) === $memberId) {
        unset($_SESSION["active_member_id"]);
    }

    Core::redir("./?view=teamsettings&saved=member_deleted");
    exit;
}

if ($option === "deleteteam") {
    $confirmPassword = isset($_POST["confirm_password"]) && is_string($_POST["confirm_password"]) ? $_POST["confirm_password"] : "";
    $storedPassword = (string)$team_account->password;
    $passwordIsValid = password_verify($confirmPassword, $storedPassword);
    if (!$passwordIsValid && hash_equals($storedPassword, sha1(md5($confirmPassword)))) {
        $passwordIsValid = true;
    }
    if (!$passwordIsValid) {
        Core::redir("./?view=teamsettings&err=delete_password");
        exit;
    }

    if (!$con->begin_transaction()) {
        throw new RuntimeException("No fue posible iniciar la eliminación del equipo: " . $con->error);
    }

    $delMessages = $con->prepare("DELETE m FROM legticket_message m INNER JOIN legticket t ON m.ticket_id = t.id WHERE t.team_id = ?");
    if ($delMessages) {
        $delMessages->bind_param("i", $team_id);
        $delMessages->execute();
        $delMessages->close();
    }

    $delDocs = $con->prepare("DELETE d FROM legproject_doc d INNER JOIN legticket t ON d.ticket_id = t.id WHERE t.team_id = ?");
    if ($delDocs) {
        $delDocs->bind_param("i", $team_id);
        $delDocs->execute();
        $delDocs->close();
    }

    $delTickets = $con->prepare("DELETE FROM legticket WHERE team_id = ?");
    if (!$delTickets) {
        $con->rollback();
        throw new RuntimeException("No fue posible preparar la eliminación de solicitudes del equipo: " . $con->error);
    }
    $delTickets->bind_param("i", $team_id);
    if (!$delTickets->execute()) {
        $error = $delTickets->error;
        $delTickets->close();
        $con->rollback();
        throw new RuntimeException("No fue posible eliminar las solicitudes del equipo: " . $error);
    }
    $delTickets->close();

    $delTeam = $con->prepare("DELETE FROM user WHERE id = ? AND kind = 3");
    if (!$delTeam) {
        $con->rollback();
        throw new RuntimeException("No fue posible preparar la eliminación de la cuenta del equipo: " . $con->error);
    }
    $delTeam->bind_param("i", $team_id);
    if (!$delTeam->execute()) {
        $error = $delTeam->error;
        $delTeam->close();
        $con->rollback();
        throw new RuntimeException("No fue posible eliminar la cuenta del equipo: " . $error);
    }
    $delTeam->close();

    if (!$con->commit()) {
        $con->rollback();
        throw new RuntimeException("No fue posible confirmar la eliminación del equipo: " . $con->error);
    }

    unset($_SESSION);
    session_destroy();
    Core::redir("./");
    exit;
}

http_response_code(400);
exit("Opción de configuración no válida");
?>
