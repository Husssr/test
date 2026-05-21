<?php
session_start();
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'registrar') header("Location: registrar_dashboard.php");
    else if ($_SESSION['role'] == 'teacher') header("Location: teacher_dashboard.php");
    else if ($_SESSION['role'] == 'student') header("Location: student_dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>เข้าสู่ระบบ - ระบบงานทะเบียนภาคฤดูร้อน</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-gradient: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        }
        * { box-sizing: border-box; font-family: 'Sarabun', sans-serif; }
        body { 
            background: var(--bg-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .login-card {
            background: white;
            width: 100%;
            max-width: 420px;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            padding: 35px;
        }
        .header { text-align: center; margin-bottom: 30px; }
        .header img { width: 200px; margin-bottom: 15px; }
        .header h1 { font-size: 24px; margin: 0; color: #1e293b; font-weight: 600; }
        
        .tabs {
            display: flex;
            background: #f1f5f9;
            padding: 5px;
            border-radius: 14px;
            margin-bottom: 25px;
        }
        .tab-btn {
            flex: 1;
            padding: 12px;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 10px;
            font-weight: 600;
            color: #64748b;
            transition: 0.3s;
        }
        .tab-btn.active { background: white; color: var(--primary-color); box-shadow: 0 4px 10px rgba(0,0,0,0.05); }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; color: #475569; font-weight: 600; }
        
        .input-group { position: relative; }
        .input-group i.left-icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .input-group input {
            width: 100%;
            padding: 14px 14px 14px 48px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: 0.3s;
        }
        .input-group input:focus { border-color: var(--primary-color); outline: none; box-shadow: 0 0 0 4px rgba(37,99,235,0.1); }

        /* ปุ่มลูกตา */
        .eye-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            cursor: pointer;
            padding: 5px;
            transition: 0.2s;
        }
        .eye-icon:hover { color: var(--primary-color); }

        /* สไตล์ Checkbox */
        .options-group {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }
        .remember-me {
            display: flex;
            align-items: center;
            cursor: pointer;
            font-size: 14px;
            color: #64748b;
            user-select: none;
        }
        .remember-me input {
            margin-right: 8px;
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--primary-color);
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 12px rgba(37,99,235,0.2);
        }
        .btn-submit:hover { background: #1d4ed8; transform: translateY(-1px); }
    </style>
</head>
<body>

<div class="login-card">
    <div class="header">
        <img src="https://img1.pic.in.th/images/.0617b50735bc8180af.png" alt="Logo">
        <h1>เข้าสู่ระบบ</h1>
    </div>

    <div class="tabs">
        <button class="tab-btn active" onclick="switchTab('student', this)">นักเรียน</button>
        <button class="tab-btn" onclick="switchTab('staff', this)">ครู / เจ้าหน้าที่</button>
    </div>

    <div id="student_form">
        <div class="form-group">
            <label>รหัสประจำตัวนักเรียน</label>
            <div class="input-group">
                <i class="fas fa-id-card left-icon"></i>
                <input type="text" id="student_code" placeholder="กรอกเลขประจำตัว 5 หลัก" inputmode="numeric">
            </div>
        </div>
        <button class="btn-submit" onclick="handleLogin('student')">เข้าสู่ระบบนักเรียน</button>
    </div>

    <div id="staff_form" style="display: none;">
        <div class="form-group">
            <label>ชื่อผู้ใช้งาน</label>
            <div class="input-group">
                <i class="fas fa-user left-icon"></i>
                <input type="text" id="username" placeholder="ชื่อผู้ใช้งาน">
            </div>
        </div>
        <div class="form-group">
            <label>รหัสผ่าน</label>
            <div class="input-group">
                <i class="fas fa-lock left-icon"></i>
                <input type="password" id="password" placeholder="รหัสผ่าน">
                <i class="fas fa-eye eye-icon" id="togglePassword" onclick="togglePass()"></i>
            </div>
        </div>

        <div class="options-group">
            <label class="remember-me">
                <input type="checkbox" id="remember"> จดจำการเข้าสู่ระบบ
            </label>
        </div>

        <button class="btn-submit" onclick="handleLogin('staff')">เข้าสู่ระบบเจ้าหน้าที่</button>
    </div>
</div>

<script>
    // ฟังก์ชันเปิด-ปิดตา
    function togglePass() {
        const passInput = document.getElementById('password');
        const eyeIcon = document.getElementById('togglePassword');
        
        if (passInput.type === 'password') {
            passInput.type = 'text';
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        } else {
            passInput.type = 'password';
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        }
    }

    function switchTab(type, btn) {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('student_form').style.display = type === 'student' ? 'block' : 'none';
        document.getElementById('staff_form').style.display = type === 'staff' ? 'block' : 'none';
    }

    async function handleLogin(type) {
        const formData = new FormData();
        formData.append('login_type', type);

        if (type === 'student') {
            const code = document.getElementById('student_code').value;
            if (!code) return Swal.fire('แจ้งเตือน', 'กรุณากรอกรหัสประจำตัว', 'warning');
            formData.append('student_code', code);
        } else {
            const user = document.getElementById('username').value;
            const pass = document.getElementById('password').value;
            const remember = document.getElementById('remember').checked ? '1' : '0';
            if (!user || !pass) return Swal.fire('แจ้งเตือน', 'กรุณากรอกข้อมูลให้ครบถ้วน', 'warning');
            formData.append('username', user);
            formData.append('password', pass);
            formData.append('remember', remember);
        }

        Swal.fire({ title: 'กำลังตรวจสอบ...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

        try {
            const response = await fetch('login_action.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status === 'success') {
                Swal.fire({ icon: 'success', title: 'สำเร็จ', showConfirmButton: false, timer: 800 })
                    .then(() => window.location.href = result.redirect);
            } else {
                Swal.fire('ข้อผิดพลาด', result.message, 'error');
            }
        } catch (error) {
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
        }
    }
</script>

</body>
</html>