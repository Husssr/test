<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: index.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['name'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบงานครูผู้สอน - โรงเรียนเทศบาลวัดใหญ่</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --sidebar-width: 280px; --primary-red: #9E3B3B; --hover-red: #D25353; }
        body { display: flex !important; flex-direction: row !important; align-items: stretch !important; min-height: 100vh; margin: 0; background-color: #f4f7f6 !important; font-family: 'Sarabun', sans-serif; color: #333; line-height: 1.6; }
        
        .sidebar { width: var(--sidebar-width) !important; background: var(--primary-red) !important; color: white !important; position: fixed; height: 100vh; transition: 0.3s; z-index: 1000; display: flex; flex-direction: column; box-sizing: border-box; }
        .sidebar-header { padding: 25px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header img { width: 70px; margin-bottom: 10px; }
        .menu-container { display: flex !important; flex-direction: column !important; width: 100% !important; padding: 0 !important; }
        .menu-item { display: flex !important; align-items: center !important; justify-content: flex-start !important; padding: 15px 25px !important; color: rgba(255,255,255,0.9) !important; text-decoration: none !important; transition: 0.3s; border-left: 4px solid transparent !important; cursor: pointer; font-size: 16px !important; width: 100% !important; box-sizing: border-box !important; }
        .menu-item:hover, .menu-item.active { background: var(--hover-red) !important; color: white !important; border-left-color: white !important; }
        .menu-item i { width: 35px !important; font-size: 1.2rem !important; text-align: left !important; }

        .main-content { flex-grow: 1; margin-left: var(--sidebar-width); padding: 30px; transition: 0.3s; width: calc(100% - var(--sidebar-width)); box-sizing: border-box; }
        .header-box { background: white; padding: 20px 25px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.03); border-left: 5px solid var(--primary-red); }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }

        .table-responsive { overflow-x: auto; border-radius: 10px; border: 1px solid #eaeaea; margin-top: 15px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 15px; }
        .data-table th { background-color: var(--primary-red); color: white; padding: 16px; font-weight: 500; white-space: nowrap; }
        .data-table td { padding: 14px 16px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        .data-table tbody tr:hover { background-color: #f8fafc; }

        .score-input { width: 80px; padding: 10px; text-align: center; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 16px; font-weight: 600; color: #333; outline: none; font-family: 'Sarabun'; transition: 0.3s; }
        .score-input:focus { border-color: var(--primary-red); box-shadow: 0 0 0 3px rgba(158, 59, 59, 0.15); }
        .score-input:disabled { background-color: #f1f5f9; color: #94a3b8; border-color: #e2e8f0; cursor: not-allowed; }

        .action-buttons-wrapper { display: flex; justify-content: flex-end; gap: 15px; margin-top: 25px; padding-top: 25px; border-top: 2px dashed #eee; }
        .btn-draft, .btn-submit, .btn-back { border: none; padding: 12px 24px; border-radius: 8px; font-size: 15px; cursor: pointer; transition: 0.3s; font-family: 'Sarabun'; display: flex; align-items: center; gap: 8px; font-weight: 500; text-decoration: none; }
        .btn-draft { background: #f39c12; color: white; }
        .btn-submit { background: #27ae60; color: white; }
        .btn-back { background: #f8f9fa; color: #495057; border: 1px solid #ced4da; }

        .search-control { padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; width: 100%; max-width: 300px; font-family: 'Sarabun'; outline: none; }
        
        .status-badge { padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 500; display: inline-block; }
        .status-draft { background: #e2e8f0; color: #475569; } 
        .status-submitted { background: #dcfce7; color: #166534; border: 1px solid #166534; } 
        .status-unlocked { background: #fef3c7; color: #92400e; border: 1px solid #d97706; } 

        @media (max-width: 768px) {
            body { flex-direction: column !important; }
            .sidebar { width: 100% !important; height: auto !important; position: relative !important; }
            .sidebar-header { padding: 15px; display: flex; align-items: center; justify-content: center; gap: 15px; }
            .sidebar-header img { width: 50px; margin: 0; }
            .sidebar span, .sidebar-header h3 br { display: inline !important; }
            .menu-container { flex-direction: row !important; flex-wrap: wrap !important; }
            .menu-item { flex: 1 1 45% !important; justify-content: center !important; padding: 15px 10px !important; text-align: center !important; border-left: none !important; border-bottom: 3px solid transparent !important; }
            .menu-item.active { border-bottom-color: white !important; }
            .main-content { margin-left: 0 !important; width: 100% !important; padding: 15px; }
            .header-box { flex-direction: column; text-align: center; gap: 15px; border-left: none; border-top: 5px solid var(--primary-red); }
            .action-buttons-wrapper { flex-direction: column; }
            .btn-draft, .btn-submit { width: 100%; justify-content: center; }
            #top-actions { flex-direction: column; width: 100%; gap: 10px; }
            .search-control { max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <img src="https://img1.pic.in.th/images/.0617b50735bc8180af.png" alt="Logo">
        <h3 style="font-size: 1.1rem; margin:0; line-height: 1.4;">ระบบครูผู้สอน<br><span style="font-size: 0.9rem; font-weight: 300;">ท.วัดใหญ่</span></h3>
    </div>
    <div class="menu-container">
        <div onclick="showGrading()" id="btn-grading" class="menu-item active">
            <i class="fas fa-edit"></i> <span>กรอกคะแนน</span>
        </div>
        <div onclick="showPrinting()" id="btn-printing" class="menu-item">
            <i class="fas fa-print"></i> <span>พิมพ์รายงาน</span>
        </div>
        <a href="logout.php" class="menu-item" style="color: #ffbcbc !important;">
            <i class="fas fa-sign-out-alt"></i> <span>ออกจากระบบ</span>
        </a>
    </div>
</div>

<div class="main-content">
    <div class="header-box">
        <div>
            <h2 id="view-title" style="margin:0 0 5px 0; color: var(--primary-red); font-size: 1.4rem;">รายการวิชาที่รับผิดชอบ</h2>
            <small style="color: #666; font-size: 1rem;"><i class="fas fa-user-tie"></i> ครูผู้สอน: <strong><?php echo $teacher_name; ?></strong></small>
        </div>
        <div id="top-actions" style="display: flex; gap: 10px;"></div>
    </div>

    <div id="content_area" class="card"></div>
</div>

<script>
    // ฟังก์ชันจัดการคำว่า "ม." ป้องกันการเกิด "ม.ม." 
    function formatGrade(grade) {
        if (!grade) return '';
        // ลบคำว่า ม. หรือ ม ออกให้หมดก่อน แล้วค่อยเติมกลับไปข้างหน้าตัวเดียว
        return 'ม.' + String(grade).replace(/ม\.?/g, '').trim();
    }

    function setActive(id) {
        document.querySelectorAll('.menu-item').forEach(m => m.classList.remove('active'));
        document.getElementById(id).classList.add('active');
    }

    // 1. หน้าแสดงรายวิชา
    function showGrading() {
        setActive('btn-grading');
        document.getElementById('view-title').innerText = "รายการวิชาที่รับผิดชอบ";
        document.getElementById('top-actions').innerHTML = "";
        document.getElementById('content_area').innerHTML = `<div style="text-align:center; padding: 40px; color: #888;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>กำลังโหลดข้อมูล...</p></div>`;
        
        fetch('api_teacher_grading.php?action=get_assignments')
        .then(res => res.json())
        .then(data => {
            if(data.length === 0) {
                document.getElementById('content_area').innerHTML = `<div style="text-align:center; padding: 40px; color: #888;"><i class="fas fa-box-open fa-3x" style="margin-bottom:15px;"></i><h4>ยังไม่มีรายการวิชาที่ได้รับมอบหมาย</h4><p>กรุณาติดต่อฝ่ายทะเบียนเพื่อเพิ่มรายวิชา</p></div>`;
                return;
            }

            let html = `
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="text-align: center; width: 120px;">รหัสวิชา</th>
                            <th>ชื่อวิชา</th>
                            <th style="text-align: center; width: 120px;">ชั้น/ห้อง</th>
                            <th style="text-align: center; width: 180px;">สถานะ</th>
                            <th style="text-align: center; width: 150px;">ดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>`;
            
            data.forEach(item => {
                let statusBadge = '';
                let btnColor = 'var(--primary-red)';
                
                if (item.status === 'submitted') {
                    statusBadge = '<span class="status-badge status-submitted"><i class="fas fa-lock"></i> ส่งแล้ว (ล็อก)</span>';
                    btnColor = '#007bff';
                } else if (item.status === 'unlocked') {
                    statusBadge = '<span class="status-badge status-unlocked"><i class="fas fa-unlock"></i> ปลดล็อกแล้ว</span>';
                    btnColor = '#d97706';
                } else {
                    statusBadge = '<span class="status-badge status-draft">กำลังดำเนินการ</span>';
                }

                const isLocked = item.status === 'submitted';
                const displayGrade = formatGrade(item.grade_level); // ใช้ฟังก์ชันป้องกัน ม.ม.

                html += `
                <tr>
                    <td style="text-align: center; font-weight: 500;">${item.subject_code}</td>
                    <td>${item.subject_name}</td>
                    <td style="text-align: center;">${displayGrade}/${item.room}</td>
                    <td style="text-align: center;">${statusBadge}</td>
                    <td style="text-align: center;">
                        <button style="padding: 8px 15px; font-size: 13px; background: ${btnColor}; width: 100%; border: none; cursor: pointer; color: white; border-radius: 6px; display: flex; align-items: center; justify-content: center; gap: 5px;" 
                        onclick="openEntry('${item.subject_id}', '${item.grade_level}', '${item.room}', '${item.subject_name}')">
                            <i class="fas ${isLocked ? 'fa-search' : 'fa-pen'}"></i> ${isLocked ? 'ดูข้อมูล' : 'กรอกคะแนน'}
                        </button>
                    </td>
                </tr>`;
            });
            html += `</tbody></table></div>`;
            document.getElementById('content_area').innerHTML = html;
        });
    }

    // 2. หน้ากรอกคะแนน (รับค่า grade_level มาด้วย)
    function openEntry(sid, grade_level, room, sname) {
        const displayGrade = formatGrade(grade_level); // ป้องกัน ม.ม.
        document.getElementById('view-title').innerText = `บันทึกคะแนน: ${sname} (${displayGrade}/${room})`;
        document.getElementById('top-actions').innerHTML = `<button onclick="showGrading()" class="btn-back"><i class="fas fa-arrow-left"></i> ย้อนกลับ</button>`;
        document.getElementById('content_area').innerHTML = `<div style="text-align:center; padding: 40px; color: #888;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>กำลังเตรียมข้อมูลนักเรียน...</p></div>`;
        
        fetch(`api_teacher_grading.php?action=get_students&subject_id=${sid}&grade_level=${grade_level}&room=${room}`)
        .then(res => res.json())
        .then(data => {
            if(!data.students || data.students.length === 0) {
                Swal.fire('ไม่มีข้อมูล', `ไม่พบรายชื่อนักเรียนในห้อง ${displayGrade}/${room} กรุณาตรวจสอบกับฝ่ายทะเบียน`, 'info');
                document.getElementById('content_area').innerHTML = `<div style="text-align:center; padding: 40px; color: #888;"><i class="fas fa-users-slash fa-3x" style="margin-bottom:15px;"></i><h4>ไม่มีรายชื่อนักเรียนในห้องนี้</h4></div>`;
                return;
            }

            const isLocked = data.status === 'submitted';
            const isUnlocked = data.status === 'unlocked';
            
            let bannerHtml = '';
            if (isLocked) {
                bannerHtml = `<div style="background: #f8fafc; padding: 15px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #e2e8f0; color: #475569;"><i class="fas fa-info-circle"></i> <b>สถานะ:</b> ส่งคะแนนแล้ว (ปิดการแก้ไข)</div>`;
            } else if (isUnlocked) {
                bannerHtml = `<div style="background: #fffbeb; padding: 15px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #fde68a; color: #92400e;"><i class="fas fa-unlock"></i> <b>สถานะ:</b> ปลดล็อกแล้ว (แก้ไขได้และจะล็อกอีกครั้งเมื่อกดยืนยัน)</div>`;
            } else {
                bannerHtml = `<div style="background: #f0f9ff; padding: 15px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #bae6fd; color: #0369a1;"><i class="fas fa-edit"></i> <b>สถานะ:</b> กำลังเปิดให้กรอกคะแนน</div>`;
            }

            let html = `
            <form id="gradingForm">
                <input type="hidden" name="subject_id" value="${sid}">
                <input type="hidden" name="grade_level" value="${grade_level}">
                <input type="hidden" name="room" value="${room}">
                
                ${bannerHtml}
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 80px; text-align: center;">เลขที่</th>
                                <th style="width: 150px; text-align: center;">รหัสนักเรียน</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th style="width: 180px; text-align: center;">คะแนน (เต็ม ${data.subject?.max_score || 100})</th>
                            </tr>
                        </thead>
                        <tbody>`;
            
            data.students.forEach(std => {
                html += `
                <tr style="${isUnlocked ? 'background-color: #fefce8;' : ''}">
                    <td style="text-align: center; color: #666;">${std.class_number || '-'}</td>
                    <td style="text-align: center; color: #666;">${std.student_id}</td>
                    <td style="font-weight: 500;">${std.prefix}${std.firstname} ${std.lastname}</td>
                    <td style="text-align: center;">
                        <input type="number" class="score-input" name="score[${std.id}]" 
                               value="${std.score !== null ? std.score : ''}" max="${data.subject?.max_score || 100}" min="0" 
                               ${isLocked ? 'disabled' : ''} placeholder="-" required>
                    </td>
                </tr>`;
            });
            html += `</tbody></table></div>`;
            
            if (!isLocked) {
                html += `
                <div class="action-buttons-wrapper">
                    <button type="button" onclick="saveData('draft')" class="btn-draft">
                        <i class="fas fa-save"></i> บันทึกแบบร่าง
                    </button>
                    <button type="button" onclick="saveData('submitted')" class="btn-submit">
                        <i class="fas fa-check-circle"></i> ยืนยันส่งคะแนน (ล็อก)
                    </button>
                </div>`;
            } else {
                html += `
                <div style="margin-top:25px; padding: 20px; background: #dcfce7; color: #166534; border-radius: 8px; text-align: center; border: 1px solid #bbf7d0; font-weight: 500;">
                    <i class="fas fa-lock" style="margin-right: 5px;"></i> ข้อมูลถูกส่งและล็อกแล้ว หากต้องการแก้ไขกรุณาติดต่อฝ่ายทะเบียน
                </div>`;
            }
            html += `</form>`;
            document.getElementById('content_area').innerHTML = html;
        });
    }

    // 3. ฟังก์ชันบันทึกคะแนน
    function saveData(status) {
        const form = document.getElementById('gradingForm');
        
        if (status === 'submitted') {
            let hasEmpty = false;
            form.querySelectorAll('.score-input').forEach(input => {
                if(input.value === '') hasEmpty = true;
            });

            if (hasEmpty) {
                return Swal.fire('ข้อมูลไม่ครบถ้วน', 'กรุณากรอกคะแนนนักเรียนให้ครบทุกคนก่อนกดยืนยันส่ง (หากขาดสอบให้ใส่ 0)', 'warning');
            }

            Swal.fire({
                title: 'ยืนยันการส่งคะแนน?',
                text: "เมื่อส่งแล้วระบบจะล็อกข้อมูลทันที จะไม่สามารถแก้ไขได้อีก",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#d33',
                confirmButtonText: 'ยืนยันส่งคะแนน',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) executeSave(status);
            });
        } else {
            executeSave(status);
        }
    }

    function executeSave(status) {
        Swal.fire({ title: 'กำลังบันทึก...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const form = document.getElementById('gradingForm');
        const formData = new FormData(form);

        const data = { 
            subject_id: formData.get('subject_id'), 
            grade_level: formData.get('grade_level'), 
            room: formData.get('room'), 
            status: status, 
            grades: [] 
        };

        form.querySelectorAll('.score-input').forEach(input => {
            const stdIdMatch = input.name.match(/\[(.*?)\]/);
            if(stdIdMatch) {
                data.grades.push({ student_id: stdIdMatch[1], score: input.value });
            }
        });

        fetch('api_teacher_grading.php?action=save_grades', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(res => {
            if(res.status === 'success') {
                Swal.fire('สำเร็จ', 'ดำเนินการบันทึกข้อมูลเรียบร้อยแล้ว', 'success').then(() => showGrading());
            } else {
                // แจ้งเตือน Error จากฝั่งเซิร์ฟเวอร์โดยตรง
                Swal.fire('ผิดพลาด', res.message || 'เกิดข้อผิดพลาดในการบันทึก', 'error');
            }
        })
        .catch(err => Swal.fire('ผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: ' + err.message, 'error'));
    }

    // 4. หน้าพิมพ์รายงาน
    function showPrinting() {
        setActive('btn-printing');
        document.getElementById('view-title').innerText = "พิมพ์รายงานผลการเรียน";
        document.getElementById('top-actions').innerHTML = `
            <select id="roomFilter" class="search-control" style="width: auto;" onchange="filterPrintTable()">
                <option value="">-- กรองตามห้อง --</option>
            </select>
            <input type="text" id="printSearch" class="search-control" placeholder="ค้นชื่อ หรือ รหัสประจำตัว..." onkeyup="filterPrintTable()">
        `;

        document.getElementById('content_area').innerHTML = `<div style="text-align:center; padding: 40px; color: #888;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>กำลังโหลดข้อมูลนักเรียน...</p></div>`;

        fetch('api_students.php?action=fetch')
        .then(res => res.json())
        .then(data => {
            if(data.length === 0) {
                document.getElementById('content_area').innerHTML = `<div style="text-align:center; padding: 40px; color: #888;"><h4>ไม่มีข้อมูลนักเรียนในระบบ</h4></div>`;
                return;
            }

            const rooms = [...new Set(data.map(s => s.room))].sort((a,b) => a-b);
            const roomSelect = document.getElementById('roomFilter');
            rooms.forEach(r => {
                let opt = document.createElement('option');
                opt.value = r; opt.innerText = "ห้อง " + r;
                roomSelect.appendChild(opt);
            });

            let html = `
            <div style="margin-bottom:15px; display: flex; justify-content: flex-end;">
                <button onclick="printByRoom()" class="btn-submit" style="background: #007bff; border: none;"><i class="fas fa-file-pdf"></i> พิมพ์ทั้งห้องที่เลือก</button>
            </div>
            <div class="table-responsive">
                <table class="data-table" id="tableToFilter">
                    <thead>
                        <tr>
                            <th style="text-align:center; width: 150px;">รหัสประจำตัว</th>
                            <th>ชื่อ-นามสกุล</th>
                            <th style="text-align:center; width: 100px;">ชั้น/ห้อง</th>
                            <th style="text-align:center; width: 150px;">ดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>`;
            data.forEach(s => {
                const displayGrade = formatGrade(s.grade_level); // ป้องกัน ม.ม.
                html += `
                <tr data-room="${s.room}" data-search="${s.student_id} ${s.firstname} ${s.lastname}">
                    <td style="text-align:center; color: #666;">${s.student_id}</td>
                    <td style="font-weight: 500;">${s.prefix}${s.firstname} ${s.lastname}</td>
                    <td style="text-align:center;">${displayGrade}/${s.room}</td>
                    <td style="text-align:center;">
                        <a href="print_report.php?id=${s.id}" target="_blank" class="btn-back" style="display: inline-flex; text-decoration: none; padding: 8px 15px; font-size: 13px; color: #007bff; border-color: #007bff;">
                            <i class="fas fa-print"></i> พิมพ์ใบประกาศ
                        </a>
                    </td>
                </tr>`;
            });
            html += `</tbody></table></div>`;
            document.getElementById('content_area').innerHTML = html;
        });
    }

    function filterPrintTable() {
        const query = document.getElementById('printSearch').value.toLowerCase();
        const room = document.getElementById('roomFilter').value;
        const rows = document.querySelectorAll('#tableToFilter tbody tr');
        let visibleCount = 0;

        rows.forEach(row => {
            const text = row.getAttribute('data-search').toLowerCase();
            const rowRoom = row.getAttribute('data-room');
            const matchesSearch = text.includes(query);
            const matchesRoom = room === "" || rowRoom === room;
            
            if(matchesSearch && matchesRoom) {
                row.style.display = "";
                visibleCount++;
            } else {
                row.style.display = "none";
            }
        });

        const oldNoData = document.getElementById('no-data-row');
        if(oldNoData) oldNoData.remove();

        if (visibleCount === 0) {
            const tbody = document.querySelector('#tableToFilter tbody');
            const tr = document.createElement('tr');
            tr.id = 'no-data-row';
            tr.innerHTML = `<td colspan="4" style="text-align:center; padding: 20px; color: red;"><i class="fas fa-exclamation-circle"></i> ไม่พบข้อมูลนักเรียนที่ค้นหา</td>`;
            tbody.appendChild(tr);
        }
    }

    function printByRoom() {
        const room = document.getElementById('roomFilter').value;
        if(!room) return Swal.fire('แจ้งเตือน', 'กรุณาเลือกห้อง (กรองตามห้อง) จากเมนูด้านบนก่อนทำการพิมพ์', 'warning');
        window.open(`print_report.php?room=${room}`, '_blank');
    }

    window.onload = showGrading;
</script>

</body>
</html>