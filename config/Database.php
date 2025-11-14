<?php
class Database
{
  private $host = "db";
  private $db_name = "api_db";
  private $username = "user";
  private $password = "password";
  public $conn;

  public function getConnection()
  {
    $this->conn = null;
    try {
      $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
      $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
      $this->conn->exec("set names utf8");
    } catch (PDOException $e) {
      http_response_code(500);
      echo json_encode(["error" => "Database connection error"]);
      exit;
    }
    return $this->conn;
  }
}
