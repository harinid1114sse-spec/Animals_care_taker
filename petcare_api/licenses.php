<?php
header("Content-Type: application/json");
require_once "config.php";
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    if (isset($_GET['pet_id'])) { $pet_id=intval($_GET['pet_id']); $stmt=$conn->prepare("SELECT * FROM licenses WHERE pet_id=? ORDER BY created_at DESC"); $stmt->bind_param("i",$pet_id); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; echo json_encode(["status"=>"success","licenses"=>$rows]); exit; }
    if (isset($_GET['id'])) { $id=intval($_GET['id']); $stmt=$conn->prepare("SELECT * FROM licenses WHERE id=?"); $stmt->bind_param("i",$id); $stmt->execute(); echo json_encode($stmt->get_result()->fetch_assoc()); exit; }
    echo json_encode(["status"=>"error","message"=>"pet_id or id required"]); exit;

} elseif ($method === 'POST') {
    $input=json_decode(file_get_contents('php://input'), true);
    $pet_id = intval($input['pet_id'] ?? 0); if(!$pet_id){ echo json_encode(["status"=>"error","message"=>"pet_id required"]); exit; }
    $license_number = $input['license_number'] ?? null; $issue_date=$input['issue_date'] ?? null; $expiry_date=$input['expiry_date'] ?? null; $issuing_authority=$input['issuing_authority'] ?? null; $document_url=$input['document_url'] ?? null;
    $stmt=$conn->prepare("INSERT INTO licenses (pet_id, license_number, issue_date, expiry_date, issuing_authority, document_url) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $pet_id, $license_number, $issue_date, $expiry_date, $issuing_authority, $document_url);
    if($stmt->execute()) echo json_encode(["status"=>"success","id"=>$stmt->insert_id]); else echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    exit;

} elseif ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $input); $id=intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt=$conn->prepare("UPDATE licenses SET license_number = COALESCE(?, license_number), issue_date = COALESCE(?, issue_date), expiry_date = COALESCE(?, expiry_date), issuing_authority = COALESCE(?, issuing_authority), document_url = COALESCE(?, document_url) WHERE id = ?");
    $stmt->bind_param("sssssi", $input['license_number'] ?? null, $input['issue_date'] ?? null, $input['expiry_date'] ?? null, $input['issuing_authority'] ?? null, $input['document_url'] ?? null, $id);
    if($stmt->execute()) echo json_encode(["status"=>"success","affected"=>$stmt->affected_rows]); else echo json_encode(["status"=>"error"]);
    exit;

} else { echo json_encode(["status"=>"error","message"=>"Unsupported method"]); }
$conn->close();
?>
