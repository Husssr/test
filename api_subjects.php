<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    exit('Unauthorized');
}

$action = $_GET['action'] ?? '';

// 1. ดึงข้อมูลรายวิชา
if ($action === 'fetch_subjects') {
    $stmt = $conn->query("SELECT * FROM subjects ORDER BY subject_code ASC");
    $subjects = $stmt->fetchAll();
    foreach ($subjects as $row) {
        echo "<tr>
                <td>{$row['subject_code']}</td>
                <td>{$row['subject_name']}</td>
                <td>{$row['max_score']}</td>
                <td><button class='btn-sm btn-delete' onclick='deleteSubject({$row['id']})'><i class='fas fa-trash'></i></button></td>
              </tr>";
    }
}

// 2. บันทึกรายวิชา
if ($action === 'save_subject' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $stmt = $conn->prepare("INSERT INTO subjects (subject_code, subject_name, max_score) VALUES (:code, :name, :max)");
        $stmt->execute([
            ':code' => $_POST['code'],
            ':name' => $_POST['name'],
            ':max' => $_POST['max_score']
        ]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// 3. ลบรายวิชา
if ($action === 'delete_subject') {
    header('Content-Type: application/json');
    $stmt = $conn->prepare("DELETE FROM subjects WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    echo json_encode(['status' => 'success']);
}

// 4. ดึงข้อมูลสำหรับ Dropdown ในหน้ามอบหมายการสอน (ครู, วิชา, ระดับชั้นจากตารางนักเรียน)
if ($action === 'fetch_form_data') {
    header('Content-Type: application/json');
    
    $teachers = $conn->query("SELECT id, name FROM users WHERE role = 'teacher' ORDER BY name ASC")->fetchAll();
    $subjects = $conn->query("SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC")->fetchAll();
    $grades = $conn->query("SELECT DISTINCT grade_level FROM students ORDER BY grade_level ASC")->fetchAll();
    
    echo json_encode(['teachers' => $teachers, 'subjects' => $subjects, 'grades' => $grades]);
}

// 5. ดึงข้อมูลห้องเรียนตามระดับชั้น (จากตารางนักเรียน)
if (isset($_GET['action']) && $_GET['action'] == 'fetch_rooms') {
    $grade = $_GET['grade'] ?? '';
    
    $stmt = $conn->prepare("SELECT DISTINCT room FROM students WHERE grade_level = :grade AND room != '' AND room IS NOT NULL ORDER BY LENGTH(room) ASC, room ASC");
    $stmt->execute([':grade' => $grade]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['rooms' => $rooms]);
    exit;
}

// 6. ดึงข้อมูลการมอบหมาย
if ($action === 'fetch_assignments') {
    $sql = "SELECT ta.id, u.name as teacher_name, s.subject_name, s.subject_code, ta.grade_level, ta.room 
            FROM teacher_assignments ta 
            JOIN users u ON ta.teacher_id = u.id 
            JOIN subjects s ON ta.subject_id = s.id 
            ORDER BY ta.grade_level ASC, CAST(ta.room AS UNSIGNED) ASC";
    $stmt = $conn->query($sql);
    $assignments = $stmt->fetchAll();
    
    foreach ($assignments as $row) {
        echo "<tr>
                <td>{$row['teacher_name']}</td>
                <td>{$row['subject_code']} {$row['subject_name']}</td>
                <td>{$row['grade_level']}</td>
                <td>{$row['room']}</td>
                <td><button class='btn-sm btn-delete' onclick='deleteAssignment({$row['id']})'><i class='fas fa-trash'></i></button></td>
              </tr>";
    }
}

// 7. บันทึกการมอบหมาย
if ($action === 'save_assignment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $check = $conn->prepare("SELECT id FROM teacher_assignments WHERE subject_id = :subj AND grade_level = :grade AND room = :room");
        $check->execute([':subj' => $_POST['subject_id'], ':grade' => $_POST['grade_level'], ':room' => $_POST['room']]);
        
        if($check->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'วิชานี้ในห้องนี้ มีการมอบหมายครูผู้สอนแล้ว']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO teacher_assignments (teacher_id, subject_id, grade_level, room) VALUES (:teacher, :subj, :grade, :room)");
        $stmt->execute([
            ':teacher' => $_POST['teacher_id'],
            ':subj' => $_POST['subject_id'],
            ':grade' => $_POST['grade_level'],
            ':room' => $_POST['room']
        ]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// 8. ลบการมอบหมาย
if ($action === 'delete_assignment') {
    header('Content-Type: application/json');
    $stmt = $conn->prepare("DELETE FROM teacher_assignments WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    echo json_encode(['status' => 'success']);
}

// ==========================================
// ส่วนที่ 3: จัดการครูประจำชั้น
// ==========================================

// ดึงรายชื่อครูประจำชั้นมาแสดงในตาราง
if ($action === 'fetch_homeroom') {
    try {
        // แก้ไขตรงนี้: เปลี่ยน LEFT JOIN teachers เป็น LEFT JOIN users
        $stmt = $conn->query("
            SELECT h.id, h.grade_level, h.room, h.teacher_id, t.name 
            FROM homeroom_teachers h
            LEFT JOIN users t ON h.teacher_id = t.id
            ORDER BY h.grade_level ASC, LENGTH(h.room) ASC, h.room ASC
        ");
        $homerooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($homerooms) == 0) {
            echo "<tr><td colspan='4' style='padding: 20px; color: #666; text-align: center;'>ยังไม่มีการกำหนดครูประจำชั้น</td></tr>";
        } else {
            foreach ($homerooms as $row) {
                // เช็คจากคอลัมน์ name 
                if (!empty($row['name'])) {
                    $fullname = $row['name'];
                } else {
                    $fullname = "<span style='color:red;'>ครูถูกลบ (ID: {$row['teacher_id']})</span>";
                }
                echo "<tr>
                        <td style='text-align: center;'>{$row['grade_level']}</td>
                        <td style='text-align: center;'>{$row['room']}</td>
                        <td style='text-align: left; font-weight: bold;'>{$fullname}</td>
                        <td style='text-align: center;'><button class='btn-sm btn-delete' onclick='deleteHomeroom({$row['id']})'><i class='fas fa-trash'></i> ลบ</button></td>
                      </tr>";
            }
        }
    } catch (Exception $e) {
        echo "<tr><td colspan='4' style='color: red;'>Error: " . $e->getMessage() . "</td></tr>";
    }
    exit;
}

// บันทึก/แก้ไข ครูประจำชั้น
if ($action === 'save_homeroom' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        // เช็คก่อนว่าห้องนี้มีครูประจำชั้นหรือยัง
        $check = $conn->prepare("SELECT id FROM homeroom_teachers WHERE grade_level = :grade AND room = :room");
        $check->execute([':grade' => $_POST['grade_level'], ':room' => $_POST['room']]);
        
        if($check->rowCount() > 0) {
            $stmt = $conn->prepare("UPDATE homeroom_teachers SET teacher_id = :teacher WHERE grade_level = :grade AND room = :room");
        } else {
            $stmt = $conn->prepare("INSERT INTO homeroom_teachers (grade_level, room, teacher_id) VALUES (:grade, :room, :teacher)");
        }

        $stmt->execute([
            ':grade' => $_POST['grade_level'],
            ':room' => $_POST['room'],
            ':teacher' => $_POST['teacher_id']
        ]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ยกเลิกครูประจำชั้น
if ($action === 'delete_homeroom') {
    header('Content-Type: application/json');
    try {
        $stmt = $conn->prepare("DELETE FROM homeroom_teachers WHERE id = :id");
        $stmt->execute([':id' => $_GET['id']]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>