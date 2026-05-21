<?php
session_start();
require_once 'db_connect.php';
header('Content-Type: application/json');

$teacher_id = $_SESSION['user_id'] ?? null;
$action = $_GET['action'] ?? '';

if (!$teacher_id) { echo json_encode(['status'=>'error','message'=>'Unauthorized']); exit; }

// --- 1. ดึงรายการวิชาที่ได้รับมอบหมาย ---
if ($action === 'get_assignments') {
    try {
        $stmt = $conn->prepare("
            SELECT a.subject_id, s.subject_code, s.subject_name, a.grade_level, a.room,
            (SELECT g.status 
             FROM grades g 
             JOIN students st ON g.student_id = st.id 
             WHERE g.subject_id = a.subject_id AND st.room = a.room 
             LIMIT 1) as status
            FROM teacher_assignments a
            JOIN subjects s ON a.subject_id = s.id
            WHERE a.teacher_id = :tid
        ");
        $stmt->execute([':tid' => $teacher_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// --- 2. ดึงรายชื่อนักเรียนและคะแนนปัจจุบัน ---
if ($action === 'get_students') {
    try {
        $sid = $_GET['subject_id'];
        $room = $_GET['room'];
        $grade_level = $_GET['grade_level'];
        
        // ลบคำว่า ม. ออก เพื่อให้เทียบข้อมูลได้ตรงกัน
        $clean_grade = trim(str_replace(['ม.', 'ม'], '', $grade_level));

        $stmtS = $conn->prepare("SELECT * FROM subjects WHERE id = :id");
        $stmtS->execute([':id' => $sid]);
        $subject = $stmtS->fetch(PDO::FETCH_ASSOC);

        $stmt = $conn->prepare("
            SELECT st.id, st.student_id, st.firstname, st.lastname, st.prefix, st.class_number, g.score, g.status
            FROM students st
            LEFT JOIN grades g ON st.id = g.student_id AND g.subject_id = :sid
            WHERE st.room = :room AND REPLACE(REPLACE(st.grade_level, 'ม.', ''), 'ม', '') = :clean_grade
            ORDER BY CAST(st.class_number AS UNSIGNED) ASC
        ");
        $stmt->execute([':sid' => $sid, ':room' => $room, ':clean_grade' => $clean_grade]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'subject' => $subject,
            'students' => $students,
            'status' => $students[0]['status'] ?? 'draft'
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// --- 3. บันทึกคะแนน (เฉพาะ รหัสนักเรียน รหัสวิชา คะแนน สถานะ) ---
if ($action === 'save_grades') {
    $data = json_decode(file_get_contents('php://input'), true);
    $sid = $data['subject_id'];
    $room = $data['room'];
    $grade_level = $data['grade_level'];
    $status_to_save = $data['status'];

    try {
        $clean_grade = trim(str_replace(['ม.', 'ม'], '', $grade_level));

        // เช็คสถานะก่อนว่าโดนล็อคไปแล้วหรือยัง (เชื่อมไปตารางนักเรียนเพื่อหาห้อง)
        $check = $conn->prepare("
            SELECT g.status 
            FROM grades g 
            JOIN students st ON g.student_id = st.id 
            WHERE g.subject_id = :sid AND st.room = :room AND REPLACE(REPLACE(st.grade_level, 'ม.', ''), 'ม', '') = :clean_grade
            LIMIT 1
        ");
        $check->execute([':sid' => $sid, ':room' => $room, ':clean_grade' => $clean_grade]);
        $current_status = $check->fetchColumn();

        if ($current_status === 'submitted' && $status_to_save !== 'submitted') {
            echo json_encode(['status'=>'error', 'message'=>'ข้อมูลนี้ถูกล็อคแล้ว ไม่สามารถแก้ไขได้']);
            exit;
        }

        // คำสั่งบันทึกข้อมูล (ไม่ยุ่งกับคอลัมน์ room อีกต่อไป)
        $stmt_check = $conn->prepare("SELECT id FROM grades WHERE student_id = :std AND subject_id = :sid");
        $stmt_update = $conn->prepare("UPDATE grades SET score = :score, status = :status, updated_at = NOW() WHERE student_id = :std AND subject_id = :sid");
        $stmt_insert = $conn->prepare("INSERT INTO grades (student_id, subject_id, score, status, updated_at) VALUES (:std, :sid, :score, :status, NOW())");

        $conn->beginTransaction();

        foreach ($data['grades'] as $row) {
            $score_val = ($row['score'] !== '') ? $row['score'] : null;

            $stmt_check->execute([':std' => $row['student_id'], ':sid' => $sid]);

            if ($stmt_check->rowCount() > 0) {
                // อัปเดตคะแนน
                $stmt_update->execute([':score' => $score_val, ':status' => $status_to_save, ':std' => $row['student_id'], ':sid' => $sid]);
            } else {
                // เพิ่มคะแนนใหม่
                $stmt_insert->execute([':std' => $row['student_id'], ':sid' => $sid, ':score' => $score_val, ':status' => $status_to_save]);
            }
        }
        
        $conn->commit();
        echo json_encode(['status' => 'success']);

    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
    }
}