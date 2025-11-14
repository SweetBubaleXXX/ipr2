<?php
header("Content-Type: application/json");

require_once "config/Database.php";
require_once "config/Auth.php";
require_once "models/OrderModel.php";

function jsonResponse($data, $status = 200)
{
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  exit;
}

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$headers = getallheaders();
$api_key = $headers["X-API-Key"] ?? $headers["x-api-key"] ?? null;

if (!$api_key) {
    jsonResponse(["error" => "API key is missing"], 401);
}

if (!$auth->checkApiKey($api_key)) {
  jsonResponse(["error" => "Invalid API key"], 401);
}

$order = new OrderModel($db);

$method = $_SERVER["REQUEST_METHOD"];
$uri = explode('/', trim($_SERVER['REQUEST_URI'], '/'));

// Basic routing: expecting /orders/{id}
if ($uri[0] !== 'orders') {
    jsonResponse(["error" => "Not Found"], 404);
}

$id = $uri[1] ?? null;

$inputData = json_decode(file_get_contents("php://input"), true) ?? [];

function filterInput($data)
{
  return [
    'title' => htmlspecialchars(strip_tags($data['title'] ?? "")),
    'date' => htmlspecialchars(strip_tags($data['date'] ?? "")),
    'location' => htmlspecialchars(strip_tags($data['location'] ?? "")),
    'description' => htmlspecialchars(strip_tags($data['description'] ?? "")),
  ];
}

switch ($method) {
  case "GET":
    if ($id) {
      $item = $order->readOne($id);
      if ($item) {
        jsonResponse($item);
      } else {
        jsonResponse(["error" => "Order not found"], 404);
      }
    } else {
      jsonResponse($order->readAll());
    }
    break;
  case "POST":
    $input = filterInput($inputData);
    if (empty($input["title"]) || empty($input["date"])) {
      jsonResponse(["error" => "Title and date are required"], 400);
    }
    $created = $order->create($input);
    if ($created) {
      jsonResponse(["message" => "Order created", "id" => $created], 201);
    } else {
      jsonResponse(["error" => "Failed to create order"], 500);
    }
    break;
  case "PUT":
    if (!$id) jsonResponse(["error" => "ID is required"], 400);
    $input = filterInput($inputData);
    if (empty($input["title"]) || empty($input["date"])) {
      jsonResponse(["error" => "Title and date are required"], 400);
    }
    $updated = $order->update($id, $input);
    if ($updated) {
      jsonResponse(["message" => "Order updated"]);
    } else {
      jsonResponse(["error" => "Order not found or failed to update"], 404);
    }
    break;
  case "DELETE":
    if (!$id) jsonResponse(["error" => "ID is required"], 400);
    $deleted = $order->delete($id);
    if ($deleted) {
      jsonResponse(["message" => "Order deleted"]);
    } else {
      jsonResponse(["error" => "Order not found or failed to delete"], 404);
    }
    break;
  default:
    jsonResponse(["error" => "Method not allowed"], 405);
}
