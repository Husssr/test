<?php
session_start();
require_once 'db_connect.php';

// ตรวจสอบสิทธิ์ (เฉพาะครูหรือนายทะเบียน)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'registrar'])) {
    header("Location: index.php");
    exit();
}

// ========================================================
// ส่วนที่ 1: API สำหรับค้นหาแบบ Real-time (ทำงานเมื่อมีการพิมพ์)
// ========================================================
if (isset($_GET['ajax']) && $_GET['ajax'] == 'search') {
    header('Content-Type: application/json');
    
    $keyword = $_GET['keyword'] ?? '';
    $room = $_GET['room'] ?? '';
    
    // สร้างคำสั่ง SQL เริ่มต้น
    $sql = "SELECT id, student_id, prefix, firstname, lastname, room, class_number FROM students WHERE 1=1";
    $params = [];
    
    // ถ้ามีการพิมพ์ค้นหา (รหัส หรือ ชื่อ หรือ นามสกุล)
    if ($keyword !== '') {
        $sql .= " AND (student_id LIKE :keyword OR firstname LIKE :keyword OR lastname LIKE :keyword)";
        $params[':keyword'] = "%$keyword%";
    }
    
    // ถ้ามีการเลือกห้อง
    if ($room !== '') {
        $sql .= " AND room = :room";
        $params[':room'] = $room;
    }
    
    $sql .= " ORDER BY CAST(room AS UNSIGNED) ASC, class_number ASC LIMIT 50";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($results);
    exit();
}

// ========================================================
// ส่วนที่ 2: ดึงข้อมูลห้องเรียนสำหรับหน้าเว็บปกติ
// ========================================================
$rooms_stmt = $conn->query("SELECT DISTINCT room FROM students ORDER BY CAST(room AS UNSIGNED) ASC");
$rooms = $rooms_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>พิมพ์รายงานผลการเรียน - สำหรับครู</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Sarabun', sans-serif; background-color: #f1f5f9; margin: 0; padding: 20px; color: #334155; }
        .container { max-width: 800px; margin: auto; }
        h2 { color: #1e293b; text-align: center; margin-bottom: 25px; }
        
        .card { background: white; padding: 25px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card-title { font-size: 18px; font-weight: 600; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; color: #0f172a; }
        
        .form-group { margin-bottom: 15px; flex: 1; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #475569; font-size: 14px; }
        select, input { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 15px; outline: none; transition: 0.3s; box-sizing: border-box; }
        select:focus, input:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        
        .btn-print-bulk { 
            display: block; width: 100%; padding: 14px; background: #2563eb; color: white; 
            text-align: center; text-decoration: none; border-radius: 10px; font-weight: 600; 
            transition: 0.3s; border: none; cursor: pointer; font-size: 16px; margin-top: 25px;
        }
        .btn-print-bulk:hover { background: #1d4ed8; }

        .search-grid { display: flex; gap: 15px; flex-wrap: wrap; }
        
        /* ตารางแสดงผลการค้นหา */
        .table-responsive { overflow-x: auto; margin-top: 15px; }
        table { width: 100%; border-collapse: collapse; min-width: 500px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 15px; }
        th { background-color: #f8fafc; color: #475569; font-weight: 600; }
        tr:hover { background-color: #f1f5f9; }
        
        .btn-print-single {
            padding: 8px 12px; background: #10b981; color: white; border: none; 
            border-radius: 6px; cursor: pointer; text-decoration: none; display: inline-block;
            font-size: 14px; transition: 0.2s;
        }
        .btn-print-single:hover { background: #059669; }

        .loading { text-align: center; padding: 20px; color: #64748b; display: none; }
        .no-data { text-align: center; padding: 20px; color: #ef4444; }

        @media (max-width: 600px) {
            .search-grid { flex-direction: column; gap: 0; }
        }
    </style>
</head>
<body>

<div class="container">
    <h2><i class="fas fa-print"></i> พิมพ์ใบรายงานผลการเรียน</h2>

    <div class="card">
        <div class="card-title"><i class="fas fa-layer-group text-blue-500"></i> พิมพ์แบบเหมาทั้งห้อง (A4 หลายหน้าต่อเนื่อง)</div>
        <form action="print_report.php" method="GET" target="_blank" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>เลือกห้องเรียนที่ต้องการพิมพ์</label>
                <select name="room" required>
                    <option value="">-- เลือกห้องเรียน --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?php echo htmlspecialchars($r['room']); ?>">ชั้นมัธยมศึกษาห้อง <?php echo htmlspecialchars($r['room']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-print-bulk" style="margin-top: 0; width: auto; flex: 1; white-space: nowrap;">
                <i class="fas fa-print"></i> พิมพ์ทั้งห้อง
            </button>
        </form>
    </div>

    <div class="card">
        <div class="card-title"><i class="fas fa-search text-green-500"></i> ค้นหาและพิมพ์รายบุคคล (ค้นหาปุ๊บ ขึ้นปั๊บ)</div>
        
        <div class="search-grid">
            <div class="form-group">
                <label>ค้นหาชื่อ หรือ เลขประจำตัวนักเรียน</label>
                <input type="text" id="searchKeyword" placeholder="พิมพ์ชื่อ, นามสกุล หรือเลขประจำตัว..." autocomplete="off">
            </div>
            <div class="form-group">
                <label>กรองตามห้อง</label>
                <select id="searchRoom">
                    <option value="">-- ทุกห้อง --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?php echo htmlspecialchars($r['room']); ?>">ห้อง <?php echo htmlspecialchars($r['room']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="loading" class="loading"><i class="fas fa-spinner fa-spin"></i> กำลังค้นหา...</div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>เลขประจำตัว</th>
                        <th>ชื่อ - นามสกุล</th>
                        <th>ห้อง</th>
                        <th>เลขที่</th>
                        <th style="text-align: center;">จัดการ</th>
                    </tr>
                </thead>
                <tbody id="resultBody">
                    <tr><td colspan="5" class="no-data" style="color: #64748b;">พิมพ์คำค้นหาเพื่อแสดงรายชื่อนักเรียน</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 20px;">
        <a href="teacher_dashboard.php" style="color: #64748b; text-decoration: none; font-weight: 600;">
            <i class="fas fa-arrow-left"></i> กลับหน้าหลัก
        </a>
    </div>
</div>

<script>
    // ดักจับเหตุการณ์เมื่อมีการพิมพ์ หรือเปลี่ยนห้อง
    const keywordInput = document.getElementById('searchKeyword');
    const roomSelect = document.getElementById('searchRoom');
    const resultBody = document.getElementById('resultBody');
    const loading = document.getElementById('loading');

    // โหลดข้อมูลเริ่มต้นเมื่อเปิดหน้าเว็บ (แสดงทั้งหมด)
    fetchData();

    // ทำงานเมื่อพิมพ์ตัวอักษร
    keywordInput.addEventListener('input', function() {
        fetchData();
    });

    // ทำงานเมื่อเปลี่ยน Dropdown ห้อง
    roomSelect.addEventListener('change', function() {
        fetchData();
    });

    function fetchData() {
        const keyword = keywordInput.value.trim();
        const room = roomSelect.value;
        
        // แสดง loading
        loading.style.display = 'block';
        resultBody.innerHTML = '';

        // ส่ง Request ไปหา API เบื้องหลังในไฟล์เดียวกันนี้
        fetch(`teacher_print_menu.php?ajax=search&keyword=${encodeURIComponent(keyword)}&room=${encodeURIComponent(room)}`)
            .then(response => response.json())
            .then(data => {
                loading.style.display = 'none';
                
                if (data.length === 0) {
                    resultBody.innerHTML = `<tr><td colspan="5" class="no-data"><i class="fas fa-times-circle"></i> ไม่พบข้อมูลนักเรียนที่ค้นหา</td></tr>`;
                    return;
                }

                // สร้างแถวตารางข้อมูล
                data.forEach(student => {
                    const classNum = student.class_number ? student.class_number : '-';
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${student.student_id}</td>
                        <td>${student.prefix}${student.firstname} ${student.lastname}</td>
                        <td>${student.room}</td>
                        <td>${classNum}</td>
                        <td style="text-align: center;">
                            <a href="print_report.php?student_code=${student.student_id}" target="_blank" class="btn-print-single">
                                <i class="fas fa-print"></i> พิมพ์
                            </a>
                        </td>
                    `;
                    resultBody.appendChild(tr);
                });
            })
            .catch(error => {
                loading.style.display = 'none';
                resultBody.innerHTML = `<tr><td colspan="5" class="no-data">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>`;
            });
    }
</script>

</body>
</html>