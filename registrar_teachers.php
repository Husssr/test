<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    header("Location: index.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการครูและบุคลากร - ระบบงานทะเบียน</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { display: flex; margin: 0; background: #FFEAD3; font-family: 'Sarabun', sans-serif; height: 100vh; overflow: hidden; }
        
        /* สไตล์ของ Sidebar */
        .sidebar { width: 250px; background: #9E3B3B; color: white; flex-shrink: 0; height: 100vh; display: flex; flex-direction: column; padding: 20px 0; box-sizing: border-box;}
        .sidebar-header { text-align: center; margin-bottom: 30px; padding: 0 20px;}
        .sidebar-header h3 { margin: 0; font-size: 1.5rem; }
        .menu-container { display: flex; flex-direction: column; flex-grow: 1; }
        .menu-item { padding: 15px 25px; color: white; text-decoration: none; display: flex; align-items: center; gap: 15px; transition: background 0.3s; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.1); border-left: 5px solid #FFD54F; }
        .menu-item i { width: 20px; text-align: center; }

        .main-content { flex-grow: 1; padding: 30px; overflow-y: auto; height: 100vh; box-sizing: border-box; }
        .content-box { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); margin-bottom: 20px;}
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table-custom th, .table-custom td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        .table-custom th { background-color: #f8f9fa; }
        .input-blank { width: 100%; border: 1px solid #ccc; padding: 8px; border-radius: 5px; box-sizing: border-box; }
        .input-error { border: 2px solid #e74c3c !important; background: #fdf2f2; }
        
        /* Modal สำหรับ Bulk Paste */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 5% auto; padding: 25px; border-radius: 15px; width: 800px; max-width: 90%; }
        textarea#bulk_input { width: 100%; height: 300px; font-family: monospace; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 8px; resize: none; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h3>ระบบงานทะเบียน</h3>
    </div>
    <div class="menu-container">
        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
        
        <a href="registrar_dashboard.php" class="menu-item <?php echo $current_page == 'registrar_dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> ข้อมูลนักเรียน
        </a>
        <a href="registrar_import_students.php" class="menu-item <?php echo $current_page == 'registrar_import_students.php' ? 'active' : ''; ?>">
            <i class="fas fa-file-import"></i> นำเข้าข้อมูล
        </a>
        <a href="registrar_teachers.php" class="menu-item <?php echo $current_page == 'registrar_teachers.php' ? 'active' : ''; ?>">
            <i class="fas fa-chalkboard-teacher"></i> จัดการครู
        </a>
        <a href="registrar_subjects.php" class="menu-item <?php echo $current_page == 'registrar_subjects.php' ? 'active' : ''; ?>">
            <i class="fas fa-book"></i> จัดการวิชา
        </a>
        
        <div style="margin-top: auto; border-top: 1px solid rgba(255,255,255,0.1);">
            <a href="logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="content-box">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin:0; color:#9E3B3B;"><i class="fas fa-chalkboard-teacher"></i> รายชื่อครูและบุคลากร</h2>
            <div>
                <button class="btn-primary" onclick="openBulkModal()"><i class="fas fa-copy"></i> เพิ่มครูแบบคัดลอกจาก Sheet</button>
                <button class="btn-success" onclick="addTeacherRow()"><i class="fas fa-plus"></i> เพิ่มทีละคน</button>
            </div>
        </div>
        
        <table class="table-custom" id="teacherTable">
            <thead>
                <tr>
                    <th style="width: 30%;">ชื่อ-นามสกุล</th>
                    <th style="width: 20%;">Username (User)</th>
                    <th style="width: 20%;">รหัสผ่าน (Password)</th>
                    <th style="width: 15%;">บทบาท</th>
                    <th style="width: 15%; text-align: center;">จัดการ</th>
                </tr>
            </thead>
            <tbody id="teacher_list">
                </tbody>
        </table>
    </div>

    <div class="content-box">
        <h3><i class="fas fa-unlock-alt"></i> รายการวิชาที่ถูกส่งคะแนนแล้ว (รอปลดล็อก)</h3>
        <table class="table-custom">
            <thead>
                <tr>
                    <th>วิชา</th>
                    <th>ชั้น/ห้อง</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody id="locked_grades_list"></tbody>
        </table>
    </div>
</div>

<div id="bulkModal" class="modal">
    <div class="modal-content">
        <h3 style="margin-top:0;">คัดลอกจาก Excel / Google Sheet แล้วนำมาวาง</h3>
        <p style="color: #666; font-size: 0.9rem;">
            รูปแบบคอลัมน์: <b>ชื่อ-นามสกุล [Tab] Username [Tab] รหัสผ่านครั้งแรก</b>
        </p>
        <textarea id="bulk_input" placeholder="คัดลอกข้อมูล 3 คอลัมน์จาก Sheet มาวางที่นี่..."></textarea>
        <div style="text-align: right;">
            <button class="btn-secondary" onclick="closeBulkModal()">ยกเลิก</button>
            <button class="btn-primary" onclick="processBulkAdd()">บันทึกข้อมูลทั้งหมด</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    loadTeachers();
    loadLockedGrades();
});

function loadTeachers() {
    fetch('api_teachers.php?action=list')
    .then(res => res.json())
    .then(data => {
        const list = document.getElementById('teacher_list');
        list.innerHTML = '';
        data.forEach(user => {
            list.innerHTML += `
                <tr id="row_${user.id}">
                    <td><input type="text" class="input-blank" value="${user.name}" onchange="updateTeacher(${user.id}, 'name', this.value)"></td>
                    <td><input type="text" class="input-blank" value="${user.username}" onchange="updateTeacher(${user.id}, 'username', this.value)"></td>
                    <td style="text-align:center; color:#999; font-style:italic;">
                        <i class="fas fa-lock"></i> ไม่สามารถดู/แก้ไขได้
                    </td>
                    <td>
                        <select class="input-blank" onchange="updateTeacher(${user.id}, 'role', this.value)">
                            <option value="teacher" ${user.role==='teacher'?'selected':''}>ครูผู้สอน</option>
                            <option value="registrar" ${user.role==='registrar'?'selected':''}>ฝ่ายทะเบียน</option>
                        </select>
                    </td>
                    <td style="text-align:center;">
                        <button class="btn-danger" style="padding: 5px 10px;" onclick="deleteTeacher(${user.id})">
                            <i class="fas fa-trash-alt"></i> ลบ
                        </button>
                    </td>
                </tr>
            `;
        });
    });
}

// ฟังก์ชันเพิ่มแบบคัดลอกวาง
function openBulkModal() { document.getElementById('bulkModal').style.display = 'block'; }
function closeBulkModal() { document.getElementById('bulkModal').style.display = 'none'; document.getElementById('bulk_input').value = ''; }

async function processBulkAdd() {
    const input = document.getElementById('bulk_input').value.trim();
    if (!input) return;

    Swal.fire({ title: 'กำลังบันทึก...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    const lines = input.split('\n');
    const teachers = lines.map(line => {
        const parts = line.split('\t'); // แยกด้วย Tab
        return {
            name: parts[0]?.trim(),
            username: parts[1]?.trim(),
            password: parts[2]?.trim()
        };
    }).filter(t => t.name && t.username && t.password);

    try {
        const response = await fetch('api_teachers.php?action=bulk_add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ teachers: teachers })
        });
        const res = await response.json();
        if(res.status === 'success') {
            Swal.fire('สำเร็จ', `เพิ่มข้อมูลครูเรียบร้อย ${res.count} คน`, 'success');
            closeBulkModal();
            loadTeachers();
        } else {
            Swal.fire('ผิดพลาด', res.message, 'error');
        }
    } catch (e) {
        Swal.fire('ผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
    }
}

function updateTeacher(id, field, value) {
    let fd = new FormData();
    fd.append('id', id);
    fd.append('field', field);
    fd.append('value', value);

    fetch('api_teachers.php?action=update_field', { method: 'POST', body: fd })
    .then(res => res.json())
    .then(res => {
        if(res.status !== 'success') Swal.fire('ผิดพลาด', res.message, 'error');
    });
}

function addTeacherRow() {
    fetch('api_teachers.php?action=add_empty')
    .then(res => res.json())
    .then(res => { if(res.status === 'success') loadTeachers(); });
}

function deleteTeacher(id) {
    Swal.fire({ title: 'ยืนยันการลบ?', text: 'ข้อมูลครูและสิทธิ์การเข้าใช้งานจะหายไป', icon: 'warning', showCancelButton: true, confirmButtonText: 'ลบ' })
    .then((result) => {
        if (result.isConfirmed) {
            fetch('api_teachers.php?action=delete&id=' + id).then(() => loadTeachers());
        }
    });
}

function loadLockedGrades() {
    fetch('api_teachers.php?action=fetch_locked').then(res => res.text()).then(html => { document.getElementById('locked_grades_list').innerHTML = html; });
}
</script>
</body>
</html>