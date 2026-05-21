<?php
session_start();
require_once 'db_connect.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';
$success_count = 0;

function thaiToArabic($str) {
    $thaiNum = array('๐', '๑', '๒', '๓', '๔', '๕', '๖', '๗', '๘', '๙');
    $arabicNum = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
    return str_replace($thaiNum, $arabicNum, trim($str));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['sheet_link'])) {
    $url = trim($_POST['sheet_link']);
    
    if (preg_match('/\/d\/(.*?)\//', $url, $matches)) {
        $sheet_id = $matches[1];
        $gid = '0';
        if (preg_match('/[#&]gid=([0-9]+)/', $url, $gid_matches)) { 
            $gid = $gid_matches[1]; 
        }
        
        $csv_url = "https://docs.google.com/spreadsheets/d/{$sheet_id}/export?format=csv&gid={$gid}";
        $csv_data = @file_get_contents($csv_url);
        
        if ($csv_data === false && function_exists('curl_version')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $csv_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $csv_data = curl_exec($ch);
            curl_close($ch);
        }
        
        if (empty($csv_data)) {
            $error = "ไม่สามารถดึงข้อมูลได้! โปรดตรวจสอบการแชร์ชีท";
        } else if (strpos($csv_data, '<html') !== false) {
            $error = "ดึงข้อมูลล้มเหลว! ลิงก์ชีทนี้เป็นส่วนตัว (Private)";
        } else {
            $csv_data = preg_replace('/\x{EF}\x{BB}\x{BF}/', '', $csv_data);
            $rows = str_getcsv($csv_data, "\n"); 
            
            if (count($rows) > 1) {
                try {
                    $conn->beginTransaction();
                    $stmt_check = $conn->prepare("SELECT id FROM students WHERE student_id = :std");
                    $stmt_update = $conn->prepare("UPDATE students SET temp_student_id=:temp, prefix=:pre, firstname=:fname, lastname=:lname, grade_level=:grade, room=:room, class_number=:cnum WHERE student_id=:std");
                    
                    // ลบ status ออกแล้ว
                    $stmt_insert = $conn->prepare("INSERT INTO students (student_id, temp_student_id, prefix, firstname, lastname, grade_level, room, class_number) VALUES (:std, :temp, :pre, :fname, :lname, :grade, :room, :cnum)");

                    for ($i = 1; $i < count($rows); $i++) {
                        if (trim($rows[$i]) == '') continue;
                        $cols = str_getcsv(trim($rows[$i]));
                        if (count($cols) < 9) continue; 
                        
                        $level        = trim($cols[0]); 
                        $grade        = thaiToArabic($cols[1]); 
                        $room         = trim(thaiToArabic($cols[2])); 
                        
                        $class_number_raw = preg_replace('/[^0-9]/', '', thaiToArabic($cols[3]));
                        $class_number = ($class_number_raw === '') ? 0 : (int)$class_number_raw;
                        
                        $std_id       = thaiToArabic($cols[4]); 
                        $temp_id      = thaiToArabic($cols[5]); 
                        $prefix       = trim($cols[6]); 
                        $firstname    = trim($cols[7]); 
                        $lastname     = trim($cols[8]); 
                        
                        $final_student_id = !empty($std_id) ? $std_id : $temp_id;
                        $grade_level = trim($level . ' ' . $grade); 
                        
                        if (empty($final_student_id) || empty($firstname)) continue;

                        $stmt_check->execute([':std' => $final_student_id]);
                        if ($stmt_check->rowCount() > 0) {
                            $stmt_update->execute([
                                ':temp' => $temp_id, ':pre' => $prefix, ':fname' => $firstname, ':lname' => $lastname, 
                                ':grade' => $grade_level, ':room' => $room, ':cnum' => $class_number,
                                ':std' => $final_student_id
                            ]);
                        } else {
                            $stmt_insert->execute([
                                ':std' => $final_student_id, ':temp' => $temp_id, ':pre' => $prefix, ':fname' => $firstname, ':lname' => $lastname, 
                                ':grade' => $grade_level, ':room' => $room, ':cnum' => $class_number
                            ]);
                        }
                        $success_count++;
                    }

                    $conn->commit();
                    $message = "success";

                } catch (Exception $e) {
                    $conn->rollBack();
                    $error = "Database Error: " . $e->getMessage();
                }
            } else {
                $error = "ไม่พบข้อมูลในไฟล์";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>นำเข้าข้อมูลนักเรียน - ระบบงานทะเบียน</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { display: flex; flex-direction: row; align-items: stretch; margin: 0; background-color: var(--color-background, #f4f6f9); font-family: sans-serif;}
        .sidebar { width: 250px; background-color: var(--color-primary, #2c3e50); color: var(--color-white, #fff); min-height: 100vh; padding: 20px; box-sizing: border-box; }
        .sidebar h3 { text-align: center; margin-bottom: 30px; }
        .menu-item { display: block; padding: 12px; color: var(--color-white, #fff); text-decoration: none; margin-bottom: 10px; border-radius: 6px; transition: 0.3s; }
        .menu-item:hover, .menu-item.active { background-color: var(--color-secondary, #34495e); }
        .main-content { flex: 1; padding: 40px; box-sizing: border-box; overflow-y: auto; }
        
        .upload-container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); max-width: 800px; margin-top: 20px;}
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #333;}
        .form-control { width: 100%; padding: 15px; border: 2px solid #e0e0e0; border-radius: 8px; box-sizing: border-box; font-size: 16px;}
        
        .btn-primary { background-color: #a02020; color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; width: 100%; transition: 0.3s;}
        .btn-primary:hover { opacity: 0.9; }
        .btn-back { display: inline-block; color: #666; text-decoration: none; margin-bottom: 20px; font-weight: bold; }
        
        .alert-info { background: #e8f4fd; border-left: 5px solid #3498db; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; line-height: 1.6;}
    </style>
</head>
<body>

<div class="sidebar">
    <h3>งานทะเบียน</h3>
    <a href="registrar_dashboard.php" class="menu-item active"><i class="fas fa-user-graduate"></i> จัดการนักเรียน</a>
    <a href="registrar_subjects.php" class="menu-item"><i class="fas fa-book"></i> จัดการวิชา/ห้องเรียน</a>
    <a href="registrar_teachers.php" class="menu-item"><i class="fas fa-chalkboard-teacher"></i> จัดการครูผู้สอน</a>

    <a href="logout.php" class="menu-item" style="margin-top: 50px; background-color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
</div>

<div class="main-content">
    <a href="registrar_dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> กลับหน้ารายชื่อนักเรียน</a>
    <h2 style="color: #a02020; margin-top: 0;"><i class="fas fa-file-import"></i> นำเข้าข้อมูลนักเรียน (AI รองรับเลขไทย)</h2>
    
    <div class="upload-container">
        <form method="POST" id="importForm">
            <div class="form-group">
                <label>ลิงก์ Google Sheets สำหรับนำเข้า</label>
                <input type="url" name="sheet_link" class="form-control" placeholder="วางลิงก์ที่นี่ เช่น https://docs.google.com/spreadsheets/d/..." required>
            </div>
            
            <div class="alert-info">
                <strong>รูปแบบคอลัมน์ใน Sheet (เรียงตามนี้):</strong><br>
                1. ระดับ | 2. ชั้น | 3. ห้อง | 4. เลขที่ | 5. เลขประจำตัวนักเรียน | 6. เลขประจำตัวชั่วคราว | 7. คำนำหน้า | 8. ชื่อ | 9. สกุล<br><br>
                <i class="fas fa-magic"></i> <b>ฟีเจอร์ใหม่:</b> พิมพ์ "เลขไทย" หรือ "เลขอารบิก" ก็ได้ ระบบจะแปลงให้อัตโนมัติ!
            </div>

            <button type="submit" class="btn-primary"><i class="fas fa-cloud-download-alt"></i> สแกนไฟล์และบันทึกข้อมูล</button>
        </form>
    </div>
</div>

<script>
    document.getElementById('importForm').addEventListener('submit', function() {
        Swal.fire({
            title: 'กำลังตรวจสอบและประมวลผล...',
            html: 'ระบบกำลังแปลงเลขไทยและจัดเรียงข้อมูล...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });
    });

    <?php if($message == 'success'): ?>
        Swal.fire({
            title: 'สำเร็จ!',
            text: 'นำเข้า/อัปเดตข้อมูลนักเรียนเรียบร้อย จำนวน <?= $success_count ?> คน',
            icon: 'success',
            confirmButtonText: 'กลับไปหน้ารายชื่อ'
        }).then(() => {
            window.location.href = 'registrar_dashboard.php';
        });
    <?php elseif(!empty($error)): ?>
        Swal.fire({
            title: 'เกิดข้อผิดพลาด!',
            text: <?= json_encode($error) ?>,
            icon: 'error',
            confirmButtonText: 'รับทราบ'
        });
    <?php endif; ?>
</script>
</body>
</html>