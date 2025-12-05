<?php
// File: pages/jobreviews/detail.php

$review_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($review_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID đánh giá cần xem.</div>";
    exit;
}

// Lấy thông tin jobreview, JOIN thêm company để kiểm tra quyền
$db->query("SELECT r.*, j.title AS job_title, j.company_id, u.full_name
            FROM jobreviews r
            JOIN jobs j ON r.job_id = j.job_id
            JOIN users u ON r.user_id = u.user_id
            WHERE r.review_id = :rid");
$db->bind(':rid', $review_id);
$review = $db->single();

if (!$review) {
    echo "<div class='alert alert-danger'>Không tìm thấy đánh giá công việc.</div>";
    exit;
}

// Kiểm tra quyền truy cập
$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

if ($role_id == 2) {
    // Employer phải có company_id khớp với job.company_id
    if (!isset($_SESSION['company_id']) || $review['company_id'] != $_SESSION['company_id']) {
        echo "<div class='alert alert-danger'>Bạn không có quyền xem đánh giá này.</div>";
        exit;
    }
}
// Candidate (Role 3) được xem đánh giá của người khác. Admin (Role 1) xem tất cả.
?>

<section class="content">
  <div class="container-fluid">
    <h3>Chi tiết đánh giá công việc</h3>

    <div class="card mt-3">
      <div class="card-header bg-primary text-white">
        <h4><?php echo htmlspecialchars($review['job_title']); ?></h4>
      </div>
      <div class="card-body">
        <p><strong>Người đánh giá:</strong> <?php echo htmlspecialchars($review['full_name']); ?></p>
        <p><strong>Điểm đánh giá:</strong>
          <span class="text-warning"><?php echo str_repeat("⭐", intval($review['rating'])); ?></span>
        </p>
        <p><strong>Nội dung:</strong></p>
        <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
        <p><strong>Ngày gửi:</strong> <?php echo date('d/m/Y', strtotime($review['created_at'])); ?></p>
      </div>
    </div>

    <a href="index.php?page=jobreviews-list" class="btn btn-secondary mt-3">
      <i class="fas fa-arrow-left"></i> Quay lại danh sách
    </a>
    
    <?php if ($role_id == 1): ?>
        <a href="index.php?page=jobreviews-delete&id=<?php echo $review['review_id']; ?>" 
            class="btn btn-danger mt-3"
            onclick="return confirm('Bạn có chắc muốn xóa đánh giá này?');">
            <i class="fas fa-trash"></i> Xóa
        </a>
    <?php endif; ?>
  </div>
</section>