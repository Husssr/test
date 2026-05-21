<?php
session_start();
require_once 'db_connect.php';

// ตรวจสอบว่าล็อกอินในฐานะนักเรียนจริงหรือไม่
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit();
}

$student_id_code = $_SESSION['user_id']; 
// ดึงข้อมูลนักเรียน
$stmt = $conn->prepare("SELECT * FROM students WHERE student_id = :std_id");
$stmt->execute([':std_id' => $student_id_code]);
$student = $stmt->fetch();

// ดึงการตั้งค่าระบบ (เพื่อดูว่าใช้แบบ 3 หรือ 5 วิชา)
$settings = [];
$setStmt = $conn->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $setStmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$required_subjects = ($settings['report_format'] === '3_subjects') ? 3 : 5;

// ดึงข้อมูลคะแนนที่ครูส่งแล้ว (status = 'submitted')
$sql = "SELECT s.subject_code, s.subject_name, s.max_score, g.score 
        FROM grades g 
        JOIN subjects s ON g.subject_id = s.id 
        WHERE g.student_id = :id AND g.status = 'submitted' 
        ORDER BY s.subject_code ASC";
$gradeStmt = $conn->prepare($sql);
$gradeStmt->execute([':id' => $student['id']]);
$grades = $gradeStmt->fetchAll();

$total_max = 0;
$total_score = 0;
$subject_count = count($grades);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผลการเรียนของฉัน</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { flex-direction: column; align-items: center; background-color: var(--color-background); padding: 20px; }
        .student-container { width: 100%; max-width: 800px; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .header-section { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--color-primary); padding-bottom: 15px; margin-bottom: 20px; }
        .student-info { font-size: 16px; line-height: 1.6; margin-bottom: 20px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: center; border: 1px solid #ddd; }
        th { background-color: var(--color-primary); color: white; }
        .text-left { text-align: left; }
        
        .alert-box { background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 6px; border: 1px solid #ffeeba; margin-bottom: 20px; }
        .btn-print { background-color: #27ae60; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block; }
        .btn-print:hover { background-color: #219653; }
        .btn-print.disabled { background-color: #aaa; cursor: not-allowed; pointer-events: none; }
    </style>
</head>
<body>

<div class="student-container">
    <div class="header-section">
        <h2 style="color: var(--color-primary); margin: 0;">ผลการเรียนของฉัน</h2>
        <a href="logout.php" class="btn-primary" style="background-color: #e74c3c; text-decoration: none; padding: 8px 15px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
    </div>

    <div class="student-info">
        <strong>รหัสประจำตัว:</strong> <?php echo $student['student_id']; ?> <br>
        <strong>ชื่อ-สกุล:</strong> <?php echo $student['prefix'] . ' ' . $student['firstname'] . ' ' . $student['lastname']; ?> <br>
        <strong>ระดับชั้น:</strong> <?php echo $student['grade_level']; ?> 
        <strong>ห้อง:</strong> <?php echo $student['room']; ?> 
        <strong>เลขที่:</strong> <?php echo $student['class_number']; ?>
    </div>

    <?php if ($subject_count < $required_subjects): ?>
        <div class="alert-box">
            <i class="fas fa-exclamation-triangle"></i> ข้อมูลผลการเรียนยังไม่สมบูรณ์ (ครูส่งคะแนนแล้ว <?php echo $subject_count; ?>/<?php echo $required_subjects; ?> วิชา) <br>
            <small>คุณจะสามารถพิมพ์ใบรายงานผลการเรียนได้เมื่อครูส่งคะแนนครบทุกวิชาตามรูปแบบที่กำหนด</small>
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th width="10%">ที่</th>
                <th class="text-left">รายวิชา</th>
                <th width="20%">คะแนนเต็ม</th>
                <th width="20%">คะแนนที่ได้</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if ($subject_count > 0) {
                $i = 1;
                foreach ($grades as $row) {
                    echo "<tr>";
                    echo "<td>{$i}</td>";
                    echo "<td class='text-left'>{$row['subject_code']} {$row['subject_name']}</td>";
                    echo "<td>{$row['max_score']}</td>";
                    echo "<td>{$row['score']}</td>";
                    echo "</tr>";
                    
                    $total_max += $row['max_score'];
                    $total_score += $row['score'];
                    $i++;
                }
            } else {
                echo "<tr><td colspan='4'>ยังไม่มีข้อมูลผลการเรียน</td></tr>";
            }
            ?>
        </tbody>
        <?php if ($subject_count > 0): ?>
        <tfoot>
            <tr style="font-weight: bold; background-color: #f9f9f9;">
                <td colspan="2" style="text-align: right; padding-right: 15px;">รวม</td>
                <td><?php echo $total_max; ?></td>
                <td><?php echo $total_score; ?></td>
            </tr>
            <tr style="font-weight: bold; background-color: #f9f9f9;">
                <td colspan="2" style="text-align: right; padding-right: 15px;">คิดเป็นร้อยละ</td>
                <td colspan="2">
                    <?php 
                        $percent = ($total_score / $total_max) * 100;
                        echo number_format($percent, 2); 
                    ?>
                </td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>

    <div style="text-align: center; margin-top: 30px;">
        <?php if ($subject_count >= $required_subjects): ?>
            <a href="print_report.php" target="_blank" class="btn-print"><i class="fas fa-print"></i> พิมพ์ใบรายงานผลการเรียน (PDF)</a>
        <?php else: ?>
            <a href="#" class="btn-print disabled"><i class="fas fa-print"></i> พิมพ์ใบรายงานผลการเรียน (PDF)</a>
        <?php endif; ?>
    </div>
</div>

</body>
</html>