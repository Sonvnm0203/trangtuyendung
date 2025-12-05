<?php

// Chỉ cho phép Admin (role_id = 1) duyệt công ty
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền duyệt công ty.</div>";
    exit;
}

$company_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($company_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID công ty cần duyệt.</div>";
    exit;
}

// Kiểm tra công ty có tồn tại không
$db->query("SELECT company_id, approval_status FROM companies WHERE company_id = :cid");
$db->bind(':cid', $company_id);
$company = $db->single();

if (!$company) {
    echo "<div class='alert alert-danger'>Không tìm thấy công ty.</div>";
    exit;
}

// Nếu đã duyệt rồi thì thông báo
if ($company['approval_status'] == 1) {
    echo "<div class='alert alert-info'>Công ty này đã được duyệt trước đó.</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=company-list'>";
    exit;
}

// Thực hiện duyệt
$db->query("UPDATE companies SET approval_status = 1 WHERE company_id = :cid");
$db->bind(':cid', $company_id);

if ($db->execute()) {
    echo "<div class='alert alert-success'>Duyệt công ty thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=company-list'>";
    exit;
} else {
    echo "<div class='alert alert-danger'>Có lỗi xảy ra khi duyệt công ty.</div>";
}
?>
