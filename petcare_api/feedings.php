<?php
header("Content-Type: application/json");
require_once "config.php";
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    if (isset($_GET['id'])) { $id=intval($_GET['id']); $stmt=$conn->prepare("SELECT * FROM feedings WHERE id=?"); $stmt->bind_param("i",$id); $stmt->execute(); echo json_encode($stmt->get_result()->fetch_assoc()); exit; }
    $pet_id = isset($_GET['pet_id'])?intval($_GET['pet_id']):0; $farm_id = isset($_GET['farm_animal_id'])?intval($_GET['farm_animal_id']):0;
    if ($pet_id) { $stmt=$conn->prepare("SELECT * FROM feedings WHERE pet_id=? ORDER BY created_at DESC"); $stmt->bind_param("i",$pet_id); }
    elseif ($farm_id) { $stmt=$conn->prepare("SELECT * FROM feedings WHERE farm_animal_id=? ORDER BY created_at DESC"); $stmt->bind_param("i",$farm_id); }
    else { echo json_encode(["status"=>"error","message"=>"pet_id or farm_animal_id required"]); exit; }
    $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; echo json_encode(["status"=>"success","feedings"=>$rows]); exit;

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $pet_id = isset($input['pet_id']) ? intval($input['pet_id']) : null;
    $farm_id = isset($input['farm_animal_id']) ? intval($input['farm_animal_id']) : null;
    $time_of_day = $input['time_of_day'] ?? '';
    if (!$time_of_day || (!$pet_id && !$farm_id)) { echo json_encode(["status"=>"error","message"=>"time_of_day and pet_id/farm_animal_id required"]); exit; }
    $food_description = $input['food_description'] ?? null; $quantity = $input['quantity'] ?? null; $notes = $input['notes'] ?? null;
    $stmt = $conn->prepare("INSERT INTO feedings (pet_id, farm_animal_id, time_of_day, food_description, quantity, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissss", $pet_id, $farm_id, $time_of_day, $food_description, $quantity, $notes);
    if ($stmt->execute()) echo json_encode(["status"=>"success","id"=>$stmt->insert_id]); else echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    exit;

} elseif ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $input); $id = intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt = $conn->prepare("UPDATE feedings SET time_of_day = COALESCE(?, time_of_day), food_description = COALESCE(?, food_description), quantity = COALESCE(?, quantity), notes = COALESCE(?, notes) WHERE id = ?");
    $stmt->bind_param("ssssi", $input['time_of_day'] ?? null, $input['food_description'] ?? null, $input['quantity'] ?? null, $input['notes'] ?? null, $id);
    if ($stmt->execute()) echo json_encode(["status"=>"success","affected"=>$stmt->affected_rows]); else echo json_encode(["status"=>"error"]);
    exit;

} elseif ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input); $id=intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt=$conn->prepare("DELETE FROM feedings WHERE id=?"); $stmt->bind_param("i",$id); if($stmt->execute()) echo json_encode(["status"=>"success"]); else echo json_encode(["status"=>"error"]); exit;

} else { echo json_encode(["status"=>"error","message"=>"Unsupported method"]); }
$conn->close();
?>
