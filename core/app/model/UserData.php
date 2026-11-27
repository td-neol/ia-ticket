<?php
class UserData extends Extra{
	public static $tablename = "user";
	public $extra_fields;
	public $extra_fields_strings;

	public function __construct(){
		$this->extra_fields = array();
		$this->extra_fields_strings = array();
		$this->name = "";
		$this->lastname = "";
		$this->username = "";
		$this->email = "";
		$this->password = "";
		$this->image = "";
		$this->role_title = "";
		$this->status = 1;
		$this->kind = 2;
		$this->created_at = "NOW()";
	}


	public function register(){

		$sql = "insert into user (".$this->getExtraFieldNames().",username,email,password,created_at) ";
		$sql .= "value (".$this->getExtraFieldValues().",\"$this->username\",\"$this->email\",\"$this->password\",$this->created_at)";
		return Executor::doit($sql);
	}


	public function add(){
		$sql = "insert into user (name,lastname,username,email,password,role_title,image,status,kind,created_at) ";
		$sql .= "value (\"$this->name\",\"$this->lastname\",\"$this->username\",\"$this->email\",\"$this->password\",\"$this->role_title\",\"$this->image\",$this->status,$this->kind,$this->created_at)";
		return Executor::doit($sql);
	}

	public function del(){
		$sql = "delete from ".self::$tablename." where id=$this->id";
		Executor::doit($sql);
	}

	public static function delBy($k,$v){
		$sql = "delete from ".self::$tablename." where $k=\"$v\"";
		Executor::doit($sql);
	}

	public function update(){
		$sql = "update ".self::$tablename." set name=\"$this->name\",lastname=\"$this->lastname\",username=\"$this->username\",email=\"$this->email\",role_title=\"$this->role_title\",image=\"$this->image\",status=\"$this->status\",kind=\"$this->kind\" where id=$this->id";
		Executor::doit($sql);
	}

	public function update_passwd(){
		$sql = "update ".self::$tablename." set password=\"$this->password\" where id=$this->id";
		Executor::doit($sql);
	}

	public function updateById($k,$v){
		$sql = "update ".self::$tablename." set $k=\"$v\" where id=$this->id";
		Executor::doit($sql);
	}

	public static function getById($id){
		 $sql = "select * from ".self::$tablename." where id=$id";
		$query = Executor::doit($sql);
		return Model::one($query[0],new UserData());
	}

	public static function getCurrentTeamId(){
		return isset($_SESSION["team_id"]) ? intval($_SESSION["team_id"]) : 0;
	}

	public static function isTeamAccount(){
		return self::getCurrentTeamId() > 0;
	}

	public static function getActiveTeamMemberId(){
		if(!self::isTeamAccount()){
			return 0;
		}
		return isset($_SESSION["active_member_id"]) ? intval($_SESSION["active_member_id"]) : 0;
	}

	public static function getActiveTeamMember(){
		$memberId = self::getActiveTeamMemberId();
		if($memberId <= 0){
			return null;
		}
		$member = TeamMemberData::getByIdForTeam($memberId, self::getCurrentTeamId());
		if(!$member){
			unset($_SESSION["active_member_id"]);
			return null;
		}
		return $member;
	}

	public static function getBy($k,$v){
		$sql = "select * from ".self::$tablename." where $k=\"$v\"";
		$query = Executor::doit($sql);
		return Model::one($query[0],new UserData());
	}

	public static function getAll(){
		 $sql = "select * from ".self::$tablename;
		$query = Executor::doit($sql);
		return Model::many($query[0],new UserData());
	}

	public static function getAllBy($k,$v){
		 $sql = "select * from ".self::$tablename." where $k=\"$v\"";
		$query = Executor::doit($sql);
		return Model::many($query[0],new UserData());
	}


	public static function getLike($q){
		$sql = "select * from ".self::$tablename." where name like '%$q%'";
		$query = Executor::doit($sql);
		return Model::many($query[0],new UserData());
	}

	public static function getBySQL($sql){
		$query = Executor::doit($sql);
		return Model::many($query[0],new UserData());
	}

	public static function getAllTeams(){
		$sql = "select * from ".self::$tablename." where kind=3 and status=1 order by name asc";
		$query = Executor::doit($sql);
		return Model::many($query[0], new UserData());
	}

	public static function getTeamById($id){
		$id = intval($id);
		if($id <= 0) return null;
		$sql = "select * from ".self::$tablename." where id=$id and kind=3 and status=1 limit 1";
		$query = Executor::doit($sql);
		return Model::one($query[0], new UserData());
	}

	public function getRoleTitle(){
		if (!empty($this->role_title)) {
			return $this->role_title;
		}
		switch(intval($this->id)) {
			case 1: return "Director de Soluciones Digitales & IA";
			case 2: return "Gerente de Producto & Tech Lead";
			case 3: return "Ingeniero de IA, BI & Automatización";
			case 4: return "Desarrollador Web & Soporte Dev";
			case 5: return "Analista de Datos & Soporte BI";
			default: return (intval($this->kind) === 3) ? "Equipo" : (($this->kind == 1) ? "Administrador TI" : "Especialista");
		}
	}

}

?>