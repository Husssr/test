<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $new_pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $user_id = $_SESSION['user_id'];

    // อัปเดตรหัสผ่านและตั้ง first_login เป็น 0 (เพื่อให้ไม่ต้องเปลี่ยนอีก)
    $stmt = $conn->prepare("UPDATE users SET password = :pass, first_login = 0 WHERE id = :id");
    if ($stmt->execute([':pass' => $new_pass, ':id' => $user_id])) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
}
?>