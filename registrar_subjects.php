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
    <title>จัดการวิชา/ห้องเรียน</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* จัดโครงสร้างหลัก */
        body { display: flex; flex-direction: row; align-items: stretch; margin: 0; background-color: var(--color-background, #FFEAD3); min-height: 100vh;}
        
        /* Sidebar */
        .sidebar { width: 250px; background-color: var(--color-primary, #9E3B3B); color: var(--color-white, #fff); padding: 20px; box-sizing: border-box; flex-shrink: 0; }
        .sidebar h3 { text-align: center; margin-bottom: 30px; }
        .menu-item { display: block; padding: 12px 15px; color: var(--color-white, #fff); text-decoration: none; margin-bottom: 10px; border-radius: 6px; transition: 0.3s; font-family: 'Sarabun', sans-serif;}
        .menu-item:hover, .menu-item.active { background-color: var(--color-secondary, #D25353); }
        
        /* Main Content */
        .main-content { flex: 1; padding: 30px; box-sizing: border-box; overflow-y: auto; width: 100%;}
        .content-box { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); min-height: 80vh; }
        
        /* Tabs */
        .tab-container { display: flex; gap: 10px; margin-bottom: 25px; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px; overflow-x: auto; white-space: nowrap;}
        .tab-btn { background: #f9f9f9; border: 1px solid #ddd; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-family: 'Sarabun', sans-serif; font-size: 16px; color: #555; transition: 0.3s;}
        .tab-btn.active { background: var(--color-primary, #9E3B3B); color: white; border-color: var(--color-primary, #9E3B3B); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* Forms */
        .form-row { display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap; align-items: flex-end; background: #fafafa; padding: 20px; border-radius: 10px; border: 1px solid #eee;}
        .form-group { flex: 1; min-width: 200px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; color: var(--color-text, #333); font-weight: bold;}
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-family: 'Sarabun', sans-serif;}
        .form-group input:focus, .form-group select:focus { border-color: var(--color-primary, #9E3B3B); outline: none; }
        
        /* Buttons */
        .btn-primary { background-color: var(--color-primary, #9E3B3B); color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 15px; font-family: 'Sarabun', sans-serif; transition: 0.3s; height: 42px;}
        .btn-primary:hover { opacity: 0.9; }
        .btn-sm { padding: 6px 12px; font-size: 13px; border-radius: 4px; border: none; cursor: pointer; color: white;}
        .btn-delete { background-color: #e74c3c; }

        /* Tables & Responsive Wrapper */
        .table-responsive { width: 100%; overflow-x: auto; background: #fff; border-radius: 8px; margin-top: 15px; border: 1px solid #eee;}
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 15px;}
        th { background-color: var(--color-secondary, #D25353); color: var(--color-white, #fff); white-space: nowrap;}
        tr:hover { background-color: #fcfcfc; }
        
        /* Responsive */
        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; padding: 15px; text-align: center; }
            .sidebar h3 { margin-bottom: 15px; }
            .menu-item { display: inline-block; padding: 8px 12px; margin: 2px; font-size: 14px; }
            .main-content { padding: 15px; }
            .form-row { flex-direction: column; align-items: stretch; padding: 15px;}
            .form-group { width: 100%; min-width: 100%; flex: none; }
            .btn-primary { width: 100%; margin-top: 10px; }
            .tab-btn { padding: 10px 15px; font-size: 14px; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>งานทะเบียน</h3>
    <a href="registrar_dashboard.php" class="menu-item"><i class="fas fa-user-graduate"></i> จัดการนักเรียน</a>
    <a href="registrar_subjects.php" class="menu-item active"><i class="fas fa-book"></i> จัดการวิชาห้องเรียน</a>
    <a href="registrar_teachers.php" class="menu-item"><i class="fas fa-chalkboard-teacher"></i> จัดการครูผู้สอน</a>
    
    <a href="logout.php" class="menu-item" style="background-color: #333; margin-top: 20px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
</div>

<div class="main-content">
    <div class="content-box">
        <h2 style="color: var(--color-primary, #9E3B3B); margin-top: 0; border-left: 4px solid var(--color-primary, #9E3B3B); padding-left: 10px;">จัดการวิชาและมอบหมายงาน</h2>
        
        <div class="tab-container">
            <button class="tab-btn active" onclick="switchTab('subjects', 0)"><i class="fas fa-book"></i> 1. จัดการรายวิชา</button>
            <button class="tab-btn" onclick="switchTab('assign', 1)"><i class="fas fa-chalkboard-teacher"></i> 2. มอบหมายครูผู้สอน</button>
            <button class="tab-btn" onclick="switchTab('homeroom', 2)"><i class="fas fa-user-tie"></i> 3. เพิ่มครูประจำชั้น</button>
        </div>

        <div id="tab_subjects" class="tab-content active">
            <div class="form-row">
                <div class="form-group">
                    <label>รหัสวิชา</label>
                    <input type="text" id="subj_code" placeholder="เช่น ว31101">
                </div>
                <div class="form-group">
                    <label>ชื่อวิชา</label>
                    <input type="text" id="subj_name" placeholder="เช่น วิทยาศาสตร์พื้นฐาน">
                </div>
                <div class="form-group">
                    <label>คะแนนเต็ม</label>
                    <input type="number" id="subj_max" value="100">
                </div>
                <div class="form-group" style="flex: 0 0 auto;">
                    <button class="btn-primary" onclick="saveSubject()"><i class="fas fa-plus"></i> เพิ่มรายวิชา</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>รหัสวิชา</th><th>ชื่อวิชา</th><th>คะแนนเต็ม</th><th>จัดการ</th></tr>
                    </thead>
                    <tbody id="subject_list"></tbody>
                </table>
            </div>
        </div>

        <div id="tab_assign" class="tab-content">
            <div class="form-row">
                <div class="form-group">
                    <label>ครูผู้สอน</label>
                    <select id="assign_teacher"></select>
                </div>
                <div class="form-group">
                    <label>รายวิชา</label>
                    <select id="assign_subject"></select>
                </div>
                <div class="form-group">
                    <label>ระดับชั้น</label>
                    <select id="assign_grade" onchange="loadRooms()"></select>
                </div>
                <div class="form-group">
                    <label>ห้องเรียน</label>
                    <select id="assign_room">
                        <option value="">-- เลือกระดับชั้นก่อน --</option>
                    </select>
                </div>
                <div class="form-group" style="flex: 0 0 auto;">
                    <button class="btn-primary" onclick="saveAssignment()"><i class="fas fa-tasks"></i> มอบหมายงาน</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>ครูผู้สอน</th><th>วิชา</th><th>ระดับชั้น</th><th>ห้อง</th><th>จัดการ</th></tr>
                    </thead>
                    <tbody id="assignment_list"></tbody>
                </table>
            </div>
        </div>

        <div id="tab_homeroom" class="tab-content">
            <div class="form-row">
                <div class="form-group">
                    <label>ระดับชั้น</label>
                    <select id="hr_grade" onchange="loadHrRooms()">
                        <option value="">-- เลือกระดับชั้น --</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>ห้องเรียน</label>
                    <select id="hr_room">
                        <option value="">-- เลือกระดับชั้นก่อน --</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>เลือกครูประจำชั้น</label>
                    <select id="hr_teacher">
                        <option value="">-- เลือกครู --</option>
                    </select>
                </div>
                <div class="form-group" style="flex: 0 0 auto;">
                    <button class="btn-primary" onclick="saveHomeroom()"><i class="fas fa-save"></i> บันทึกครู</button>
                </div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ระดับชั้น</th>
                            <th>ห้อง</th>
                            <th>ชื่อครูประจำชั้น</th>
                            <th width="100">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="homeroom_table_body">
                        </tbody>
                </table>
            </div>
        </div>

    </div> </div> <script>
    document.addEventListener("DOMContentLoaded", () => {
        loadSubjects();
        loadFormData();
        loadAssignments();
        loadHomerooms(); 
    });

    function switchTab(tabId, btnIndex) {
        document.querySelectorAll('.tab-content').forEach(tab => tab.style.display = 'none');
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        
        document.getElementById('tab_' + tabId).style.display = 'block';
        document.querySelectorAll('.tab-btn')[btnIndex].classList.add('active');
        
        if(tabId === 'assign') {
            loadAssignments();
        } else if(tabId === 'homeroom') {
            loadHomerooms();
        }
    }

    // --- ส่วนที่ 1: จัดการรายวิชา ---
    function loadSubjects() {
        fetch('api_subjects.php?action=fetch_subjects')
            .then(res => res.text())
            .then(data => { document.getElementById('subject_list').innerHTML = data; })
            .catch(err => console.error(err));
    }

    function saveSubject() {
        const code = document.getElementById('subj_code').value.trim();
        const name = document.getElementById('subj_name').value.trim();
        const max = document.getElementById('subj_max').value;

        if(!code || !name) { Swal.fire('แจ้งเตือน', 'กรุณากรอกรหัสและชื่อวิชา', 'warning'); return; }

        Swal.showLoading();
        let formData = new FormData();
        formData.append('code', code);
        formData.append('name', name);
        formData.append('max_score', max);

        fetch('api_subjects.php?action=save_subject', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(result => {
                if(result.status === 'success') {
                    Swal.fire('สำเร็จ', 'บันทึกรายวิชาแล้ว', 'success');
                    document.getElementById('subj_code').value = '';
                    document.getElementById('subj_name').value = '';
                    loadSubjects();
                }
            });
    }

    function deleteSubject(id) {
        Swal.fire({ title: 'ยืนยันการลบ?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e74c3c' })
        .then((result) => {
            if(result.isConfirmed) {
                fetch('api_subjects.php?action=delete_subject&id=' + id)
                .then(res => res.json())
                .then(res => { if(res.status==='success') { loadSubjects(); loadFormData(); } });
            }
        });
    }

    // --- ส่วนที่ 2 & 3: การโหลดข้อมูล Dropdown ---
    function loadFormData() {
        fetch('api_subjects.php?action=fetch_form_data')
            .then(res => res.json())
            .then(data => {
                let teacherOpts = '<option value="">-- เลือกครู --</option>';
                data.teachers.forEach(t => { teacherOpts += `<option value="${t.id}">${t.name}</option>`; });
                document.getElementById('assign_teacher').innerHTML = teacherOpts;
                document.getElementById('hr_teacher').innerHTML = teacherOpts;

                let subjectOpts = '<option value="">-- เลือกวิชา --</option>';
                data.subjects.forEach(s => { subjectOpts += `<option value="${s.id}">${s.subject_code} - ${s.subject_name}</option>`; });
                document.getElementById('assign_subject').innerHTML = subjectOpts;

                let gradeOpts = '<option value="">-- เลือกระดับชั้น --</option>';
                data.grades.forEach(g => { gradeOpts += `<option value="${g.grade_level}">${g.grade_level}</option>`; });
                document.getElementById('assign_grade').innerHTML = gradeOpts;
                document.getElementById('hr_grade').innerHTML = gradeOpts;
            });
    }

    function loadRooms() {
        const grade = document.getElementById('assign_grade').value;
        if(!grade) { document.getElementById('assign_room').innerHTML = '<option value="">-- เลือกระดับชั้นก่อน --</option>'; return; }

        fetch('api_subjects.php?action=fetch_rooms&grade=' + encodeURIComponent(grade))
            .then(res => res.json())
            .then(data => {
                let roomOpts = '<option value="">-- เลือกห้อง --</option>';
                data.rooms.forEach(r => { roomOpts += `<option value="${r.room}">${r.room}</option>`; });
                document.getElementById('assign_room').innerHTML = roomOpts;
            });
    }

    function loadHrRooms() {
        const grade = document.getElementById('hr_grade').value;
        if(!grade) { document.getElementById('hr_room').innerHTML = '<option value="">-- เลือกระดับชั้นก่อน --</option>'; return; }

        fetch('api_subjects.php?action=fetch_rooms&grade=' + encodeURIComponent(grade))
            .then(res => res.json())
            .then(data => {
                let roomOpts = '<option value="">-- เลือกห้อง --</option>';
                data.rooms.forEach(r => { roomOpts += `<option value="${r.room}">${r.room}</option>`; });
                document.getElementById('hr_room').innerHTML = roomOpts;
            });
    }

    // --- ฟังก์ชันมอบหมายการสอน ---
    function loadAssignments() {
        fetch('api_subjects.php?action=fetch_assignments')
            .then(res => res.text())
            .then(data => { document.getElementById('assignment_list').innerHTML = data; });
    }

    function saveAssignment() {
        const teacher_id = document.getElementById('assign_teacher').value;
        const subject_id = document.getElementById('assign_subject').value;
        const grade = document.getElementById('assign_grade').value;
        const room = document.getElementById('assign_room').value;

        if(!teacher_id || !subject_id || !grade || !room) {
            Swal.fire('แจ้งเตือน', 'กรุณาเลือกข้อมูลให้ครบถ้วน', 'warning'); return;
        }

        Swal.showLoading();
        let formData = new FormData();
        formData.append('teacher_id', teacher_id);
        formData.append('subject_id', subject_id);
        formData.append('grade_level', grade);
        formData.append('room', room);

        fetch('api_subjects.php?action=save_assignment', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(result => {
                if(result.status === 'success') {
                    Swal.fire('สำเร็จ', 'มอบหมายการสอนเรียบร้อย', 'success');
                    loadAssignments();
                } else {
                    Swal.fire('ข้อผิดพลาด', result.message, 'error');
                }
            });
    }

    function deleteAssignment(id) {
        Swal.fire({ title: 'ยกเลิกการมอบหมาย?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e74c3c' })
        .then((result) => {
            if(result.isConfirmed) {
                fetch('api_subjects.php?action=delete_assignment&id=' + id)
                .then(res => res.json())
                .then(res => { if(res.status==='success') loadAssignments(); });
            }
        });
    }

    // --- ส่วนที่ 3: ระบบจัดการครูประจำชั้น ---
    function loadHomerooms() {
        fetch('api_subjects.php?action=fetch_homeroom')
            .then(res => res.text())
            .then(html => {
                document.getElementById('homeroom_table_body').innerHTML = html;
            });
    }

    function saveHomeroom() {
        const grade = document.getElementById('hr_grade').value;
        const room = document.getElementById('hr_room').value;
        const teacher_id = document.getElementById('hr_teacher').value;

        if(!grade || !room || !teacher_id) {
            Swal.fire('แจ้งเตือน', 'กรุณาเลือกระดับชั้น ห้อง และครูประจำชั้นให้ครบถ้วน', 'warning'); return;
        }

        Swal.showLoading();
        let formData = new FormData();
        formData.append('grade_level', grade);
        formData.append('room', room);
        formData.append('teacher_id', teacher_id);

        fetch('api_subjects.php?action=save_homeroom', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(result => {
                if(result.status === 'success') {
                    Swal.fire('สำเร็จ', 'กำหนดครูประจำชั้นเรียบร้อย', 'success');
                    document.getElementById('hr_room').value = '';
                    document.getElementById('hr_teacher').value = '';
                    loadHomerooms();
                } else {
                    Swal.fire('ข้อผิดพลาด', result.message, 'error');
                }
            });
    }

    function deleteHomeroom(id) {
        Swal.fire({
            title: 'ยกเลิกครูประจำชั้น?',
            text: "ยืนยันการยกเลิกครูประจำชั้นห้องนี้ใช่หรือไม่?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74c3c',
            confirmButtonText: 'ยกเลิกการกำหนด',
            cancelButtonText: 'ปิด'
        }).then((result) => {
            if(result.isConfirmed) {
                fetch('api_subjects.php?action=delete_homeroom&id=' + id)
                    .then(res => res.json())
                    .then(result => {
                        if(result.status === 'success') {
                            Swal.fire('ลบแล้ว!', 'ยกเลิกข้อมูลเรียบร้อย', 'success');
                            loadHomerooms();
                        } else {
                            Swal.fire('ข้อผิดพลาด', result.message, 'error');
                        }
                    });
            }
        });
    }
</script>

</body>
</html>