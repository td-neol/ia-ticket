<?php
// access-action.php
// este archivo sirve para procesar las opciones de login y logout

if(isset($_GET["opt"]) && $_GET["opt"]=="login"){
	if(!isset($_SESSION["user_id"]) && $_SERVER["REQUEST_METHOD"] === "POST"){
		$teamInput = $_POST["team"] ?? $_POST["email"] ?? "";
		$passwordInput = $_POST["password"] ?? "";
		$team = is_string($teamInput) ? trim($teamInput) : "";
		$password = is_string($passwordInput) ? $passwordInput : "";
		$con = Database::getCon();
		$stmt = $con->prepare("SELECT id, password, kind FROM user WHERE (username = ? OR email = ?) AND status = 1 ORDER BY (username = ?) DESC, kind DESC LIMIT 1");
		$stmt->bind_param("sss", $team, $team, $team);
		$stmt->execute();
		$result = $stmt->get_result();
		$user = $result ? $result->fetch_assoc() : null;
		$stmt->close();

		$valid = false;
		if($user){
			$storedPassword = (string)$user["password"];
			$valid = password_verify($password, $storedPassword);
			$legacyPassword = sha1(md5($password));
			if(!$valid && hash_equals($storedPassword, $legacyPassword)){
				$valid = true;
				$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
				if($hashedPassword === false){
					throw new RuntimeException("No fue posible actualizar la contraseña.");
				}
				$update = $con->prepare("UPDATE user SET password = ? WHERE id = ?");
				$userId = intval($user["id"]);
				$update->bind_param("si", $hashedPassword, $userId);
				$update->execute();
				$update->close();
			}
		}

		if($valid){
			session_regenerate_id(true);
			$_SESSION["user_id"] = intval($user["id"]);
			unset($_SESSION["active_member_id"], $_SESSION["switcher_admin_id"]);
			if(intval($user["kind"]) === 3){
				$_SESSION["team_id"] = intval($user["id"]);
			}else{
				unset($_SESSION["team_id"]);
			}
			Core::redir("./");
		}else{
			Core::redir("./?err=1&team=" . urlencode($team));
		}
	}else{
		Core::redir("./");
	}
}

if(isset($_GET["opt"]) && $_GET["opt"]=="registerteam" && $_SERVER["REQUEST_METHOD"] === "POST"){
	$teamInput = $_POST["team"] ?? "";
	$passwordInput = $_POST["password"] ?? "";
	$confirmPasswordInput = $_POST["confirm_password"] ?? "";
	$team = is_string($teamInput) ? trim($teamInput) : "";
	$password = is_string($passwordInput) ? $passwordInput : "";
	$confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : "";

	if($team === "" || strlen($team) > 50 || strlen($password) < 8 || $password !== $confirmPassword){
		$error = ($team === "" || strlen($team) > 50) ? "team" : (strlen($password) < 8 ? "password" : "confirm");
		Core::redir("./?view=teamregister&err=" . $error . "&team=" . urlencode($team));
		exit;
	}

	$con = Database::getCon();
	$check = $con->prepare("SELECT id FROM user WHERE username = ? OR email = ? LIMIT 1");
	$check->bind_param("ss", $team, $team);
	$check->execute();
	$existing = $check->get_result();
	$teamExists = $existing && $existing->num_rows > 0;
	$check->close();

	if($teamExists){
		Core::redir("./?view=teamregister&err=exists&team=" . urlencode($team));
		exit;
	}

	$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
	if($hashedPassword === false){
		throw new RuntimeException("No fue posible proteger la contraseña del equipo.");
	}

	$roleTitle = "Equipo";
	$image = "";
	$status = 1;
	$kind = 3;
	$insert = $con->prepare("INSERT INTO user (name, lastname, username, email, password, role_title, image, status, kind, created_at) VALUES (?, '', ?, '', ?, ?, ?, ?, ?, NOW())");
	$insert->bind_param("sssssii", $team, $team, $hashedPassword, $roleTitle, $image, $status, $kind);
	$insert->execute();
	$insert->close();

	Core::redir("./?registered=team&team=" . urlencode($team));
	exit;
}
if(isset($_GET["opt"]) && $_GET["opt"]=="logout"){
	unset($_SESSION);
	session_destroy();
	Core::redir("./");
}

if(isset($_GET["opt"]) && $_GET["opt"]=="switchuser"){
	$current_user = isset($_SESSION["user_id"]) ? UserData::getById($_SESSION["user_id"]) : null;
	$return_to = !empty($_GET["return_to"]) ? $_GET["return_to"] : "./";

	if($current_user && UserData::isTeamAccount()){
		$target_member_id = isset($_GET["member_id"]) ? intval($_GET["member_id"]) : 0;
		$team_id = UserData::getCurrentTeamId();
		if($target_member_id <= 0){
			unset($_SESSION["active_member_id"]);
			if (preg_match('/([?&])dev_id=[^&]*/', $return_to)) {
				$return_to = preg_replace('/([?&])dev_id=[^&]*/', '$1dev_id=all', $return_to);
			}
		} else {
			$member = TeamMemberData::getByIdForTeam($target_member_id, $team_id);
			if($member){
				$_SESSION["active_member_id"] = intval($member->id);
				if (preg_match('/([?&])dev_id=[^&]*/', $return_to)) {
					$return_to = preg_replace('/([?&])dev_id=[^&]*/', '$1dev_id=' . intval($member->id), $return_to);
				} else if (strpos($return_to, 'view=devcockpit') !== false || $return_to === './' || $return_to === '/' || $return_to === '') {
					$sep = (strpos($return_to, '?') !== false) ? '&' : '?';
					$return_to = $return_to . $sep . 'dev_id=' . intval($member->id);
				}
			}
		}
		Core::redir($return_to);
		exit;
	}

	$target_id = isset($_GET["user_id"]) ? intval($_GET["user_id"]) : 0;
	$target_user = $target_id > 0 ? UserData::getById($target_id) : null;
	$admin_id = isset($_SESSION["switcher_admin_id"]) ? intval($_SESSION["switcher_admin_id"]) : 0;

	if($current_user && $target_user && intval($target_user->kind) !== 3 && intval($current_user->kind) === 1){
		if(intval($current_user->id) === $target_id){
			unset($_SESSION["switcher_admin_id"]);
		}else if($admin_id <= 0){
			$_SESSION["switcher_admin_id"] = intval($current_user->id);
		}
		$_SESSION["user_id"] = intval($target_user->id);
		unset($_SESSION["team_id"], $_SESSION["active_member_id"]);
	}else if($current_user && $target_user && $admin_id > 0 && $target_id === $admin_id && intval($target_user->kind) === 1){
		$_SESSION["user_id"] = $admin_id;
		unset($_SESSION["team_id"], $_SESSION["switcher_admin_id"], $_SESSION["active_member_id"]);
	}
	// Al cambiar de usuario, actualizar automáticamente la vista a los proyectos del nuevo usuario
	if (isset($target_id) && $target_id > 0) {
		if (preg_match('/([?&])dev_id=[^&]*/', $return_to)) {
			$return_to = preg_replace('/([?&])dev_id=[^&]*/', '$1dev_id=' . $target_id, $return_to);
		} else if (strpos($return_to, 'view=devcockpit') !== false || $return_to === './' || $return_to === '/' || $return_to === '') {
			$sep = (strpos($return_to, '?') !== false) ? '&' : '?';
			$return_to = $return_to . $sep . 'dev_id=' . $target_id;
		}
	}
	Core::redir($return_to);
}

?>