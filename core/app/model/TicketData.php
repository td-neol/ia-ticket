<?php

class TicketData {
	public static $tablename = "legticket";

	private static function getTeamScope($alias = ""){
		$teamId = UserData::getCurrentTeamId();
		if($teamId <= 0){
			return "";
		}
		$prefix = $alias !== "" ? $alias."." : "";
		return " AND ".$prefix."team_id=".$teamId;
	}

	public function __construct(){
		$this->name = "";
		$this->lastname = "";
		$this->email = "";
		$this->password = "";
		$this->assigned_member_id = 0;
		$this->created_at = "NOW()";
	}

	public function getProject(){ return ProjectData::getById($this->project_id); }
	public function getPriority(){ return PriorityData::getById($this->priority_id); }
	public function getStatus(){ return StatusData::getById($this->status_id); }
	public function getKind(){ return KindData::getById($this->kind_id); }
	public function getCategory(){ return CategoryData::getById($this->category_id); }
	public function getAsigned(){
		if(intval($this->assigned_member_id ?? 0) > 0){
			$member = TeamMemberData::getByIdForTeam($this->assigned_member_id, $this->team_id);
			if($member){
				return $member;
			}
		}
		return UserData::getById($this->asigned_id);
	}

	public function add(){
		$team_id = UserData::getCurrentTeamId();
		$fte_hours = floatval($this->fte_hours ?? 0);
		$fte_people = intval($this->fte_people ?? 0);
		$fte_cost_hour = 0;
		$fte_annual_savings = 0;

		$lic_current_cost = floatval($this->lic_current_cost ?? 0);
		$lic_new_cost = floatval($this->lic_new_cost ?? 0);
		$lic_net_savings = floatval($this->lic_net_savings ?? max(0, $lic_current_cost - $lic_new_cost));

		$err_incidents_month = intval($this->err_incidents_month ?? 0);
		$err_reprocess_cost = floatval($this->err_reprocess_cost ?? 0);
		$err_annual_savings = floatval($this->err_annual_savings ?? ($err_incidents_month * $err_reprocess_cost * 12));

		$total_annual_savings = floatval($this->total_annual_savings ?? ($lic_net_savings + $err_annual_savings));
		$roi_notes = addslashes($this->roi_notes ?? "");
		$assigned_member_id = intval($this->assigned_member_id ?? 0);

		$sql = "insert into legticket (
			code, team_id, notificador, email, title, description, category_id, project_id, priority_id,
			user_id, status_id, kind_id, subkind_id, person_id, asigned_id, assigned_member_id, file, file2,
			fte_hours, fte_people, fte_cost_hour, fte_annual_savings,
			lic_current_cost, lic_new_cost, lic_net_savings,
			err_incidents_month, err_reprocess_cost, err_annual_savings,
			total_annual_savings, roi_notes,
			created_at, updated_at
		) value (
			\"$this->code\", $team_id, \"$this->notificador\", \"$this->email\", \"$this->title\", \"$this->description\", 
			$this->category_id, $this->project_id, $this->priority_id, $this->user_id, 
			$this->status_id, $this->kind_id, $this->subkind_id, $this->person_id, $this->asigned_id, $assigned_member_id,
			\"$this->file\", \"$this->file2\",
			$fte_hours, $fte_people, $fte_cost_hour, $fte_annual_savings,
			$lic_current_cost, $lic_new_cost, $lic_net_savings,
			$err_incidents_month, $err_reprocess_cost, $err_annual_savings,
			$total_annual_savings, \"$roi_notes\",
			NOW(), NOW()
		)";
		return Executor::doit($sql);
	}

	public static function delById($id){
		$sql = "delete from ".self::$tablename." where id=".intval($id).self::getTeamScope();
		Executor::doit($sql);
	}

	public function del(){
		$sql = "delete from ".self::$tablename." where id=".intval($this->id).self::getTeamScope();
		Executor::doit($sql);
	}

	public function update(){
		$fte_hours = floatval($this->fte_hours ?? 0);
		$fte_people = intval($this->fte_people ?? 0);
		$fte_cost_hour = 0;
		$fte_annual_savings = 0;

		$lic_current_cost = floatval($this->lic_current_cost ?? 0);
		$lic_new_cost = floatval($this->lic_new_cost ?? 0);
		$lic_net_savings = floatval($this->lic_net_savings ?? max(0, $lic_current_cost - $lic_new_cost));

		$err_incidents_month = intval($this->err_incidents_month ?? 0);
		$err_reprocess_cost = floatval($this->err_reprocess_cost ?? 0);
		$err_annual_savings = floatval($this->err_annual_savings ?? ($err_incidents_month * $err_reprocess_cost * 12));

		$total_annual_savings = floatval($this->total_annual_savings ?? ($lic_net_savings + $err_annual_savings));
		$roi_notes = addslashes($this->roi_notes ?? "");
		$assigned_member_id = intval($this->assigned_member_id ?? 0);

		$sql = "update ".self::$tablename." set 
			code=\"$this->code\", notificador=\"$this->notificador\", email=\"$this->email\", title=\"$this->title\", category_id=\"$this->category_id\", 
			project_id=\"$this->project_id\", priority_id=\"$this->priority_id\", description=\"$this->description\", 
			status_id=\"$this->status_id\", kind_id=\"$this->kind_id\", subkind_id=$this->subkind_id, 
			updated_at=NOW(), person_id=$this->person_id, asigned_id=$this->asigned_id, assigned_member_id=$assigned_member_id,
			fte_hours=$fte_hours, fte_people=$fte_people, fte_cost_hour=$fte_cost_hour, fte_annual_savings=$fte_annual_savings,
			lic_current_cost=$lic_current_cost, lic_new_cost=$lic_new_cost, lic_net_savings=$lic_net_savings,
			err_incidents_month=$err_incidents_month, err_reprocess_cost=$err_reprocess_cost, err_annual_savings=$err_annual_savings,
			total_annual_savings=$total_annual_savings, roi_notes=\"$roi_notes\"
			where id=".intval($this->id).self::getTeamScope();
		Executor::doit($sql);
	}

	public function upd_status(){
		$sql = "update ".self::$tablename." set status_id=".intval($this->status_id).", updated_at=NOW() where id=".intval($this->id).self::getTeamScope();
		Executor::doit($sql);
	}

	public static function getById($id){
		$sql = "select t.* from ".self::$tablename." t where t.id=".intval($id).self::getTeamScope("t");
		$query = Executor::doit($sql);
		return Model::one($query[0],new TicketData());
	}

	public static function getByCode($code){
		$con = Database::getCon();
		$c = $con->real_escape_string(trim($code));
		$sql = "select t.* from ".self::$tablename." t where t.code='$c'".self::getTeamScope("t")." limit 1";
		$query = Executor::doit($sql);
		return Model::one($query[0], new TicketData());
	}

	public static function getAllByCode($code){
		$con = Database::getCon();
		$c = $con->real_escape_string(trim($code));
		$sql = "select t.* from ".self::$tablename." t where (t.code='$c' or t.code like '$c-%')".self::getTeamScope("t")." order by t.id asc";
		$query = Executor::doit($sql);
		return Model::many($query[0], new TicketData());
	}

	public static function getAll(){
		$sql = "select t.* from ".self::$tablename." t where 1=1".self::getTeamScope("t")." order by t.created_at desc";
		$query = Executor::doit($sql);
		return Model::many($query[0],new TicketData());
	}

	public static function getAllByStatus($s){
		$sql = "select t.* from ".self::$tablename." t where t.status_id=".intval($s).self::getTeamScope("t")." order by t.created_at desc";
		$query = Executor::doit($sql);
		return Model::many($query[0],new TicketData());
	}

	public static function getAllPendings(){
		$sql = "select t.* from ".self::$tablename." t where t.status_id=1".self::getTeamScope("t");
		$query = Executor::doit($sql);
		return Model::many($query[0],new TicketData());
	}

	public static function getBySQL($sql){
		if(UserData::isTeamAccount()){
			throw new RuntimeException("Las consultas libres de tickets no están disponibles para cuentas de equipo.");
		}
		$query = Executor::doit($sql);
		return Model::many($query[0],new TicketData());
	}

	public static function buildWhereClause($filters = array()){
		$con = Database::getCon();
		$where = array("1=1");
		$teamScope = self::getTeamScope("t");
		if($teamScope !== ""){
			$where[] = substr($teamScope, 5);
		}

		if(!empty($filters["start_date"])){
			$sd = $con->real_escape_string($filters["start_date"]);
			$where[] = "DATE(t.created_at) >= '$sd'";
		}
		if(!empty($filters["end_date"])){
			$ed = $con->real_escape_string($filters["end_date"]);
			$where[] = "DATE(t.created_at) <= '$ed'";
		}
		if(!empty($filters["status_id"])){
			$where[] = "t.status_id = ".intval($filters["status_id"]);
		} else if(!empty($filters["hide_completed"])){
			$where[] = "t.status_id != 3";
		}
		if(!empty($filters["priority_id"])){
			$where[] = "t.priority_id = ".intval($filters["priority_id"]);
		}
		if(!empty($filters["project_id"])){
			$where[] = "t.project_id = ".intval($filters["project_id"]);
		}
		if(!empty($filters["category_id"])){
			$where[] = "t.category_id = ".intval($filters["category_id"]);
		}
		if(!empty($filters["asigned_id"])){
			$where[] = "t.asigned_id = ".intval($filters["asigned_id"]);
		}
		if(!empty($filters["assigned_member_id"])){
			$where[] = "t.assigned_member_id = ".intval($filters["assigned_member_id"]);
		}
		if(!empty($filters["kind_id"])){
			$where[] = "t.kind_id = ".intval($filters["kind_id"]);
		}
		if(!empty($filters["q"])){
			$q = $con->real_escape_string($filters["q"]);
			$where[] = "(t.code LIKE '%$q%' OR t.title LIKE '%$q%' OR t.notificador LIKE '%$q%' OR t.description LIKE '%$q%')";
		}

		return implode(" AND ", $where);
	}

	public static function getFiltered($filters = array()){
		$where = self::buildWhereClause($filters);
		$sql = "SELECT 
					t.*,
					IFNULL(s.name, 'Sin Estado') AS status_name,
					IFNULL(p.name, 'Sin Prioridad') AS priority_name,
					IFNULL(pr.name, 'Sin Proyecto') AS project_name,
					IFNULL(c.name, 'Sin Categoría') AS category_name,
					IFNULL(k.name, 'Ticket') AS kind_name,
					CASE
						WHEN t.assigned_member_id > 0 THEN IFNULL(tm.name, 'Integrante no disponible')
						ELSE IFNULL(CONCAT(ua.name, ' ', ua.lastname), 'Sin Asignar')
					END AS asigned_name,
					IFNULL(CONCAT(uc.name, ' ', uc.lastname), 'Sistema') AS creator_name,
					IFNULL(CONCAT(pe.name, ' ', pe.lastname), 'Interno') AS person_name,
					TIMESTAMPDIFF(HOUR, t.created_at, IFNULL(t.updated_at, NOW())) AS elapsed_hours
				FROM ".self::$tablename." t
				LEFT JOIN legstatus s ON t.status_id = s.id
				LEFT JOIN legpriority p ON t.priority_id = p.id
				LEFT JOIN legproject pr ON t.project_id = pr.id
				LEFT JOIN legcategory c ON t.category_id = c.id
				LEFT JOIN legkind k ON t.kind_id = k.id
				LEFT JOIN user ua ON t.asigned_id = ua.id
				LEFT JOIN legteam_member tm ON t.assigned_member_id = tm.id AND t.team_id = tm.team_id
				LEFT JOIN user uc ON t.user_id = uc.id
				LEFT JOIN person pe ON t.person_id = pe.id
				WHERE $where
				ORDER BY t.created_at DESC";
		$query = Executor::doit($sql);
		return Model::many($query[0], new TicketData());
	}

	public static function getKPIs($filters = array()){
		$kpiFilters = $filters;
		unset($kpiFilters["hide_completed"]);
		$where = self::buildWhereClause($kpiFilters);
		$sql = "SELECT 
					COUNT(*) AS total,
					SUM(CASE WHEN t.status_id = 1 THEN 1 ELSE 0 END) AS pendientes,
					SUM(CASE WHEN t.status_id = 2 THEN 1 ELSE 0 END) AS en_desarrollo,
					SUM(CASE WHEN t.status_id = 5 THEN 1 ELSE 0 END) AS en_revision,
					SUM(CASE WHEN t.status_id = 3 THEN 1 ELSE 0 END) AS terminados,
					SUM(CASE WHEN t.status_id = 4 THEN 1 ELSE 0 END) AS cancelados,
					SUM(CASE WHEN t.priority_id = 1 THEN 1 ELSE 0 END) AS prioridad_alta,
					IFNULL(SUM(t.fte_hours * IF(t.fte_people > 0, t.fte_people, 1) * 52), 0) AS total_fte_hours_annual,
					IFNULL(SUM(t.fte_hours), 0) AS total_fte_hours_weekly,
					IFNULL(SUM(t.lic_net_savings), 0) AS total_lic_savings,
					IFNULL(SUM(t.err_annual_savings), 0) AS total_err_savings,
					IFNULL(SUM(t.total_annual_savings), 0) AS grand_total_savings,
					ROUND(AVG(CASE WHEN t.status_id = 3 THEN TIMESTAMPDIFF(HOUR, t.created_at, t.updated_at) ELSE NULL END), 1) AS avg_hours
				FROM ".self::$tablename." t
				WHERE $where";
		$con = Database::getCon();
		$res = $con->query($sql);
		$row = $res ? $res->fetch_assoc() : array();
		$total = intval($row["total"] ?? 0);
		$terminados = intval($row["terminados"] ?? 0);
		$row["tasa_resolucion"] = $total > 0 ? round(($terminados / $total) * 100, 1) : 0;
		$row["avg_hours"] = $row["avg_hours"] !== null ? $row["avg_hours"] : 0;
		return $row;
	}

	public static function getGroupedStats($groupBy, $filters = array()){
		$where = self::buildWhereClause($filters);
		$con = Database::getCon();

		switch($groupBy){
			case "status":
				$sql = "SELECT IFNULL(s.name, 'Sin Estado') AS label, COUNT(*) AS total 
						FROM ".self::$tablename." t 
						LEFT JOIN legstatus s ON t.status_id = s.id 
						WHERE $where GROUP BY t.status_id, s.name ORDER BY t.status_id ASC";
				break;
			case "priority":
				$sql = "SELECT IFNULL(p.name, 'Sin Prioridad') AS label, COUNT(*) AS total 
						FROM ".self::$tablename." t 
						LEFT JOIN legpriority p ON t.priority_id = p.id 
						WHERE $where GROUP BY t.priority_id, p.name ORDER BY t.priority_id ASC";
				break;
			case "project":
				$sql = "SELECT IFNULL(pr.name, 'Sin Proyecto') AS label, COUNT(*) AS total,
						SUM(CASE WHEN t.status_id = 3 THEN 1 ELSE 0 END) AS resueltos,
						SUM(CASE WHEN t.status_id IN (1,2) THEN 1 ELSE 0 END) AS abiertos
						FROM ".self::$tablename." t 
						LEFT JOIN legproject pr ON t.project_id = pr.id 
						WHERE $where GROUP BY t.project_id, pr.name ORDER BY total DESC";
				break;
			case "category":
				$sql = "SELECT IFNULL(c.name, 'Sin Categoría') AS label, COUNT(*) AS total,
						IFNULL(SUM(t.total_annual_savings), 0) AS total_savings
						FROM ".self::$tablename." t 
						LEFT JOIN legcategory c ON t.category_id = c.id 
						WHERE $where GROUP BY t.category_id, c.name ORDER BY total DESC";
				break;
			case "agent":
				$sql = "SELECT CASE
							WHEN t.assigned_member_id > 0 THEN IFNULL(tm.name, 'Integrante no disponible')
							ELSE IFNULL(CONCAT(u.name, ' ', u.lastname), 'Sin Asignar')
						END AS label, COUNT(*) AS total,
						SUM(CASE WHEN t.status_id = 3 THEN 1 ELSE 0 END) AS resueltos,
						SUM(CASE WHEN t.status_id IN (1,2) THEN 1 ELSE 0 END) AS abiertos
						FROM ".self::$tablename." t 
						LEFT JOIN user u ON t.asigned_id = u.id 
						LEFT JOIN legteam_member tm ON t.assigned_member_id = tm.id AND t.team_id = tm.team_id
						WHERE $where GROUP BY t.assigned_member_id, tm.name, t.asigned_id, u.name, u.lastname ORDER BY total DESC";
				break;
			default:
				return array();
		}

		$res = $con->query($sql);
		$data = array();
		if($res){
			while($r = $res->fetch_assoc()){
				$data[] = $r;
			}
		}
		return $data;
	}
}
?>
