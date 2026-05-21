<?php
session_start();
require_once 'db_connect.php';

// ปิดการแสดง Error ของ PHP ป้องกันไม่ให้ไปแทรกในผลลัพธ์ JSON
ini_set('display_errors', 0);
error_reporting(0);

// ตรวจสอบสิทธิ์ ฝ่ายทะเบียนเท่านั้น
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); 
    exit();
}

$action = $_GET['action'] ?? '';

// ==========================================
// 1. ดึงรายชื่อ
// ==========================================
if ($action === 'list') {
    header('Content-Type: application/json; charset=utf-8');
    $stmt = $conn->query("SELECT id, name, username, role FROM users WHERE role IN ('teacher', 'registrar') ORDER BY role ASC, name ASC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($users);
    exit();
}

// ==========================================
// 2. เพิ่มแบบ Bulk จาก Sheet (คัดลอกวางหลายคน)
// ==========================================
if ($action === 'bulk_add') {
    header('Content-Type: application/json; charset=utf-8');
    $data = json_decode(file_get_contents('php://input'), true);
    $teachers = $data['teachers'] ?? [];
    $count = 0;

    if (empty($teachers)) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่มีข้อมูลที่ถูกต้อง']); 
        exit();
    }

    try {
        $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, first_login) VALUES (:name, :user, :pass, 'teacher', 1)");
        foreach ($teachers as $t) {
            $hashed = password_hash($t['password'], PASSWORD_DEFAULT);
            $stmt->execute([
                ':name' => $t['name'],
                ':user' => $t['username'],
                ':pass' => $hashed
            ]);
            $count++;
        }
        echo json_encode(['status' => 'success', 'count' => $count]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Username อาจจะซ้ำกับในระบบ กรุณาตรวจสอบข้อมูลอีกครั้ง']);
    }
    exit();
}

// ==========================================
// 3. เพิ่มแถวว่าง (กดเพิ่มทีละคน) - แก้ไขปัญหา JSON Error แล้ว
// ==========================================
if ($action === 'add_empty') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        // สร้างข้อมูลชั่วคราวเพื่อไม่ให้ Database ฟ้องว่าข้อมูลซ้ำ
        $default_pass = password_hash('1234', PASSWORD_DEFAULT);
        $temp_username = 'new_user_' . time() . rand(10, 99);
        $temp_name = 'ครูใหม่ (ยังไม่ได้แก้ชื่อ)';

        $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, first_login) VALUES (:name, :user, :pass, 'teacher', 1)");
        $stmt->execute([
            ':name' => $temp_name,
            ':user' => $temp_username,
            ':pass' => $default_pass
        ]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถเพิ่มข้อมูลได้: ' . $e->getMessage()]);
    }
    exit();
}

// ==========================================
// 4. อัปเดตข้อมูลทั่วไป
// ==========================================
if ($action === 'update_field') {
    header('Content-Type: application/json; charset=utf-8');
    $id = $_POST['id'] ?? 0;
    $field = $_POST['field'] ?? '';
    $value = $_POST['value'] ?? '';

    // ป้องกันฝ่ายทะเบียนแก้ไขรหัสผ่าน
    if ($field === 'password') {
        echo json_encode(['status' => 'error', 'message' => 'ไม่อนุญาตให้แก้ไขรหัสผ่าน']); 
        exit();
    }

    $allowed_fields = ['name', 'username', 'role'];
    if (in_array($field, $allowed_fields) && $id > 0) {
        try {
            // เช็ค Username ซ้ำก่อนบันทึก
            if ($field === 'username') {
                $check = $conn->prepare("SELECT id FROM users WHERE username = :val AND id != :id");
                $check->execute([':val' => $value, ':id' => $id]);
                if ($check->rowCount() > 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Username นี้มีคนใช้แล้วครับ']);
                    exit();
                }
            }
            $stmt = $conn->prepare("UPDATE users SET $field = :val WHERE id = :id");
            if ($stmt->execute([':val' => $value, ':id' => $id])) {
                echo json_encode(['status' => 'success']);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'การบันทึกล้มเหลว อาจเกิดจากข้อมูลซ้ำ']);
        }
    }
    exit();
}

// ==========================================
// 5. ลบครู/บุคลากร
// ==========================================
if ($action === 'delete') {
    header('Content-Type: application/json; charset=utf-8');
    $id_to_delete = $_GET['id'] ?? 0;
    
    if ($id_to_delete == $_SESSION['user_id']) {
        echo json_encode(['status' => 'error', 'message' => 'คุณไม่สามารถลบบัญชีของตัวเองได้']);
        exit();
    }

    try {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id_to_delete]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบได้']);
    }
    exit();
}

// ==========================================
// 6. ดึงรายการวิชาที่ส่งคะแนนแล้ว
// ==========================================
if ($action === 'fetch_locked') {
    header('Content-Type: text/html; charset=utf-8');
    try {
        $sql = "SELECT DISTINCT ta.subject_id, ta.grade_level, ta.room, s.subject_code, s.subject_name, u.name as teacher_name
                FROM grades g
                JOIN students st ON g.student_id = st.id
                JOIN teacher_assignments ta ON g.subject_id = ta.subject_id AND st.grade_level = ta.grade_level AND st.room = ta.room
                JOIN subjects s ON ta.subject_id = s.id
                JOIN users u ON ta.teacher_id = u.id
                WHERE g.status = 'submitted'";
        
        $stmt = $conn->query($sql);
        $locked_rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($locked_rooms) > 0) {
            foreach ($locked_rooms as $row) {
                echo "<tr>
                        <td style='padding:10px; border-bottom:1px solid #ddd;'>{$row['teacher_name']}</td>
                        <td style='padding:10px; border-bottom:1px solid #ddd;'>{$row['subject_code']} {$row['subject_name']}</td>
                        <td style='padding:10px; border-bottom:1px solid #ddd; text-align:center;'>{$row['grade_level']}/{$row['room']}</td>
                        <td style='padding:10px; border-bottom:1px solid #ddd; text-align:center;'>
                            <button class='btn-danger' style='padding:5px 10px;' onclick='unlockGrade({$row['subject_id']}, \"{$row['grade_level']}\", \"{$row['room']}\")'>
                                <i class='fas fa-unlock'></i> ปลดล็อก
                            </button>
                        </td>
                      </tr>";
            }
        } else {
             echo "<tr><td colspan='4' style='padding:10px; text-align:center; border-bottom:1px solid #ddd;'>ไม่มีรายการที่ถูกล็อก</td></tr>";
        }
    } catch (Exception $e) {
        echo "<tr><td colspan='4'>เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>";
    }
    exit();
}   

// ==========================================
// 7. ปลดล็อกคะแนน
// ==========================================
if ($action === 'unlock_grade' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $stmt = $conn->prepare("UPDATE grades g 
                                JOIN students st ON g.student_id = st.id 
                                SET g.status = 'draft' 
                                WHERE g.subject_id = :subject_id 
                                AND st.grade_level = :grade_level 
                                AND st.room = :room");
        $stmt->execute([
            ':subject_id' => $_POST['subject_id'],
            ':grade_level' => $_POST['grade_level'],
            ':room' => $_POST['room']
        ]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการปลดล็อก']);
    }
    exit();
}
?>