<?php
// File: pages/jobreviews/delete.php

// Chỉ cho phép Admin (role_id = 1) xóa jobreview
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xóa đánh giá công việc.</div>";
    exit;
}

// Lấy ID review từ URL
$review_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($review_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID đánh giá cần xóa.</div>";
    exit;
}

// Kiểm tra jobreview có tồn tại không
$db->query("SELECT review_id FROM jobreviews WHERE review_id = :rid");
$db->bind(':rid', $review_id);
$review = $db->single();

if (!$review) {
    echo "<div class='alert alert-danger'>Không tìm thấy đánh giá công việc.</div>";
    exit;
}

// Thực hiện xóa
$db->query("DELETE FROM jobreviews WHERE review_id = :rid");
$db->bind(':rid', $review_id);

if ($db->execute()) {
    echo "<div class='alert alert-success'>Xóa đánh giá thành công!</div>";
    echo "<meta http-equiv='refresh' content='1;url=index.php?page=jobreviews-list'>";
    exit;
} else {
    echo "<div class='alert alert-danger'>Có lỗi xảy ra khi xóa đánh giá.</div>";
}
?>
