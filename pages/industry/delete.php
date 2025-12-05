<?php
// Kiểm tra quyền truy cập: Chỉ cho phép Admin (role_id = 1)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa ngành nghề.</div>";
    exit;
}

// Lấy id ngành nghề từ URL
$industry_id = $_GET['id'] ?? null;

if (!$industry_id) {
    echo "<div class='alert alert-danger'>Không tìm thấy ngành nghề cần xóa!</div>";
    exit;
}

// Kiểm tra ngành nghề có tồn tại không
$db->query("SELECT * FROM industry WHERE industry_id = :id");
$db->bind(':id', $industry_id);
$industry = $db->single();

if (!$industry) {
    echo "<div class='alert alert-danger'>Ngành nghề không tồn tại!</div>";
    exit;
}

// Bắt đầu Transaction để xử lý các bảng liên quan
$db->beginTransaction();

try {
    // 1. Cập nhật các Jobs đang dùng ngành nghề này về NULL (hoặc một giá trị mặc định)
    // Giả định bảng Jobs có cột industry_id
    $db->query("UPDATE jobs SET industry_id = NULL WHERE industry_id = :id");
    $db->bind(':id', $industry_id);
    $db->execute();

    // 2. Xóa ngành nghề chính
    $db->query("DELETE FROM industry WHERE industry_id = :id");
    $db->bind(':id', $industry_id);
    $db->execute();
    
    $db->commit();
    // Sau khi xóa xong, quay về danh sách
    header("Location: index.php?page=industry-list");
    exit;

} catch (Exception $e) {
    $db->rollBack();
    // Thông báo lỗi và log lại
    echo "<div class='alert alert-danger'>Lỗi hệ thống khi xóa ngành nghề và các Job liên quan. Vui lòng kiểm tra log.</div>";
    // Tùy chọn: Log $e->getMessage()
    exit;
}
?>