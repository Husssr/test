<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_type = $_POST['login_type'] ?? '';

    if ($login_type === 'student') {
        $student_code = trim($_POST['student_code']);
        
        $stmt = $conn->prepare("SELECT id, student_id, firstname, lastname FROM students WHERE student_id = :student_code");
        $stmt->bindParam(':student_code', $student_code);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $student = $stmt->fetch();
            // แก้ไขตรงนี้: เพิ่ม user_id และ role เพื่อให้ dashboard ตรวจสอบได้
            $_SESSION['user_id'] = $student['student_id']; 
            $_SESSION['role'] = 'student';
            $_SESSION['student_db_id'] = $student['id'];
            $_SESSION['student_name'] = $student['firstname'] . ' ' . $student['lastname'];
            
            echo json_encode(['status' => 'success', 'redirect' => 'student_dashboard.php']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ไม่พบรหัสประจำตัวนักเรียนนี้ในระบบ']);
        }
        
    } else if ($login_type === 'staff') {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $remember = $_POST['remember'] ?? '0';

        $stmt = $conn->prepare("SELECT id, password, role, name FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];

                $redirect = ($user['role'] === 'registrar') ? 'registrar_dashboard.php' : 'teacher_dashboard.php';
                echo json_encode(['status' => 'success', 'redirect' => $redirect]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'รหัสผ่านไม่ถูกต้อง']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ไม่พบชื่อผู้ใช้งานนี้']);
        }
    }
}