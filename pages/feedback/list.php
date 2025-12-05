<?php
$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Xây dựng truy vấn SQL với điều kiện lọc theo vai trò
$sql = "SELECT f.feedback_id, f.rating, f.comment, f.anonymous,
                c.company_name, u.full_name, c.user_id AS company_owner_id
        FROM feedback f
        JOIN companies c ON f.company_id = c.company_id
        JOIN users u ON f.user_id = u.user_id ";

$where = "";
$binds = [];

// Nếu là Employer (Role 2): chỉ xem feedback của công ty mình quản lý
if ($role_id == 2) {
    // Giả định rằng cột company.user_id là user_id của Employer quản lý công ty đó
    $where = "WHERE c.user_id = :uid";
    $binds[':uid'] = $user_id;
}
// Admin (Role 1) và Candidate (Role 3) xem toàn bộ

$sql .= $where . " ORDER BY f.feedback_id DESC";

$db->query($sql);

foreach ($binds as $key => $val) {
    $db->bind($key, $val);
}

$feedbacks = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Danh sách Feedback về công ty</h3>
    
    <?php if ($role_id == 2): ?>
        <div class="alert alert-info">
            Bạn đang xem phản hồi chỉ dành cho các công ty bạn quản lý.
        </div>
    <?php endif; ?>

    <table class="table table-bordered table-hover mt-3">
      <thead class="thead-dark">
        <tr>
          <th>ID</th>
          <th>Công ty</th>
          <th>Người gửi</th>
          <th>Đánh giá</th>
          <th>Bình luận</th>
          <th>Hành động</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($feedbacks)): ?>
          <?php foreach ($feedbacks as $fb): ?>
            <tr>
              <td><?php echo $fb['feedback_id']; ?></td>
              <td><?php echo htmlspecialchars($fb['company_name']); ?></td>
              <td><?php echo $fb['anonymous'] ? '<em>Ẩn danh</em>' : htmlspecialchars($fb['full_name']); ?></td>
              <td><span class="text-warning"><?php echo str_repeat("⭐", intval($fb['rating'])); ?></span></td>
              <td><?php echo nl2br(htmlspecialchars($fb['comment'])); ?></td>
              <td>
                <a href="index.php?page=feedback-detail&id=<?php echo $fb['feedback_id']; ?>" class="btn btn-info btn-sm">
                  <i class="fas fa-eye"></i> Xem
                </a>
                <?php if ($role_id == 1): ?>
                  <a href="index.php?page=feedback-delete&id=<?php echo $fb['feedback_id']; ?>" class="btn btn-danger btn-sm"
                     onclick="return confirm('Bạn có chắc muốn xóa feedback này?');">
                    <i class="fas fa-trash"></i> Xóa
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center">Chưa có feedback nào.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($role_id == 3): ?>
      <a href="index.php?page=feedback-add" class="btn btn-success mt-3">
        <i class="fas fa-plus"></i> Thêm Feedback
      </a>
    <?php endif; ?>
  </div>
</section>