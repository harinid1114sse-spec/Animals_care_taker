<?php
header("Content-Type: application/json");
require_once "config.php";
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    if (isset($_GET['id'])) { $id=intval($_GET['id']); $stmt=$conn->prepare("SELECT * FROM vets WHERE id=?"); $stmt->bind_param("i",$id); $stmt->execute(); echo json_encode($stmt->get_result()->fetch_assoc()); exit; }
    // optional search by specialty or nearby not implemented; return all
    $res = $conn->query("SELECT * FROM vets ORDER BY id DESC"); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; echo json_encode(["status"=>"success","vets"=>$rows]); exit;
} else { echo json_encode(["status"=>"error","message"=>"Unsupported method"]); }
$conn->close();
?>
