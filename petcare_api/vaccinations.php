<?php
header("Content-Type: application/json");
require_once "config.php";

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM vaccinations WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc());
        exit;
    }
    $pet_id = isset($_GET['pet_id']) ? intval($_GET['pet_id']) : 0;
    $farm_id = isset($_GET['farm_animal_id']) ? intval($_GET['farm_animal_id']) : 0;
    if ($pet_id) {
        $stmt = $conn->prepare("SELECT * FROM vaccinations WHERE pet_id = ? ORDER BY given_date DESC");
        $stmt->bind_param("i", $pet_id);
    } elseif ($farm_id) {
        $stmt = $conn->prepare("SELECT * FROM vaccinations WHERE farm_animal_id = ? ORDER BY given_date DESC");
        $stmt->bind_param("i", $farm_id);
    } else {
        echo json_encode(["status"=>"error","message"=>"pet_id or farm_animal_id required"]);
        exit;
    }
    $stmt->execute(); $res = $stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; echo json_encode(["status"=>"success","vaccinations"=>$rows]); exit;

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $pet_id = isset($input['pet_id']) ? intval($input['pet_id']) : null;
    $farm_id = isset($input['farm_animal_id']) ? intval($input['farm_animal_id']) : null;
    $vaccine_name = $input['vaccine_name'] ?? '';
    if (!$vaccine_name || (!$pet_id && !$farm_id)) { echo json_encode(["status"=>"error","message"=>"vaccine_name and pet_id/farm_animal_id required"]); exit; }
    $given_date = $input['given_date'] ?? null; $next_due_date = $input['next_due_date'] ?? null; $dose = $input['dose'] ?? null; $notes = $input['notes'] ?? null;
    $stmt = $conn->prepare("INSERT INTO vaccinations (pet_id, farm_animal_id, vaccine_name, given_date, next_due_date, dose, notes, done_flag) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $done = isset($input['done_flag']) ? intval($input['done_flag']) : 0;
    $stmt->bind_param("iisssssi", $pet_id, $farm_id, $vaccine_name, $given_date, $next_due_date, $dose, $notes, $done);
    if ($stmt->execute()) echo json_encode(["status"=>"success","id"=>$stmt->insert_id]); else echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    exit;

} elseif ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $input);
    $id = intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt = $conn->prepare("UPDATE vaccinations SET vaccine_name = COALESCE(?, vaccine_name), given_date = COALESCE(?, given_date), next_due_date = COALESCE(?, next_due_date), dose = COALESCE(?, dose), notes = COALESCE(?, notes), done_flag = COALESCE(?, done_flag) WHERE id = ?");
    $stmt->bind_param("ssssiii", $input['vaccine_name'] ?? null, $input['given_date'] ?? null, $input['next_due_date'] ?? null, $input['dose'] ?? null, $input['notes'] ?? null, $input['done_flag'] ?? null, $id);
    if ($stmt->execute()) echo json_encode(["status"=>"success","affected"=>$stmt->affected_rows]); else echo json_encode(["status"=>"error"]);
    exit;

} elseif ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input);
    $id = intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt = $conn->prepare("DELETE FROM vaccinations WHERE id = ?"); $stmt->bind_param("i", $id); if($stmt->execute()) echo json_encode(["status"=>"success"]); else echo json_encode(["status"=>"error"]);
    exit;

} else { echo json_encode(["status"=>"error","message"=>"Unsupported method"]); }
$conn->close();
?>
