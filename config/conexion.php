<?php
class Conexion {
    
    private $host = "localhost";
    private $user = "root";
    private $pass = "16102000"; 
    private $db   = "home_care_db";
    protected $conn;


    public function __construct() {
        try {
            
            $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->db);

            if ($this->conn->connect_error) {
                throw new Exception("Error de conexión a MySQL: " . $this->conn->connect_error);
            }

            // Establecemos el juego de caracteres correcto para evitar problemas con tildes o la 'ñ'
            $this->conn->set_charset("utf8mb4");

        } catch (Exception $e) {
           
            die("Error crítico en el sistema: " . $e->getMessage());
        }
    }

    public function getConnection() {
        return $this->conn;
    }

    public function cerrar() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
?>