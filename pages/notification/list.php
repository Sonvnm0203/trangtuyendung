<?php
$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];
$where_clause = "";
$binds = [];

// Xây dựng truy vấn SQL với điều kiện lọc theo vai trò
$sql = "SELECT n.notification_id, n.title, n.content, n.created_at, u.full_name
            FROM notifications n
            JOIN users u ON n.user_id = u.user_id "; 

if ($role_id != 1) {
    // Nếu KHÔNG phải Admin, chỉ xem thông báo của chính mình
    $where_clause = "WHERE n.user_id = :uid";
    $binds[':uid'] = $user_id;
}
// Admin (Role 1) xem toàn bộ

$sql .= $where_clause . " ORDER BY n.created_at DESC";

$db->query($sql);

foreach ($binds as $key => $val) {
    $db->bind($key, $val);
}

$notifications = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Danh sách Thông báo</h3>

    <?php if ($role_id == 1): ?>
      <a href="index.php?page=notification-add" class="btn btn-primary mb-3">
        <i class="fas fa-plus"></i> Thêm Thông báo
      </a>
    <?php endif; ?>

    <table class="table table-bordered table-hover mt-3">
      <thead class="thead-dark">
        <tr>
          <th>ID</th>
          <th>Người nhận</th>
          <th>Tiêu đề</th>
          <th>Nội dung</th>
          <th>Thời gian</th>
          <?php if ($role_id == 1): ?>
            <th>Hành động</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($notifications)): ?>
          <?php foreach ($notifications as $n): ?>
            <tr>
              <td><?php echo $n['notification_id']; ?></td>
              <td><?php echo htmlspecialchars($n['full_name']); ?></td>
              <td><?php echo htmlspecialchars($n['title']); ?></td>
              <td><?php echo nl2br(htmlspecialchars($n['content'])); ?></td>
              <td><?php echo $n['created_at']; ?></td>
              <?php if ($role_id == 1): ?>
                <td>
                  <a href="index.php?page=notification-delete&id=<?php echo $n['notification_id']; ?>" 
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Bạn có chắc muốn xóa thông báo này?');">
                    <i class="fas fa-trash"></i> Xóa
                  </a>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="<?php echo ($role_id == 1 ? 6 : 5); ?>" class="text-center">Chưa có thông báo nào.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>