<?php
header("Content-Type: application/json");
require_once "config.php";

$input = json_decode(file_get_contents("php://input"), true);

$email           = trim($input['email'] ?? '');
$new_password    = $input['new_password'] ?? '';
$confirm_password = $input['confirm_password'] ?? '';

if ($email === '' || $new_password === '' || $confirm_password === '') {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit;
}

if ($new_password !== $confirm_password) {
    echo json_encode(["status" => "error", "message" => "Passwords do not match"]);
    exit;
}

// Check if user exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "No user found with this email"]);
    exit;
}

$user = $result->fetch_assoc();

// Hash new password
$new_hash = password_hash($new_password, PASSWORD_BCRYPT);

// Update password
$update = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
$update->bind_param("si", $new_hash, $user['id']);

if ($update->execute()) {
    echo json_encode(["status" => "success", "message" => "Password reset successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Could not update password"]);
}

$conn->close();
?>
