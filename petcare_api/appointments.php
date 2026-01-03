<?php
header("Content-Type: application/json");
require_once "config.php";

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc());
        exit;
    }

    if (isset($_GET['owner_id'])) {
        $owner_id = intval($_GET['owner_id']);
        $stmt = $conn->prepare("SELECT a.*, p.name as pet_name FROM appointments a JOIN pets p ON a.pet_id = p.id WHERE owner_id = ? ORDER BY appointment_date DESC");
        $stmt->bind_param("i", $owner_id);
        $stmt->execute();
        $res = $stmt->get_result(); $rows = [];
        while ($r = $res->fetch_assoc()) $rows[] = $r;
        echo json_encode(["status"=>"success","appointments"=>$rows]);
        exit;
    }

    if (isset($_GET['vet_id'])) {
        $vet_id = intval($_GET['vet_id']);
        $stmt = $conn->prepare("SELECT a.*, p.name as pet_name, u.full_name as owner_name FROM appointments a JOIN pets p ON a.pet_id = p.id JOIN users u ON a.owner_id = u.id WHERE a.vet_id = ? ORDER BY appointment_date DESC");
        $stmt->bind_param("i", $vet_id);
        $stmt->execute();
        $res = $stmt->get_result(); $rows = [];
        while ($r = $res->fetch_assoc()) $rows[] = $r;
        echo json_encode(["status"=>"success","appointments"=>$rows]);
        exit;
    }

    echo json_encode(["status"=>"error","message"=>"owner_id, vet_id or id required"]);
    exit;

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $pet_id = intval($input['pet_id'] ?? 0);
    $owner_id = intval($input['owner_id'] ?? 0);
    $vet_id = isset($input['vet_id']) ? intval($input['vet_id']) : null;
    $appointment_date = $input['appointment_date'] ?? null;
    $appointment_time = $input['appointment_time'] ?? null;
    $reason = $input['reason'] ?? null;
    if (!$pet_id || !$owner_id || !$appointment_date) {
        echo json_encode(["status"=>"error","message"=>"pet_id, owner_id, appointment_date required"]);
        exit;
    }
    $stmt = $conn->prepare("INSERT INTO appointments (pet_id, owner_id, vet_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisss", $pet_id, $owner_id, $vet_id, $appointment_date, $appointment_time, $reason);
    if ($stmt->execute()) echo json_encode(["status"=>"success","appointment_id"=>$stmt->insert_id]); else echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    exit;

} elseif ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $input);
    $id = intval($input['id'] ?? 0);
    if (!$id) { echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    // allow updating status or vet_id or appointment time/date
    $status = $input['status'] ?? null;
    $vet_id = isset($input['vet_id']) ? intval($input['vet_id']) : null;
    $appointment_date = $input['appointment_date'] ?? null;
    $appointment_time = $input['appointment_time'] ?? null;
    $stmt = $conn->prepare("UPDATE appointments SET status = COALESCE(?, status), vet_id = COALESCE(?, vet_id), appointment_date = COALESCE(?, appointment_date), appointment_time = COALESCE(?, appointment_time) WHERE id = ?");
    $stmt->bind_param("siisi", $status, $vet_id, $appointment_date, $appointment_time, $id);
    if ($stmt->execute()) echo json_encode(["status"=>"success","affected"=>$stmt->affected_rows]); else echo json_encode(["status"=>"error"]);
    exit;

} elseif ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input);
    $id = intval($input['id'] ?? 0);
    if (!$id) { echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) echo json_encode(["status"=>"success"]); else echo json_encode(["status"=>"error"]);
    exit;

} else {
    echo json_encode(["status"=>"error","message"=>"Unsupported method"]);
}

$conn->close();
?>
