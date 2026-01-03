<?php
header("Content-Type: application/json");
require_once "config.php";
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    if (isset($_GET['id'])) { $id=intval($_GET['id']); $stmt=$conn->prepare("SELECT * FROM farm_animals WHERE id=?"); $stmt->bind_param("i",$id); $stmt->execute(); echo json_encode($stmt->get_result()->fetch_assoc()); exit; }
    if (isset($_GET['owner_id'])) { $owner_id=intval($_GET['owner_id']); $stmt=$conn->prepare("SELECT * FROM farm_animals WHERE owner_id=? ORDER BY created_at DESC"); $stmt->bind_param("i",$owner_id); $stmt->execute(); $res=$stmt->get_result(); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; echo json_encode(["status"=>"success","farm_animals"=>$rows]); exit; }
    echo json_encode(["status"=>"error","message"=>"owner_id or id required"]); exit;

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $owner_id = intval($input['owner_id'] ?? 0); $name = $input['name'] ?? null; if(!$owner_id){ echo json_encode(["status"=>"error","message"=>"owner_id required"]); exit; }
    $species = $input['species'] ?? null; $breed = $input['breed'] ?? null; $tag_id = $input['tag_id'] ?? null; $dob_or_age = $input['dob_or_age'] ?? null; $location = $input['location'] ?? null;
    $stmt = $conn->prepare("INSERT INTO farm_animals (owner_id, name, species, breed, tag_id, dob_or_age, location) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $owner_id, $name, $species, $breed, $tag_id, $dob_or_age, $location);
    if ($stmt->execute()) echo json_encode(["status"=>"success","id"=>$stmt->insert_id]); else echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    exit;

} elseif ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $input); $id=intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt = $conn->prepare("UPDATE farm_animals SET name = COALESCE(?, name), species = COALESCE(?, species), breed = COALESCE(?, breed), tag_id = COALESCE(?, tag_id), dob_or_age = COALESCE(?, dob_or_age), location = COALESCE(?, location) WHERE id = ?");
    $stmt->bind_param("ssssssi", $input['name'] ?? null, $input['species'] ?? null, $input['breed'] ?? null, $input['tag_id'] ?? null, $input['dob_or_age'] ?? null, $input['location'] ?? null, $id);
    if ($stmt->execute()) echo json_encode(["status"=>"success","affected"=>$stmt->affected_rows]); else echo json_encode(["status"=>"error"]);
    exit;

} elseif ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input); $id=intval($input['id'] ?? 0); if(!$id){ echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt=$conn->prepare("DELETE FROM farm_animals WHERE id=?"); $stmt->bind_param("i",$id); if($stmt->execute()) echo json_encode(["status"=>"success"]); else echo json_encode(["status"=>"error"]); exit;

} else { echo json_encode(["status"=>"error","message"=>"Unsupported method"]); }
$conn->close();
?>
