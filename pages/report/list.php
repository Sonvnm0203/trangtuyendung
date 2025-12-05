<?php
$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];
$where_clause = "";
$binds = [];

// Nếu là Admin thì tạo báo cáo thống kê trong ngày
$daily_stats = [];
if ($role_id == 1) {
    // Đếm số thông báo trong ngày
    $db->query("SELECT COUNT(*) AS total_notifications 
                FROM notifications 
                WHERE DATE(created_at) = CURDATE()");
    $daily_stats['notifications'] = $db->single()['total_notifications'];

    // Đếm số đơn ứng cử trong ngày (dùng submitted_at)
    $db->query("SELECT COUNT(*) AS total_applications 
                FROM applications 
                WHERE DATE(submitted_at) = CURDATE()");
    $daily_stats['applications'] = $db->single()['total_applications'];
}

// Xây dựng truy vấn SQL
$sql = "SELECT r.report_id, r.report_type, r.content, r.created_at, 
                u.full_name AS user_name, c.company_name
        FROM reports r
        LEFT JOIN users u ON r.user_id = u.user_id
        LEFT JOIN companies c ON r.target_company_id = c.company_id ";

if ($role_id == 2) {
    // Nếu là Employer (Role 2): chỉ xem báo cáo liên quan đến công ty của họ
    if (isset($_SESSION['company_id'])) {
        $where_clause = "WHERE r.target_company_id = :cid";
        $binds[':cid'] = $_SESSION['company_id'];
    } else {
        // Nếu Employer chưa có company_id, không hiển thị gì
        $where_clause = "WHERE 1 = 0"; 
    }
}
// Admin (Role 1) xem toàn bộ

$sql .= $where_clause . " ORDER BY r.created_at DESC";

$db->query($sql);

foreach ($binds as $key => $val) {
    $db->bind($key, $val);
}

$reports = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Danh sách Báo cáo</h3>

    <?php if ($role_id == 1 && !empty($daily_stats)): ?>
      <div class="alert alert-info">
        <strong>Báo cáo hôm nay:</strong><br>
        - Thông báo: <?php echo $daily_stats['notifications']; ?><br>
        - Đơn ứng cử mới: <?php echo $daily_stats['applications']; ?>
      </div>
    <?php endif; ?>

    <?php if ($role_id == 1): ?>
      <a href="index.php?page=report-add" class="btn btn-primary mb-3">
        <i class="fas fa-plus"></i> Thêm Báo cáo
      </a>
    <?php elseif ($role_id == 2 && !isset($_SESSION['company_id'])): ?>
        <div class="alert alert-info">
            Bạn chưa thể xem báo cáo vì tài khoản Employer của bạn chưa được gán với công ty nào.
        </div>
    <?php endif; ?>

    <table class="table table-bordered table-hover mt-3">
      <thead class="thead-dark">
        <tr>
          <th>ID</th>
          <th>Loại báo cáo</th>
          <th>Nội dung</th>
          <th>Người tạo</th>
          <th>Công ty liên quan</th>
          <th>Thời gian</th>
          <?php if ($role_id == 1): ?>
            <th>Hành động</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($reports)): ?>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td><?php echo $r['report_id']; ?></td>
              <td><?php echo htmlspecialchars($r['report_type']); ?></td>
              <td><?php echo nl2br(htmlspecialchars($r['content'])); ?></td>
              <td><?php echo htmlspecialchars($r['user_name'] ?? 'N/A'); ?></td>
              <td><?php echo htmlspecialchars($r['company_name'] ?? 'N/A'); ?></td>
              <td><?php echo $r['created_at']; ?></td>
              <?php if ($role_id == 1): ?>
                <td>
                  <a href="index.php?page=report-delete&id=<?php echo $r['report_id']; ?>" 
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Bạn có chắc muốn xóa báo cáo này?');">
                    <i class="fas fa-trash"></i> Xóa
                  </a>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="<?php echo ($role_id == 1 ? 7 : 6); ?>" class="text-center">Chưa có báo cáo nào.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
