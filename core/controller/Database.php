<?php
class Database {
	public static $db;
	public static $con;

	function __construct(){
		// Entorno Local (XAMPP MariaDB Puerto 3307)
		$this->user = "root";
		$this->pass = "";
		$this->host = "127.0.0.1";
		$this->ddbb = "iaticket";
		$this->port = 3307;

		// Entorno Producción (cPanel psicofarma.tech) - Descomentar al migrar:
		// $this->user = "biogente_psicofar2";
		// $this->pass = "Jzm75422.";
		// $this->host = "localhost";
		// $this->ddbb = "biogente_vcard";
		// $this->port = 3306;
	}

	function connect(){
		$con = new mysqli($this->host, $this->user, $this->pass, $this->ddbb, $this->port);
		$con->set_charset("utf8mb4");
		$con->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
		return $con;
	}

	public static function getCon(){
		if(self::$con==null && self::$db==null){
			self::$db = new Database();
			self::$con = self::$db->connect();
		}
		return self::$con;
	}
}
?>
