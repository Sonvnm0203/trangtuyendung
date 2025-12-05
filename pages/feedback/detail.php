<?php
$feedback_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$db->query("SELECT f.feedback_id, f.rating, f.comment, f.anonymous,
                   c.company_name, u.full_name
            FROM feedback f
            JOIN companies c ON f.company_id = c.company_id
            JOIN users u ON f.user_id = u.user_id
            WHERE f.feedback_id = :id");
$db->bind(':id', $feedback_id);
$feedback = $db->single();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Chi tiết Feedback</h3>

    <?php if (!empty($feedback)): ?>
      <div class="card mt-3">
        <div class="card-header bg-info text-white">
          Feedback #<?php echo $feedback['feedback_id']; ?>
        </div>
        <div class="card-body">
          <p><strong>Công ty:</strong> <?php echo htmlspecialchars($feedback['company_name']); ?></p>
          <p><strong>Người gửi:</strong> <?php echo $feedback['anonymous'] ? '<em>Ẩn danh</em>' : htmlspecialchars($feedback['full_name']); ?></p>
          <p><strong>Đánh giá:</strong> <span class="text-warning"><?php echo str_repeat("⭐", intval($feedback['rating'])); ?></span></p>
          <p><strong>Bình luận:</strong><br><?php echo nl2br(htmlspecialchars($feedback['comment'])); ?></p>
        </div>
        <div class="card-footer">
          <a href="index.php?page=feedback-list" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Quay lại danh sách
          </a>
          <?php if ($_SESSION['role_id'] == 1): ?>
            <a href="index.php?page=feedback-delete&id=<?php echo $feedback['feedback_id']; ?>" class="btn btn-danger"
               onclick="return confirm('Bạn có chắc muốn xóa feedback này?');">
              <i class="fas fa-trash"></i> Xóa
            </a>
          <?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="alert alert-warning mt-3">Không tìm thấy feedback bạn yêu cầu.</div>
    <?php endif; ?>
  </div>
</section>
