<?php
// MessageData.php
// Modelo para mensajes, complementos y reporte de ajustes de solicitudes

class MessageData {
	public static $tablename = "legticket_message";

	public function __construct(){
		$this->ticket_id = 0;
		$this->author_name = "";
		$this->author_type = "solicitante";
		$this->kind = "mensaje";
		$this->message = "";
		$this->attachment = "";
		$this->is_read = 0;
		$this->read_at = null;
		$this->created_at = "NOW()";
	}

	public function add(){
		$sql = "INSERT INTO ".self::$tablename." (
			ticket_id, author_name, author_type, kind, message, attachment, is_read, created_at
		) VALUES (
			".intval($this->ticket_id).",
			\"".addslashes($this->author_name)."\",
			\"".addslashes($this->author_type)."\",
			\"".addslashes($this->kind)."\",
			\"".addslashes($this->message)."\",
			\"".addslashes($this->attachment)."\",
			0,
			NOW()
		)";
		return Executor::doit($sql);
	}

	public static function getAllByTicketId($ticket_id){
		if(UserData::isTeamAccount() && !TicketData::getById($ticket_id)){
			return array();
		}
		$sql = "SELECT * FROM ".self::$tablename." WHERE ticket_id=".intval($ticket_id)." ORDER BY created_at ASC, id ASC";
		$query = Executor::doit($sql);
		return Model::many($query[0], new MessageData());
	}

	public static function markAsReadByAuthorType($ticket_id, $author_type){
		if(UserData::isTeamAccount() && !TicketData::getById($ticket_id)){
			return false;
		}
		$sql = "UPDATE ".self::$tablename." SET is_read = 1, read_at = NOW() WHERE ticket_id=".intval($ticket_id)." AND author_type=\"".addslashes($author_type)."\" AND is_read = 0";
		return Executor::doit($sql);
	}

	public static function getBySQL($sql){
		if(UserData::isTeamAccount()){
			throw new RuntimeException("Las consultas libres de mensajes no están disponibles para cuentas de equipo.");
		}
		$query = Executor::doit($sql);
		return Model::many($query[0], new MessageData());
	}

	public static function delById($id){
		$sql = "DELETE FROM ".self::$tablename." WHERE id=".intval($id);
		Executor::doit($sql);
	}
}
?>
