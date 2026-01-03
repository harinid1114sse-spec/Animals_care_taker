<?php
header("Content-Type: application/json");
require_once "config.php";
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    if (isset($_GET['user_id'])) { $uid=intval($_GET['user_id']); $stmt=$conn->prepare("SELECT * FROM symptom_reports WHERE user_id = ? ORDER BY created_at DESC"); $stmt->bind_param("i",$uid); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; echo json_encode(["status"=>"success","reports"=>$rows]); exit; }
    if (isset($_GET['id'])) { $id=intval($_GET['id']); $stmt=$conn->prepare("SELECT * FROM symptom_reports WHERE id = ?"); $stmt->bind_param("i",$id); $stmt->execute(); echo json_encode($stmt->get_result()->fetch_assoc()); exit; }
    echo json_encode(["status"=>"error","message"=>"user_id or id required"]); exit;

} elseif ($method === 'POST') {
    $input=json_decode(file_get_contents('php://input'), true);
    $user_id = intval($input['user_id'] ?? 0); if(!$user_id){ echo json_encode(["status"=>"error","message"=>"user_id required"]); exit; }
    $pet_id = isset($input['pet_id'])?intval($input['pet_id']):null; $symptoms_json = isset($input['symptoms'])?json_encode($input['symptoms']):($input['symptoms_text'] ?? null);
    $analysis = $input['analysis_result'] ?? null; $risk = $input['risk_level'] ?? null;
    $stmt=$conn->prepare("INSERT INTO symptom_reports (user_id, pet_id, symptoms_json, analysis_result, risk_level) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $user_id, $pet_id, $symptoms_json, $analysis, $risk);
    if($stmt->execute()) echo json_encode(["status"=>"success","id"=>$stmt->insert_id]); else echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    exit;

} else { echo json_encode(["status"=>"error","message"=>"Unsupported method"]); }
$conn->close();
?>
