<?php
class TeamPortalConfigData {
	public static $tablename = "legteam_portal_config";

	public $id;
	public $team_id;
	public $portal_title;
	public $portal_subtitle;
	public $portal_logo;
	public $primary_color;
	public $hero_bg_start;
	public $hero_bg_mid;
	public $hero_bg_end;
	public $cards_section_title;
	public $categories_config;
	public $desc_field_title;
	public $desc_field_placeholder;
	public $custom_field_enabled;
	public $custom_field_label;
	public $custom_field_placeholder;
	public $updated_at;

	public function __construct() {
		$this->id = 0;
		$this->team_id = 0;
		$this->portal_title = "";
		$this->portal_subtitle = "";
		$this->portal_logo = "";
		$this->primary_color = "#321fdb";
		$this->hero_bg_start = "#0f172a";
		$this->hero_bg_mid = "#1e1b4b";
		$this->hero_bg_end = "#172554";
		$this->cards_section_title = "";
		$this->categories_config = "";
		$this->desc_field_title = "";
		$this->desc_field_placeholder = "";
		$this->custom_field_enabled = 0;
		$this->custom_field_label = "";
		$this->custom_field_placeholder = "";
		$this->updated_at = "";
	}

	public static function getByTeamId($teamId) {
		$con = Database::getCon();
		$tId = intval($teamId);
		$sql = "SELECT * FROM " . self::$tablename . " WHERE team_id = $tId LIMIT 1";
		$query = Executor::doit($sql);
		$item = Model::one($query[0], new self());
		if (!$item) {
			$item = new self();
			$item->team_id = $tId;
		}
		return $item;
	}

	public function save() {
		$con = Database::getCon();
		$existing = self::getByTeamId($this->team_id);

		$p_title = $con->real_escape_string($this->portal_title ?? "");
		$p_subtitle = $con->real_escape_string($this->portal_subtitle ?? "");
		$p_logo = $con->real_escape_string($this->portal_logo ?? "");
		$p_color = $con->real_escape_string($this->primary_color ?: "#321fdb");
		$bg_start = $con->real_escape_string($this->hero_bg_start ?: "#0f172a");
		$bg_mid = $con->real_escape_string($this->hero_bg_mid ?: "#1e1b4b");
		$bg_end = $con->real_escape_string($this->hero_bg_end ?: "#172554");
		$cards_title = $con->real_escape_string($this->cards_section_title ?? "");
		$cat_cfg = $con->real_escape_string($this->categories_config ?? "");
		$desc_title = $con->real_escape_string($this->desc_field_title ?? "");
		$desc_ph = $con->real_escape_string($this->desc_field_placeholder ?? "");
		$cf_enabled = intval($this->custom_field_enabled ?? 0);
		$cf_label = $con->real_escape_string($this->custom_field_label ?? "");
		$cf_ph = $con->real_escape_string($this->custom_field_placeholder ?? "");

		if ($existing && intval($existing->id) > 0) {
			$sql = "UPDATE " . self::$tablename . " SET 
				portal_title = '$p_title',
				portal_subtitle = '$p_subtitle',
				portal_logo = '$p_logo',
				primary_color = '$p_color',
				hero_bg_start = '$bg_start',
				hero_bg_mid = '$bg_mid',
				hero_bg_end = '$bg_end',
				cards_section_title = '$cards_title',
				categories_config = '$cat_cfg',
				desc_field_title = '$desc_title',
				desc_field_placeholder = '$desc_ph',
				custom_field_enabled = $cf_enabled,
				custom_field_label = '$cf_label',
				custom_field_placeholder = '$cf_ph',
				updated_at = NOW()
				WHERE id = " . intval($existing->id);
			return Executor::doit($sql);
		} else {
			$sql = "INSERT INTO " . self::$tablename . " (
				team_id, portal_title, portal_subtitle, portal_logo, primary_color,
				hero_bg_start, hero_bg_mid, hero_bg_end, cards_section_title,
				categories_config, desc_field_title, desc_field_placeholder,
				custom_field_enabled, custom_field_label, custom_field_placeholder, updated_at
			) VALUES (
				$this->team_id, '$p_title', '$p_subtitle', '$p_logo', '$p_color',
				'$bg_start', '$bg_mid', '$bg_end', '$cards_title',
				'$cat_cfg', '$desc_title', '$desc_ph',
				$cf_enabled, '$cf_label', '$cf_ph', NOW()
			)";
			return Executor::doit($sql);
		}
	}

	public function getParsedCategories() {
		if (!empty($this->categories_config)) {
			$decoded = json_decode($this->categories_config, true);
			if (is_array($decoded) && count($decoded) > 0) {
				return $decoded;
			}
		}
		return self::getDefaultCategories();
	}

	public static function getDefaultCategories() {
		return [
			[
				"id" => 1,
				"category_id" => 6,
				"title" => "Automatización & IA",
				"desc" => "Flujos RPA, agentes inteligentes, asistentes y procesamiento de datos."
			],
			[
				"id" => 2,
				"category_id" => 7,
				"title" => "Desarrollo Web & Apps",
				"desc" => "Portales internos, módulos web, interfaces y soluciones a la medida."
			],
			[
				"id" => 3,
				"category_id" => 8,
				"title" => "Integraciones & APIs",
				"desc" => "Conexión entre plataformas, webhooks, sincronización y servicios."
			],
			[
				"id" => 4,
				"category_id" => 9,
				"title" => "Dashboards & BI",
				"desc" => "Tableros de analítica, indicadores clave y reportería automatizada."
			],
			[
				"id" => 5,
				"category_id" => 10,
				"title" => "Soporte & Optimización",
				"desc" => "Mejora de sistemas existentes, resolución de incidencias y mantenimiento."
			]
		];
	}
}
?>
