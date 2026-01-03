<?php
header("Content-Type: application/json");
require_once "config.php";

$input = json_decode(file_get_contents("php://input"), true);

$full_name = trim($input['full_name'] ?? '');
$email     = trim($input['email'] ?? '');
$phone     = trim($input['phone'] ?? '');
$password  = $input['password'] ?? '';
$role_ui   = strtolower(trim($input['role'] ?? ''));

// 🔒 validate
if ($full_name === '' || $email === '' || $phone === '' || $password === '') {
    echo json_encode(["status" => "error", "message" => "All fields required"]);
    exit;
}

// map UI role to DB value
$role = ($role_ui === "veterinary doctor" || $role_ui === "vet") ? "vet" : "owner";

// check existing (by email)
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "User already exists"]);
    exit;
}

$password_hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare(
    "INSERT INTO users (full_name, email, phone, password_hash, role)
     VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param("sssss", $full_name, $email, $phone, $password_hash, $role);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Signup successful"]);
} else {
    echo json_encode(["status" => "error", "message" => "DB insert failed"]);
}

$conn->close();
?>
