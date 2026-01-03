<?php
header("Content-Type: application/json");
require_once "config.php";

$input = json_decode(file_get_contents('php://input'), true);

$email    = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(["status" => "error", "message" => "Email and password required"]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, full_name, email, phone, password_hash, role
     FROM users WHERE email = ? LIMIT 1"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$user = $res->fetch_assoc();

if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(["status" => "error", "message" => "Invalid password"]);
    exit;
}

unset($user['password_hash']);

echo json_encode([
    "status" => "success",
    "message" => "Login successful",
    "user"   => $user      // includes role = owner / vet
]);

$conn->close();
?>
