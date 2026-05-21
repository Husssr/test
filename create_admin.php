<?php
// ไฟล์นี้ใช้สำหรับสร้างหรือรีเซ็ตรหัสผ่านฝ่ายงานทะเบียน
require_once 'db_connect.php';

$username = 'Watyai';
$password = '075313460';
$role = 'registrar';
$name = 'งานทะเบียน วัดใหญ่';

// เข้ารหัสผ่านเพื่อความปลอดภัย
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // ตรวจสอบว่ามี Username นี้ในระบบหรือยัง
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
    $stmt->execute([':username' => $username]);

    if ($stmt->rowCount() > 0) {
        // ถ้ามีแล้ว ให้อัปเดตรหัสผ่านใหม่
        $update = $conn->prepare("UPDATE users SET password = :password, role = :role, name = :name WHERE username = :username");
        $update->execute([
            ':password' => $hashed_password, 
            ':role' => $role, 
            ':name' => $name, 
            ':username' => $username
        ]);
        echo "<h3 style='color: green;'>อัปเดตบัญชีสำเร็จ!</h3>";
    } else {
        // ถ้ายังไม่มี ให้เพิ่มบัญชีใหม่เข้าไป
        $insert = $conn->prepare("INSERT INTO users (username, password, role, name) VALUES (:username, :password, :role, :name)");
        $insert->execute([
            ':username' => $username, 
            ':password' => $hashed_password, 
            ':role' => $role, 
            ':name' => $name
        ]);
        echo "<h3 style='color: green;'>สร้างบัญชีสำเร็จ!</h3>";
    }
    
    echo "<p><strong>Username:</strong> {$username}</p>";
    echo "<p><strong>Password:</strong> {$password}</p>";
    echo "<br><a href='index.php' style='padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px;'>ไปที่หน้าเข้าสู่ระบบ</a>";

} catch (Exception $e) {
    echo "เกิดข้อผิดพลาด: " . $e->getMessage();
}
?>