<?php
class TeamMemberData {
	public $id;
	public $team_id;
	public $name;
	public $role_title;
	public $image;
	public $lastname;
	public $created_at;

	public function __construct() {
		$this->id = 0;
		$this->team_id = 0;
		$this->name = "";
		$this->role_title = "";
		$this->image = "";
		$this->lastname = "";
		$this->created_at = "";
	}

	public static function getForTeam($teamId) {
		$con = Database::getCon();
		$teamId = intval($teamId);
		$stmt = $con->prepare("SELECT id, team_id, name, role_title, image, created_at FROM legteam_member WHERE team_id = ? ORDER BY name, id");
		if (!$stmt) {
			throw new RuntimeException("No fue posible consultar los integrantes del equipo: " . $con->error);
		}
		$stmt->bind_param("i", $teamId);
		if (!$stmt->execute()) {
			$error = $stmt->error;
			$stmt->close();
			throw new RuntimeException("No fue posible consultar los integrantes del equipo: " . $error);
		}
		$result = $stmt->get_result();
		if (!$result) {
			$stmt->close();
			throw new RuntimeException("No fue posible leer los integrantes del equipo.");
		}

		$members = [];
		while ($row = $result->fetch_assoc()) {
			$member = new self();
			$member->id = intval($row["id"]);
			$member->team_id = intval($row["team_id"]);
			$member->name = $row["name"];
			$member->role_title = $row["role_title"];
			$member->image = $row["image"];
			$member->created_at = $row["created_at"];
			$members[] = $member;
		}
		$stmt->close();
		return $members;
	}

	public static function getByIdForTeam($memberId, $teamId) {
		$con = Database::getCon();
		$memberId = intval($memberId);
		$teamId = intval($teamId);
		$stmt = $con->prepare("SELECT id, team_id, name, role_title, image, created_at FROM legteam_member WHERE id = ? AND team_id = ? LIMIT 1");
		if (!$stmt) {
			throw new RuntimeException("No fue posible consultar el integrante del equipo: " . $con->error);
		}
		$stmt->bind_param("ii", $memberId, $teamId);
		if (!$stmt->execute()) {
			$error = $stmt->error;
			$stmt->close();
			throw new RuntimeException("No fue posible consultar el integrante del equipo: " . $error);
		}
		$result = $stmt->get_result();
		if (!$result) {
			$stmt->close();
			throw new RuntimeException("No fue posible leer el integrante del equipo.");
		}
		$row = $result->fetch_assoc();
		$stmt->close();
		if (!$row) {
			return null;
		}

		$member = new self();
		$member->id = intval($row["id"]);
		$member->team_id = intval($row["team_id"]);
		$member->name = $row["name"];
		$member->role_title = $row["role_title"];
		$member->image = $row["image"];
		$member->created_at = $row["created_at"];
		return $member;
	}

	public function getRoleTitle() {
		return $this->role_title !== "" ? $this->role_title : "Integrante";
	}

	public static function storeUploadedImage($upload, $teamId) {
		if ($upload === null) {
			return null;
		}
		if (!is_array($upload) || !isset($upload["error"], $upload["size"], $upload["tmp_name"])) {
			throw new InvalidArgumentException("La imagen enviada no es válida.");
		}
		if ($upload["error"] === UPLOAD_ERR_NO_FILE) {
			return null;
		}
		if ($upload["error"] !== UPLOAD_ERR_OK || intval($upload["size"]) > 2097152 || !is_string($upload["tmp_name"]) || !is_uploaded_file($upload["tmp_name"])) {
			throw new InvalidArgumentException("La imagen debe ser PNG, JPG o WEBP y no superar 2 MB.");
		}

		$finfo = new finfo(FILEINFO_MIME_TYPE);
		$mime = $finfo->file($upload["tmp_name"]);
		$imageExtensions = [
			"image/jpeg" => "jpg",
			"image/png" => "png",
			"image/webp" => "webp"
		];
		if (!isset($imageExtensions[$mime])) {
			throw new InvalidArgumentException("La imagen debe ser PNG, JPG o WEBP.");
		}

		$uploadDirectory = "assets/attachments/";
		if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
			throw new RuntimeException("No fue posible crear el directorio para la foto del integrante.");
		}
		if (!is_writable($uploadDirectory)) {
			throw new RuntimeException("El directorio para las fotos de integrantes no permite escritura.");
		}

		$imagePath = $uploadDirectory . "team_member_" . intval($teamId) . "_" . bin2hex(random_bytes(8)) . "." . $imageExtensions[$mime];
		if (!move_uploaded_file($upload["tmp_name"], $imagePath)) {
			throw new RuntimeException("No fue posible guardar la foto del integrante.");
		}
		return $imagePath;
	}
}
?>
