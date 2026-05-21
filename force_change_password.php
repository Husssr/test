<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>บังคับเปลี่ยนรหัสผ่าน</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body style="background:#FFEAD3; display:flex; justify-content:center; align-items:center; height:100vh;">
    <div style="background:white; padding:40px; border-radius:15px; box-shadow:0 10px 25px rgba(0,0,0,0.1); width:400px;">
        <h2 style="text-align:center; color:#9E3B3B;">เปลี่ยนรหัสผ่านใหม่</h2>
        <p style="text-align:center; color:#666;">เพื่อความปลอดภัย กรุณาตั้งรหัสผ่านใหม่ก่อนเข้าใช้งานระบบ</p>
        
        <input type="password" id="new_pass" class="input-blank" placeholder="รหัสผ่านใหม่" style="margin-bottom:15px; width:100%;">
        <input type="password" id="confirm_pass" class="input-blank" placeholder="ยืนยันรหัสผ่านใหม่" style="margin-bottom:20px; width:100%;">
        
        <button onclick="saveNewPassword()" class="btn-primary" style="width:100%; padding:12px;">ยืนยันการเปลี่ยนรหัสผ่าน</button>
    </div>

<script>
function saveNewPassword() {
    const p1 = document.getElementById('new_pass').value;
    const p2 = document.getElementById('confirm_pass').value;

    if(!p1 || p1.length < 4) {
        return Swal.fire('ผิดพลาด', 'รหัสผ่านต้องมีอย่างน้อย 4 ตัวอักษร', 'error');
    }
    if(p1 !== p2) {
        return Swal.fire('ผิดพลาด', 'รหัสผ่านไม่ตรงกัน', 'error');
    }

    let fd = new FormData();
    fd.append('password', p1);

    fetch('api_change_password.php', { method:'POST', body:fd })
    .then(res => res.json())
    .then(res => {
        if(res.status === 'success') {
            Swal.fire('สำเร็จ', 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว', 'success')
            .then(() => window.location.href = 'teacher_dashboard.php');
        }
    });
}
</script>
</body>
</html>