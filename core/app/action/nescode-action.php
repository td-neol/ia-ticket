<?php
// nescode-action.php
// Proxy seguro para llamadas al motor de NesCode Sandbox en OCI Queretaro

if (!isset($_SESSION["user_id"])) {
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code(401);
    echo json_encode(["status" => "error", "error" => "Sesion no autorizada"]);
    exit;
}
if (UserData::isTeamAccount()) {
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code(403);
    echo json_encode(["status" => "error", "error" => "Acceso no autorizado"]);
    exit;
}

$nescode_ip = "163.192.152.225";
$nescode_base_url = "http://" . $nescode_ip;
$opt = isset($_GET["opt"]) ? trim($_GET["opt"]) : "";

header("Content-Type: application/json; charset=UTF-8");

if ($opt == "execute" && $_SERVER["REQUEST_METHOD"] == "POST") {
    $raw_input = file_get_contents("php://input");
    
    $ch = curl_init($nescode_base_url . "/v1/execute");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $raw_input);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($response === false) {
        http_response_code(502);
        echo json_encode([
            "status" => "error",
            "error"  => "Fallo de conexion con NesCode OCI (163.192.152.225): " . $curl_error
        ]);
    } else {
        http_response_code($http_code);
        echo $response;
    }
    exit;
}

if ($opt == "health") {
    $ch = curl_init($nescode_base_url . "/v1/health");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($response === false) {
        echo json_encode(["status" => "offline", "error" => $curl_error]);
    } else {
        echo $response;
    }
    exit;
}

echo json_encode(["status" => "error", "error" => "Opcion no valida"]);
exit;
