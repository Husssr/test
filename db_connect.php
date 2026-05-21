<?php
$host = "localhost";
$dbname = "summer_registration";
$username = "root"; // เปลี่ยนตามการตั้งค่าเซิร์ฟเวอร์
$password = "";     // เปลี่ยนตามการตั้งค่าเซิร์ฟเวอร์

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
