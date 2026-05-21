<?php
session_start();
require_once 'db_connect.php';

// ป้องกันการเข้าถึงหากไม่ใช่ฝ่ายทะเบียน
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    exit(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
}

$action = $_GET['action'] ?? '';

// ดึงข้อมูลนักเรียนทั้งหมด
if ($action === 'fetch') {
    header('Content-Type: application/json');
    $stmt = $conn->query("SELECT * FROM students ORDER BY grade_level ASC, CAST(room AS UNSIGNED) ASC, class_number ASC");
    $students = $stmt->fetchAll();
    echo json_encode($students);
    exit;
}

// เพิ่ม/แก้ไข นักเรียนรายบุคคล
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $id = $_POST['id'] ?? '';
    $student_id = $_POST['student_id'];
    $prefix = $_POST['prefix'];
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $grade_level = $_POST['grade_level'];
    $room = $_POST['room'];
    $class_number = $_POST['class_number'];

    try {
        if ($id) {
            $stmt = $conn->prepare("UPDATE students SET student_id=?, prefix=?, firstname=?, lastname=?, grade_level=?, room=?, class_number=? WHERE id=?");
            $stmt->execute([$student_id, $prefix, $firstname, $lastname, $grade_level, $room, $class_number, $id]);
        } else {
            $stmt = $conn->prepare("INSERT INTO students (student_id, prefix, firstname, lastname, grade_level, room, class_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$student_id, $prefix, $firstname, $lastname, $grade_level, $room, $class_number]);
        }
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ลบนักเรียน
if ($action === 'delete') {
    header('Content-Type: application/json');
    $id = $_GET['id'];
    try {
        // คะแนนที่เชื่อมโยงจะถูกลบอัตโนมัติด้วย ON DELETE CASCADE ที่เราตั้งไว้ในฐานข้อมูล
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// นำเข้าข้อมูลด้วยการวางลิงก์ Google Sheets (CSV)
if ($action === 'import_link' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $url = $_POST['link'] ?? '';

    if (filter_var($url, FILTER_VALIDATE_URL) === FALSE) {
        echo json_encode(['status' => 'error', 'message' => 'รูปแบบลิงก์ไม่ถูกต้อง']);
        exit;
    }

    try {
        $csvData = file_get_contents($url);
        if ($csvData === FALSE) {
            throw new Exception("ไม่สามารถเข้าถึงข้อมูลจากลิงก์ได้ ตรวจสอบว่าตั้งค่าเป็น 'เผยแพร่สู่สาธารณะ' แล้วหรือยัง");
        }

        $lines = explode(PHP_EOL, $csvData);
        $importedCount = 0;
        
        $conn->beginTransaction();
        $stmt = $conn->prepare("INSERT INTO students (student_id, prefix, firstname, lastname, grade_level, room, class_number) 
                                VALUES (:id, :prefix, :fname, :lname, :grade, :room, :cnum)
                                ON DUPLICATE KEY UPDATE prefix=VALUES(prefix), firstname=VALUES(firstname), lastname=VALUES(lastname), grade_level=VALUES(grade_level), room=VALUES(room), class_number=VALUES(class_number)");
        
        foreach ($lines as $index => $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            $cols = str_getcsv($line);
            
            // ข้ามหัวตาราง (ถ้าบรรทัดแรกมีคำว่า รหัส หรือ ID)
            if ($index === 0 && (strpos($cols[0], 'รหัส') !== false || strpos(strtolower($cols[0]), 'id') !== false)) {
                continue;
            }

            if (count($cols) >= 7) {
                $stmt->execute([
                    ':id' => trim($cols[0]),
                    ':prefix' => trim($cols[1]),
                    ':fname' => trim($cols[2]),
                    ':lname' => trim($cols[3]),
                    ':grade' => trim($cols[4]),
                    ':room' => trim($cols[5]),
                    ':cnum' => trim($cols[6])
                ]);
                $importedCount++;
            }
        }
        
        $conn->commit();
        echo json_encode(['status' => 'success', 'imported' => $importedCount]);

    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
// --- โค้ดสำหรับระบบลบหลายคน และ ลบทั้งหมด ---
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'delete_multiple' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $ids = $_POST['ids'] ?? '';
        if (!empty($ids)) {
            // ป้องกัน SQL Injection โดยบังคับให้เป็นตัวเลขเท่านั้น
            $id_array = array_map('intval', explode(',', $ids));
            $id_list = implode(',', $id_array);
            $conn->query("DELETE FROM students WHERE id IN ($id_list)");
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีข้อมูลที่เลือก']);
        }
        exit;
    }

    if ($_GET['action'] == 'delete_all' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        // ลบนักเรียนทั้งหมด
        $conn->query("DELETE FROM students");
        echo json_encode(['status' => 'success']);
        exit;
    }
}
?>