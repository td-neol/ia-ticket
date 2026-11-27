<?php
// savedoc-action.php
// Guarda o actualiza la ficha técnica y documentación de un proyecto

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $con = Database::getCon();
    $ticket_id = intval($_POST["ticket_id"] ?? 0);

    if ($ticket_id > 0 && TicketData::getById($ticket_id)) {
        $tech_stack         = $con->real_escape_string(trim($_POST["tech_stack"] ?? ""));
        $repo_url           = $con->real_escape_string(trim($_POST["repo_url"] ?? ""));
        $prod_url           = $con->real_escape_string(trim($_POST["prod_url"] ?? ""));
        $server_host        = $con->real_escape_string(trim($_POST["server_host"] ?? ""));
        $version_tag        = $con->real_escape_string(trim($_POST["version_tag"] ?? "v1.0.0"));
        $architecture_notes = $con->real_escape_string(trim($_POST["architecture_notes"] ?? ""));
        $deploy_guide       = $con->real_escape_string(trim($_POST["deploy_guide"] ?? ""));

        $sql = "INSERT INTO legproject_doc 
                (ticket_id, tech_stack, repo_url, prod_url, server_host, version_tag, architecture_notes, deploy_guide, updated_at)
                VALUES 
                ($ticket_id, '$tech_stack', '$repo_url', '$prod_url', '$server_host', '$version_tag', '$architecture_notes', '$deploy_guide', NOW())
                ON DUPLICATE KEY UPDATE 
                tech_stack = '$tech_stack',
                repo_url = '$repo_url',
                prod_url = '$prod_url',
                server_host = '$server_host',
                version_tag = '$version_tag',
                architecture_notes = '$architecture_notes',
                deploy_guide = '$deploy_guide',
                updated_at = NOW()";

        Executor::doit($sql);
    } elseif (UserData::isTeamAccount()) {
        http_response_code(404);
        exit("Ticket no encontrado");
    }

    $return_to = isset($_POST["return_to"]) ? $_POST["return_to"] : "./?view=ticketsAll";
    Core::redir($return_to);
}
?>
