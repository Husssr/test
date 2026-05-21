<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) { exit('Unauthorized'); }

$student_ids = [];

// ==========================================
// 1. ตรวจสอบว่าสั่งพิมพ์แบบไหน (ทั้งห้อง หรือ บุคคล)
// ==========================================
if (isset($_GET['room']) && in_array($_SESSION['role'], ['teacher', 'registrar'])) {
    // พิมพ์ทั้งห้อง: ดึง ID ของนักเรียนทุกคนในห้องนั้น เรียงตามเลขที่
    $stmt = $conn->prepare("SELECT id FROM students WHERE room = :room ORDER BY CAST(class_number AS UNSIGNED) ASC, id ASC");
    $stmt->execute([':room' => $_GET['room']]);
    $student_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
} else if (isset($_GET['id'])) {
    // พิมพ์รายบุคคล (รับจาก ID ฐานข้อมูล)
    $student_ids[] = $_GET['id'];
} else if (isset($_GET['student_code'])) {
    // พิมพ์รายบุคคล (รับจากรหัสนักเรียน ที่ส่งมาจากหน้า Dashboard ครู)
    $stmt = $conn->prepare("SELECT id FROM students WHERE student_id = :code");
    $stmt->execute([':code' => $_GET['student_code']]);
    $fetched_id = $stmt->fetchColumn();
    if ($fetched_id) $student_ids[] = $fetched_id;
} else if ($_SESSION['role'] === 'student') {
    // นักเรียนล็อกอินเข้ามาพิมพ์เอง
    $student_ids[] = $_SESSION['student_db_id'];
}

if (empty($student_ids)) {
    exit('ไม่พบข้อมูลนักเรียน หรือไม่มีนักเรียนในห้องที่เลือก');
}

// ดึงปีการศึกษา (โหลดครั้งเดียวเพื่อความรวดเร็ว)
$settings = [];
$setStmt = $conn->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $setStmt->fetch()) { $settings[$row['setting_key']] = $row['setting_value']; }
$academic_year = $settings['academic_year'] ?? '2569';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบรายงานผลการเรียน</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { 
            font-family: 'Sarabun', sans-serif; 
            background: #525659; 
            margin: 0; 
            padding: 20px 0; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
        }
        
        .action-bar { text-align: center; margin-bottom: 20px; }
        .print-btn { 
            padding: 12px 25px; background: #27ae60; color: white; border: none; 
            font-size: 16px; font-family: 'Sarabun', sans-serif; font-weight: bold;
            border-radius: 5px; cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
        }
        .print-btn:hover { background: #219653; }
        
        /* ห่อหุ้มกระดาษทั้งหมด */
        .a4-wrapper { 
            width: 100%; 
            display: flex; 
            flex-direction: column; /* ให้กระดาษเรียงต่อกันเป็นแนวตั้งเวลาดูบนจอ */
            align-items: center; 
            gap: 20px; /* ระยะห่างระหว่างแผ่น */
        }

        .a4-paper { 
            width: 210mm; 
            min-height: 297mm; 
            background: white; 
            padding: 25mm 20mm; 
            box-sizing: border-box; 
            box-shadow: 0 0 10px rgba(0,0,0,0.5); 
            color: #000;
            flex-shrink: 0;
            position: relative;
            overflow: hidden; 
            page-break-after: always; /* คำสั่งสำคัญ: ให้ขึ้นหน้าใหม่เวลาปริ้น */
        }

        /* ลายน้ำ (Watermark) */
        .a4-paper::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 60%;
            height: 60%;
            background-image: url('https://img1.pic.in.th/images/.0617b50735bc8180af.png');
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            opacity: 0.08; 
            filter: grayscale(100%); 
            z-index: 0;
            pointer-events: none;
        }

        .content-layer {
            position: relative;
            z-index: 1;
        }

        .header { text-align: center; margin-bottom: 30px; line-height: 1.4; }
        .header img { width: 110px; height: auto; margin-bottom: 10px; }
        .header h2 { margin: 0; font-size: 24px; font-weight: bold; }
        .header h3 { margin: 2px 0; font-size: 20px; font-weight: normal; }
        
        .student-info-container {
            margin-bottom: 25px;
            font-size: 19px;
            line-height: 2.2;
            padding: 0 5mm; 
        }
        .info-row { display: flex; align-items: flex-end; margin-bottom: 10px; }
        .info-label { white-space: nowrap; font-weight: normal; margin-right: 10px; }
        .dotted-line { 
            border-bottom: 1px solid #000; 
            display: inline-block; 
            text-align: center; 
            color: #000;
            line-height: 1.2;
        }

        table.report-table { 
            width: 100%; border-collapse: collapse; margin-bottom: 40px; font-size: 18px; 
            background-color: transparent; 
        }
        table.report-table th, table.report-table td { 
            border: 1px solid #000; padding: 12px 8px; text-align: center; vertical-align: middle;
        }
        table.report-table th { font-weight: bold; }
        .table-header-grey { background-color: #e6e6e6 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .text-right { text-align: right !important; padding-right: 15px !important; }
        
        .signature-section { 
            display: flex; justify-content: space-between; margin-top: 60px; font-size: 18px;
            padding: 0 10mm;
        }
        .sig-box { 
            text-align: center; 
            line-height: 1.8; 
            width: 48%;
            position: relative;
        }
        .sig-image {
            height: 60px; 
            width: auto;
            position: absolute;
            top: -50px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10;
        }
        .sig-line {
            border-bottom: 1px dotted #000;
            width: 80%;
            margin: 0 auto 10px auto;
            display: block;
        }
        
        @media print {
            body { background: white; padding: 0; margin: 0; }
            .a4-wrapper { display: block; overflow: visible; padding: 0; gap: 0; }
            .a4-paper { width: 100%; min-height: auto; padding: 0; margin: 0; box-shadow: none; border: none; }
            .a4-paper:last-child { page-break-after: auto; } /* แผ่นสุดท้ายไม่ต้องเว้นหน้าเพิ่ม */
            .action-bar { display: none; }
            @page { size: A4; margin: 10mm; } 
        }
    </style>
</head>
<body>

<div class="action-bar">
    <button class="print-btn" onclick="window.print()"><i class="fas fa-print"></i> พิมพ์เอกสาร / บันทึกเป็น PDF</button>
</div>

<div class="a4-wrapper">
    <?php foreach ($student_ids as $current_student_id): ?>
        <?php
        // ดึงข้อมูลนักเรียนคนปัจจุบันในลูป
        $stmt = $conn->prepare("SELECT * FROM students WHERE id = :id");
        $stmt->execute([':id' => $current_student_id]);
        $student = $stmt->fetch();
        if (!$student) continue;

        // ดึงข้อมูลคะแนน
        $sql = "SELECT s.subject_code, s.subject_name, s.max_score, g.score 
                FROM grades g JOIN subjects s ON g.subject_id = s.id 
                WHERE g.student_id = :id AND g.status = 'submitted' 
                ORDER BY s.subject_code ASC";
        $gradeStmt = $conn->prepare($sql);
        $gradeStmt->execute([':id' => $student['id']]);
        $grades = $gradeStmt->fetchAll();

        $total_max = 0;
        $total_score = 0;

        // คำนวณลำดับที่
        $sql_rank = "SELECT st.id, SUM(g.score) as total 
                     FROM students st 
                     LEFT JOIN grades g ON st.id = g.student_id AND g.status = 'submitted' 
                     WHERE st.grade_level = :grade AND st.room = :room 
                     GROUP BY st.id ORDER BY total DESC";
        $rankStmt = $conn->prepare($sql_rank);
        $rankStmt->execute([':grade' => $student['grade_level'], ':room' => $student['room']]);
        $all_students_in_room = $rankStmt->fetchAll();

        $total_students_count = count($all_students_in_room);
        $student_rank = "-";
        $current_rank = 1;
        foreach ($all_students_in_room as $stu) {
            if ($stu['id'] == $student['id']) {
                $student_rank = ($stu['total'] > 0) ? $current_rank : "-";
                break;
            }
            $current_rank++;
        }
        ?>

        <div class="a4-paper">
            <div class="content-layer">
                
                <div class="header">
                    <img src="https://img1.pic.in.th/images/.0617b50735bc8180af.png" alt="ตราสัญลักษณ์โรงเรียน">
                    <h2>แบบรายงานผลการพัฒนาผู้เรียนรายบุคคล</h2>
                    <h3>ภาคเรียนฤดูร้อน ปีพุทธศักราช <?php echo $academic_year; ?></h3>
                    <h3>โรงเรียนเทศบาลวัดใหญ่ เทศบาลนครนครศรีธรรมราช</h3>
                </div>

                <div class="student-info-container">
                    <div class="info-row">
                        <span class="info-label">เลขประจำตัวนักเรียน</span> 
                        <span class="dotted-line" style="flex: 0 0 150px;"><?php echo $student['student_id']; ?></span>
                        <span class="info-label" style="margin-left: 20px;">ชื่อ-สกุล</span> 
                        <span class="dotted-line" style="flex: 1;"><?php echo $student['prefix'] . $student['firstname'] . ' ' . $student['lastname']; ?></span>
                    </div>
                    <div class="info-row" style="justify-content: center;">
                        <span class="info-label">ชั้น</span> 
                        <span class="dotted-line" style="flex: 0 0 150px;"><?php echo $student['grade_level']; ?></span>
                        <span class="info-label" style="margin-left: 30px;">ห้อง</span> 
                        <span class="dotted-line" style="flex: 0 0 100px;"><?php echo $student['room']; ?></span>
                        <span class="info-label" style="margin-left: 30px;">เลขที่</span> 
                        <span class="dotted-line" style="flex: 0 0 100px;"><?php echo $student['class_number']; ?></span>
                    </div>
                </div>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th colspan="4" class="table-header-grey" style="padding: 15px;">ผลการสอบ</th>
                        </tr>
                        <tr>
                            <th width="35%">รายวิชา</th>
                            <th width="20%">คะแนนเต็ม</th>
                            <th width="20%">คะแนนที่ได้</th>
                            <th width="25%">คิดเป็นร้อยละ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($grades as $row) {
                            $percent = ($row['score'] / $row['max_score']) * 100;
                            echo "<tr>";
                            echo "<td>{$row['subject_name']}</td>";
                            echo "<td>{$row['max_score']}</td>";
                            echo "<td>{$row['score']}</td>";
                            echo "<td>" . number_format($percent, 2) . "</td>";
                            echo "</tr>";
                            
                            $total_max += $row['max_score'];
                            $total_score += $row['score'];
                        }

                        if (count($grades) == 0) {
                            echo "<tr><td colspan='4' style='padding: 30px;'>ยังไม่มีข้อมูลผลการเรียน</td></tr>";
                        }
                        ?>
                        <tr style="font-weight: bold;">
                            <td class="text-right">รวม</td>
                            <td><?php echo $total_max > 0 ? $total_max : ''; ?></td>
                            <td><?php echo $total_score > 0 ? $total_score : ''; ?></td>
                            <td>
                                <?php 
                                    if ($total_max > 0) {
                                        $total_percent = ($total_score / $total_max) * 100;
                                        echo number_format($total_percent, 2); 
                                    }
                                ?>
                            </td>
                        </tr>
                        <tr style="font-weight: bold;">
                            <td class="text-right">ลำดับที่สอบได้</td>
                            <td colspan="3" style="text-align: center;">
                                <?php echo $student_rank; ?>
                            </td>
                        </tr>
                        <tr style="font-weight: bold;">
                            <td class="text-right">นักเรียนที่เข้าสอบทั้งหมด</td>
                            <td colspan="3" style="text-align: center;">
                                <?php echo $total_students_count; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="signature-section">
                    <div class="sig-box">
                        <span class="sig-line" style="margin-bottom: 25px;"></span>
                        (............................................................)<br>
                        ครูประจำชั้น
                    </div>
                    <div class="sig-box">
                        <img src="https://img1.pic.in.th/images/-.d8ca4ae9342f2707.png" class="sig-image" alt="ลายเซ็นผู้อำนวยการ">
                        (นายโสภิตพงษ์ ช่วยสกุล)<br>
                        ผู้อำนวยการสถานศึกษา โรงเรียนเทศบาลวัดใหญ่
                    </div>
                </div>

            </div>
        </div>
        <?php endforeach; ?>
</div>

</body>
</html>