<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบงานทะเบียน - จัดการนักเรียน</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* จัดโครงสร้างหลัก */
        body { display: flex; flex-direction: row; align-items: stretch; margin: 0; background-color: var(--color-background, #FFEAD3); font-family: 'Sarabun', sans-serif;}
        
        /* Sidebar */
        .sidebar { width: 250px; background-color: var(--color-primary, #9E3B3B); color: var(--color-white, #fff); min-height: 100vh; padding: 20px; box-sizing: border-box; flex-shrink: 0; }
        .sidebar h3 { text-align: center; margin-bottom: 30px; }
        .menu-item { display: block; padding: 12px; color: var(--color-white, #fff); text-decoration: none; margin-bottom: 10px; border-radius: 6px; transition: 0.3s; }
        .menu-item:hover, .menu-item.active { background-color: var(--color-secondary, #D25353); }
        
        /* Main Content */
        .main-content { flex: 1; padding: 30px; box-sizing: border-box; overflow-y: auto; width: 100%;}
        
        /* Tabs */
        .tab-menu { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #ddd; padding-bottom: 10px; overflow-x: auto; white-space: nowrap;}
        .tab-btn { background: none; border: none; padding: 10px 20px; cursor: pointer; font-size: 16px; font-family: 'Sarabun', sans-serif; font-weight: bold; color: #666; border-radius: 6px; transition: 0.3s; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;}
        .tab-btn.active { background-color: var(--color-primary, #9E3B3B); color: white; }
        .tab-btn:hover:not(.active) { background-color: #e0e0e0; }
        .tab-content { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }

        /* Filter Bar */
        .filter-bar { display: flex; gap: 15px; margin-top: 15px; margin-bottom: 15px; align-items: center; flex-wrap: wrap; background: #fef9f9; padding: 15px; border-radius: 8px; border: 1px solid #f2d7d5; }
        .filter-group { display: flex; align-items: center; gap: 5px; flex: 1; min-width: 150px;}
        .filter-group label { font-weight: bold; font-size: 14px; color: var(--color-primary, #9E3B3B); white-space: nowrap;}
        .filter-group select, .filter-group input { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; font-family: 'Sarabun', sans-serif; outline: none; }
        .filter-group select:focus, .filter-group input:focus { border-color: var(--color-primary, #9E3B3B); }

        /* Table & Loading */
        .table-responsive { width: 100%; overflow-x: auto; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; margin-top: 10px; font-size: 14px; }
        th, td { border: 1px solid #ddd; padding: 12px 10px; text-align: center; }
        th { background-color: var(--color-secondary, #D25353); color: white; white-space: nowrap;}
        tr:nth-child(even) { background-color: #fcfcfc; }
        tr:hover { background-color: #f5eef0; }
        
        .loading-wrapper { text-align: center; padding: 50px; display: none; }
        .spinner { width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid var(--color-primary, #9E3B3B); border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 15px; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000;}
        .modal-content { background: white; padding: 20px; border-radius: 8px; width: 650px; max-width: 95%; max-height: 90vh; overflow-y: auto;}
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 14px;}
        .form-control { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: 'Sarabun', sans-serif;}
        
        /* Buttons */
        .btn-primary { background-color: var(--color-primary, #9E3B3B); color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 14px; font-family: 'Sarabun', sans-serif; transition: 0.3s;}
        .btn-primary:hover { opacity: 0.9; }
        .btn-danger { background-color: #e74c3c; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 14px; font-family: 'Sarabun', sans-serif; transition: 0.3s;}
        .btn-danger:hover { opacity: 0.9; }
        .chk-student, #selectAll { transform: scale(1.3); cursor: pointer; }

        /* =========================================
           โทรศัพท์มือถือ (Responsive) 
           ========================================= */
        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; padding: 15px; text-align: center; min-height: auto;}
            .sidebar h3 { margin-bottom: 15px; }
            .menu-item { display: inline-block; padding: 8px 12px; margin: 2px; font-size: 14px; }
            
            .main-content { padding: 15px; }
            .filter-bar { flex-direction: column; align-items: stretch; }
            .filter-group { flex-direction: column; align-items: flex-start; }
            .filter-group input { width: 100% !important; }
            
            .tab-btn { padding: 10px 15px; font-size: 14px; }
            
            .action-buttons { display: flex; flex-direction: column; gap: 10px; width: 100%;}
            .action-buttons button { width: 100%; margin: 0 !important; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>งานทะเบียน</h3>
    <a href="registrar_dashboard.php" class="menu-item active"><i class="fas fa-user-graduate"></i> จัดการนักเรียน</a>
    <a href="registrar_subjects.php" class="menu-item"><i class="fas fa-book"></i> จัดการวิชาห้องเรียน</a>
    <a href="registrar_teachers.php" class="menu-item"><i class="fas fa-chalkboard-teacher"></i> จัดการครูผู้สอน</a>
    
    <a href="logout.php" class="menu-item" style="margin-top: 20px; background-color: #333;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
</div>

<div class="main-content">
    <h2 style="color: var(--color-primary, #9E3B3B); margin-top: 0; border-left: 4px solid var(--color-primary, #9E3B3B); padding-left: 10px;">จัดการข้อมูลนักเรียน</h2>
    
    <div class="tab-menu">
        <button class="tab-btn active"><i class="fas fa-list"></i> รายชื่อนักเรียน</button>
        <a href="registrar_import_students.php" class="tab-btn"><i class="fas fa-file-import"></i> นำเข้าข้อมูลอัจฉริยะ (ลิงก์ Sheet)</a>
    </div>

    <div id="tab_list" class="tab-content">
        <div class="action-buttons" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button class="btn-primary" onclick="openModal()"><i class="fas fa-plus"></i> เพิ่มนักเรียนรายบุคคล</button>
            <button class="btn-danger" style="background-color: #f39c12;" onclick="deleteSelected()"><i class="fas fa-check-square"></i> ลบที่เลือก</button>
            <button class="btn-danger" style="background-color: #c0392b; margin-left: auto;" onclick="deleteAll()"><i class="fas fa-dumpster-fire"></i> ลบนักเรียนทั้งหมด</button>
        </div>
        
        <div class="filter-bar">
            <div class="filter-group">
                <label>ระดับ:</label>
                <select id="filter_level" onchange="renderTable()"><option value="">ทั้งหมด</option></select>
            </div>
            <div class="filter-group">
                <label>ชั้น:</label>
                <select id="filter_grade" onchange="renderTable()"><option value="">ทั้งหมด</option></select>
            </div>
            <div class="filter-group">
                <label>ห้อง:</label>
                <select id="filter_room" onchange="renderTable()"><option value="">ทั้งหมด</option></select>
            </div>
            <div class="filter-group" style="flex: 2;">
                <label><i class="fas fa-search"></i> ค้นหา:</label>
                <input type="text" id="search_text" placeholder="รหัส, ชื่อ, สกุล..." onkeyup="renderTable()">
            </div>
        </div>

        <div class="table-responsive">
            <div id="loading_state" class="loading-wrapper">
                <div class="spinner"></div>
                <p style="color: #666; font-weight: bold;">กำลังโหลดข้อมูลนักเรียน...</p>
            </div>

            <table id="students_table" style="display: none;">
                <thead>
                    <tr>
                        <th width="40"><input type="checkbox" id="selectAll" onclick="toggleSelectAll()"></th>
                        <th>ระดับ</th>
                        <th>ชั้น</th>
                        <th>ห้อง</th>
                        <th>เลขที่</th>
                        <th>เลขประจำตัว</th>
                        <th>ชื่อ - สกุล</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    </tbody>
            </table>
        </div>
    </div>
</div>

<div id="studentModal" class="modal">
    <div class="modal-content">
        <h3 id="modal_title" style="margin-top: 0; color: var(--color-primary, #9E3B3B);">เพิ่มนักเรียน</h3>
        <input type="hidden" id="student_id_pk">
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <div class="form-group" style="flex: 1; min-width: 120px;"><label>ระดับ</label><input type="text" id="std_level" class="form-control"></div>
            <div class="form-group" style="flex: 1; min-width: 80px;"><label>ชั้น</label><input type="text" id="std_grade_num" class="form-control"></div>
            <div class="form-group" style="flex: 1; min-width: 80px;"><label>ห้อง</label><input type="text" id="std_room" class="form-control"></div>
            <div class="form-group" style="flex: 1; min-width: 80px;"><label>เลขที่</label><input type="number" id="std_number" class="form-control"></div>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <div class="form-group" style="flex: 1; min-width: 150px;"><label>เลขประจำตัวนักเรียน</label><input type="text" id="std_id_code" class="form-control"></div>
            <div class="form-group" style="flex: 1; min-width: 150px;"><label>เลขประจำตัวชั่วคราว</label><input type="text" id="std_temp_id_code" class="form-control"></div>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <div class="form-group" style="flex: 1; min-width: 80px;"><label>คำนำหน้า</label><input type="text" id="std_prefix" class="form-control"></div>
            <div class="form-group" style="flex: 2; min-width: 150px;"><label>ชื่อ</label><input type="text" id="std_firstname" class="form-control"></div>
            <div class="form-group" style="flex: 2; min-width: 150px;"><label>นามสกุล</label><input type="text" id="std_lastname" class="form-control"></div>
        </div>
        <div style="text-align: right; margin-top: 20px;">
            <button class="btn-primary" style="background-color: #95a5a6;" onclick="closeModal()">ยกเลิก</button>
            <button class="btn-primary" onclick="saveStudent()">บันทึก</button>
        </div>
    </div>
</div>

<script>
    let allStudents = []; 

    document.addEventListener("DOMContentLoaded", () => { loadStudents(); });

    function parseGrade(gradeStr) {
        if (!gradeStr) return { level: '', grade: '' };
        let match = gradeStr.toString().trim().match(/^(.*?)\s*(\d+)$/);
        return match ? { level: match[1].trim(), grade: match[2] } : { level: gradeStr, grade: '' };
    }

    function loadStudents() {
        document.getElementById('selectAll').checked = false;
        
        // แสดง Loading อนิเมชั่น
        document.getElementById('loading_state').style.display = 'block';
        document.getElementById('students_table').style.display = 'none';

        fetch('api_students.php?action=fetch')
            .then(res => res.json())
            .then(data => {
                allStudents = data.map(std => {
                    let parsed = parseGrade(std.grade_level);
                    return { ...std, parsedLevel: parsed.level, parsedGrade: parsed.grade };
                });
                
                populateFilters(); 
                renderTable();

                // ซ่อน Loading และเปิดตารางเมื่อข้อมูลพร้อมแล้ว
                document.getElementById('loading_state').style.display = 'none';
                document.getElementById('students_table').style.display = 'table';
            })
            .catch(err => {
                document.getElementById('loading_state').innerHTML = '<p style="color:red;">เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล</p>';
            });
    }

    function populateFilters() {
        let levels = new Set(), grades = new Set(), rooms = new Set();
        allStudents.forEach(std => {
            if (std.parsedLevel) levels.add(std.parsedLevel);
            if (std.parsedGrade) grades.add(std.parsedGrade);
            if (std.room) rooms.add(std.room);
        });

        // ฟังก์ชันช่วยยัด <option> ด้วยความเร็วสูง (ป้องกัน DOM โหลดช้า)
        const fillSelect = (id, set) => {
            let select = document.getElementById(id);
            let currentVal = select.value; 
            
            let htmlOpts = ['<option value="">ทั้งหมด</option>'];
            
            [...set].sort((a, b) => {
                if (!isNaN(a) && !isNaN(b)) return a - b; 
                return a.toString().localeCompare(b.toString()); 
            }).forEach(val => { 
                let selected = (val === currentVal) ? 'selected' : '';
                htmlOpts.push(`<option value="${val}" ${selected}>${val}</option>`);
            });
            
            select.innerHTML = htmlOpts.join('');
        };

        fillSelect('filter_level', levels); 
        fillSelect('filter_grade', grades); 
        fillSelect('filter_room', rooms);
    }

    function renderTable() {
        let fLevel = document.getElementById('filter_level').value;
        let fGrade = document.getElementById('filter_grade').value;
        let fRoom = document.getElementById('filter_room').value;
        let searchTxt = document.getElementById('search_text').value.toLowerCase().trim();

        let tbody = document.querySelector('#students_table tbody');

        // คัดกรองข้อมูล
        let filteredData = allStudents.filter(std => {
            let matchLevel = (fLevel === "" || std.parsedLevel === fLevel);
            let matchGrade = (fGrade === "" || std.parsedGrade === fGrade);
            let matchRoom  = (fRoom === "" || std.room == fRoom);
            
            if (!(matchLevel && matchGrade && matchRoom)) return false;
            
            if (searchTxt !== "") {
                let searchContext = `${std.student_id} ${std.temp_student_id} ${std.firstname} ${std.lastname}`.toLowerCase();
                return searchContext.includes(searchTxt);
            }
            return true;
        });

        if (filteredData.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" style="padding: 30px; color: red;">ไม่พบข้อมูลนักเรียนที่ค้นหา</td></tr>`;
            return;
        }

        // *** นี่คือเคล็ดลับความเร็วขั้นสุดยอด (Memory Buffer) ***
        // เราจะเก็บ HTML ไว้ใน Array ก่อน แล้วโยนลงจอแค่ 'ครั้งเดียว' จะทำให้ไม่ค้าง
        let htmlRows = [];
        
        filteredData.forEach(std => {
            let std_id = std.student_id ? std.student_id : (std.temp_student_id || '-');
            let fullname = `${std.prefix || ''}${std.firstname || ''} ${std.lastname || ''}`;
            
            htmlRows.push(`
                <tr>
                    <td><input type="checkbox" class="chk-student" value="${std.id}"></td>
                    <td>${std.parsedLevel}</td>
                    <td>${std.parsedGrade}</td>
                    <td>${std.room || '-'}</td>
                    <td>${std.class_number == 0 ? '-' : std.class_number}</td>
                    <td><b>${std_id}</b></td>
                    <td style="text-align: left;">${fullname}</td>
                    <td>
                        <button onclick="editStudent(${std.id}, '${std.student_id||''}', '${std.temp_student_id||''}', '${std.prefix||''}', '${std.firstname||''}', '${std.lastname||''}', '${std.grade_level||''}', '${std.room||''}', '${std.class_number||''}')" style="padding: 5px 8px; background: #f39c12; color: white; border: none; border-radius: 4px; cursor: pointer;"><i class="fas fa-edit"></i></button>
                        <button onclick="deleteStudent(${std.id})" style="padding: 5px 8px; background: #e74c3c; color: white; border: none; border-radius: 4px; cursor: pointer;"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `);
        });

        // สั่งเบราว์เซอร์วาดตารางลงจอ 1 ครั้ง (รวดเร็วมาก)
        tbody.innerHTML = htmlRows.join('');
    }

    function toggleSelectAll() {
        let isChecked = document.getElementById('selectAll').checked;
        document.querySelectorAll('.chk-student').forEach(chk => chk.checked = isChecked);
    }

    function deleteSelected() {
        let selected = [];
        document.querySelectorAll('.chk-student:checked').forEach(chk => selected.push(chk.value));

        if (selected.length === 0) {
            Swal.fire('แจ้งเตือน', 'กรุณาติ๊กถูกหน้านักเรียนที่ต้องการลบก่อนครับ', 'warning'); return;
        }

        Swal.fire({
            title: 'ยืนยันการลบข้อมูลที่เลือก?', text: `คุณกำลังจะลบข้อมูลนักเรียนจำนวน ${selected.length} คน!`, icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#e74c3c', confirmButtonText: 'ลบข้อมูล'
        }).then((result) => {
            if (result.isConfirmed) {
                let formData = new FormData();
                formData.append('ids', selected.join(','));
                fetch('api_students.php?action=delete_multiple', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(res => {
                        if(res.status === 'success') { Swal.fire('ลบแล้ว!', 'ลบข้อมูลที่เลือกเรียบร้อย', 'success'); loadStudents(); } 
                        else { Swal.fire('ผิดพลาด', res.message, 'error'); }
                    });
            }
        });
    }

    function deleteAll() {
        Swal.fire({
            title: 'อันตราย! ยืนยันลบทั้งหมด?', text: "ข้อมูลนักเรียนทั้งหมดในระบบจะหายไปและไม่สามารถกู้คืนได้ แน่ใจหรือไม่?", icon: 'error',
            showCancelButton: true, confirmButtonColor: '#c0392b', cancelButtonColor: '#95a5a6', confirmButtonText: 'ใช่, ลบทิ้งทั้งหมด!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('api_students.php?action=delete_all', { method: 'POST' })
                    .then(res => res.json())
                    .then(res => {
                        if(res.status === 'success') { Swal.fire('ล้างข้อมูลแล้ว!', 'ข้อมูลนักเรียนทั้งหมดถูกลบเรียบร้อย', 'success'); loadStudents(); } 
                        else { Swal.fire('ผิดพลาด', res.message, 'error'); }
                    });
            }
        });
    }

    function openModal() {
        document.getElementById('modal_title').innerText = 'เพิ่มนักเรียน';
        document.getElementById('student_id_pk').value = '';
        document.getElementById('std_level').value = ''; document.getElementById('std_grade_num').value = '';
        document.getElementById('std_room').value = ''; document.getElementById('std_number').value = '';
        document.getElementById('std_id_code').value = ''; document.getElementById('std_temp_id_code').value = '';
        document.getElementById('std_prefix').value = ''; document.getElementById('std_firstname').value = '';
        document.getElementById('std_lastname').value = '';
        document.getElementById('studentModal').style.display = 'flex';
    }

    function closeModal() { document.getElementById('studentModal').style.display = 'none'; }

    function editStudent(id, student_id, temp_student_id, prefix, firstname, lastname, grade_level, room, class_number) {
        document.getElementById('modal_title').innerText = 'แก้ไขข้อมูลนักเรียน';
        document.getElementById('student_id_pk').value = id;
        let parsed = parseGrade(grade_level);
        document.getElementById('std_level').value = parsed.level; document.getElementById('std_grade_num').value = parsed.grade;
        document.getElementById('std_room').value = room; document.getElementById('std_number').value = class_number;
        document.getElementById('std_id_code').value = student_id === '-' ? '' : student_id;
        document.getElementById('std_temp_id_code').value = temp_student_id === '-' ? '' : temp_student_id;
        document.getElementById('std_prefix').value = prefix; document.getElementById('std_firstname').value = firstname;
        document.getElementById('std_lastname').value = lastname;
        document.getElementById('studentModal').style.display = 'flex';
    }

    function saveStudent() {
        let std_id = document.getElementById('std_id_code').value.trim();
        let temp_id = document.getElementById('std_temp_id_code').value.trim();
        if(std_id === '' && temp_id === '') { Swal.fire('แจ้งเตือน', 'กรุณากรอก เลขประจำตัวนักเรียน หรือ เลขประจำตัวชั่วคราว', 'warning'); return; }
        
        let level = document.getElementById('std_level').value.trim();
        let gradeNum = document.getElementById('std_grade_num').value.trim();
        let combinedGrade = (level + " " + gradeNum).trim();

        let formData = new FormData();
        formData.append('id', document.getElementById('student_id_pk').value);
        formData.append('student_id', std_id); formData.append('temp_student_id', temp_id);
        formData.append('prefix', document.getElementById('std_prefix').value);
        formData.append('firstname', document.getElementById('std_firstname').value); formData.append('lastname', document.getElementById('std_lastname').value);
        formData.append('grade_level', combinedGrade); formData.append('room', document.getElementById('std_room').value);
        formData.append('class_number', document.getElementById('std_number').value);

        fetch('api_students.php?action=save', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if(res.status === 'success') { Swal.fire('สำเร็จ', 'บันทึกข้อมูลเรียบร้อย', 'success'); closeModal(); loadStudents(); } 
                else { Swal.fire('ผิดพลาด', res.message, 'error'); }
            });
    }

    function deleteStudent(id) {
        Swal.fire({
            title: 'ยืนยันการลบ?', text: "ข้อมูลนักเรียนคนนี้จะถูกลบออกจากระบบ!", icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#e74c3c', confirmButtonText: 'ลบข้อมูล'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`api_students.php?action=delete&id=${id}`)
                    .then(res => res.json())
                    .then(res => {
                        if(res.status === 'success') { Swal.fire('ลบแล้ว!', 'ข้อมูลถูกลบออกจากระบบ', 'success'); loadStudents(); }
                    });
            }
        });
    }
</script>
</body>
</html>