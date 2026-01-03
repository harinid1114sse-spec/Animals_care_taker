<?php
header("Content-Type: application/json");
require_once "config.php";
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    if (isset($_GET['appointment_id'])) { $aid = intval($_GET['appointment_id']); $stmt=$conn->prepare("SELECT * FROM consultations WHERE appointment_id = ?"); $stmt->bind_param("i",$aid); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; echo json_encode(["status"=>"success","consultations"=>$rows]); exit; }
    if (isset($_GET['id'])) { $id=intval($_GET['id']); $stmt=$conn->prepare("SELECT * FROM consultations WHERE id = ?"); $stmt->bind_param("i",$id); $stmt->execute(); echo json_encode($stmt->get_result()->fetch_assoc()); exit; }
    echo json_encode(["status"=>"error","message"=>"appointment_id or id required"]); exit;

} elseif ($method === 'POST') {
    $input=json_decode(file_get_contents('php://input'), true);
    $appointment_id = intval($input['appointment_id'] ?? 0); $vet_id = intval($input['vet_id'] ?? 0);
    if(!$appointment_id || !$vet_id){ echo json_encode(["status"=>"error","message"=>"appointment_id and vet_id required"]); exit; }
    $notes = $input['notes'] ?? null; $prescriptions = $input['prescriptions'] ?? null; $followup_date = $input['followup_date'] ?? null;
    $stmt=$conn->prepare("INSERT INTO consultations (appointment_id, vet_id, notes, prescriptions, followup_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $appointment_id, $vet_id, $notes, $prescriptions, $followup_date);
    if($stmt->execute()) echo json_encode(["status"=>"success","id"=>$stmt->insert_id]); else echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    exit;

} elseif ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $input); $id=intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt=$conn->prepare("UPDATE consultations SET notes = COALESCE(?, notes), prescriptions = COALESCE(?, prescriptions), followup_date = COALESCE(?, followup_date) WHERE id = ?");
    $stmt->bind_param("sssi", $input['notes'] ?? null, $input['prescriptions'] ?? null, $input['followup_date'] ?? null, $id);
    if($stmt->execute()) echo json_encode(["status"=>"success","affected"=>$stmt->affected_rows]); else echo json_encode(["status"=>"error"]);
    exit;

} else { echo json_encode(["status"=>"error","message"=>"Unsupported method"]); }
$conn->close();
?>
