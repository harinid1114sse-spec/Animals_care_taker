<?php
header("Content-Type: application/json");
require_once "config.php";

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // list pets by owner_id or single pet by id
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM pets WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res->fetch_assoc());
        exit;
    }

    $owner_id = isset($_GET['owner_id']) ? intval($_GET['owner_id']) : 0;
    if ($owner_id) {
        $stmt = $conn->prepare("SELECT * FROM pets WHERE owner_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $owner_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) $rows[] = $row;
        echo json_encode(["status"=>"success","pets"=>$rows]);
        exit;
    }

    echo json_encode(["status"=>"error","message"=>"owner_id or id required"]);
    exit;

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $owner_id = intval($input['owner_id'] ?? 0);
    $name = $input['name'] ?? '';
    if (!$owner_id || !$name) {
        echo json_encode(["status"=>"error","message"=>"owner_id and name required"]);
        exit;
    }

    $species = $input['species'] ?? null;
    $breed = $input['breed'] ?? null;
    $sex = $input['sex'] ?? null;
    $dob_or_age = $input['dob_or_age'] ?? null;
    $photo_url = $input['photo_url'] ?? null;
    $microchip_id = $input['microchip_id'] ?? null;

    $stmt = $conn->prepare("INSERT INTO pets (owner_id, name, species, breed, sex, dob_or_age, photo_url, microchip_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssss", $owner_id, $name, $species, $breed, $sex, $dob_or_age, $photo_url, $microchip_id);
    if ($stmt->execute()) {
        echo json_encode(["status"=>"success","pet_id"=>$stmt->insert_id]);
    } else {
        echo json_encode(["status"=>"error","message"=>"DB insert failed"]);
    }
    exit;

} elseif ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $input);
    $id = intval($input['id'] ?? 0);
    if (!$id) { echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $name = $input['name'] ?? null;
    $stmt = $conn->prepare("UPDATE pets SET name = COALESCE(?, name), species = COALESCE(?, species), breed = COALESCE(?, breed), sex = COALESCE(?, sex), dob_or_age = COALESCE(?, dob_or_age), photo_url = COALESCE(?, photo_url), microchip_id = COALESCE(?, microchip_id) WHERE id = ?");
    $stmt->bind_param("sssssssi", $name, $input['species'] ?? null, $input['breed'] ?? null, $input['sex'] ?? null, $input['dob_or_age'] ?? null, $input['photo_url'] ?? null, $input['microchip_id'] ?? null, $id);
    if ($stmt->execute()) echo json_encode(["status"=>"success","affected"=>$stmt->affected_rows]); else echo json_encode(["status"=>"error"]);
    exit;

} elseif ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input);
    $id = intval($input['id'] ?? 0);
    if (!$id) { echo json_encode(["status"=>"error","message"=>"id required"]); exit; }
    $stmt = $conn->prepare("DELETE FROM pets WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) echo json_encode(["status"=>"success"]); else echo json_encode(["status"=>"error"]);
    exit;

} else {
    echo json_encode(["status"=>"error","message"=>"Unsupported method"]);
}

$conn->close();
?>
