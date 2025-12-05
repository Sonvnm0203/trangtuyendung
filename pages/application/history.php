<?php

// Chỉ cho phép Admin (role_id = 1) hoặc Employer (role_id = 2) xem lịch sử ứng tuyển
if (!isset($_SESSION['role_id']) || !in_array($_SESSION['role_id'], [1,2])) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xem lịch sử ứng tuyển.</div>";
    exit;
}

$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Lấy dữ liệu lịch sử
if ($role_id == 1) {
    // Admin: xem toàn bộ lịch sử
    $db->query("SELECT h.history_id, u.full_name, j.title AS job_title, h.action
                FROM applicationhistory h
                JOIN users u ON h.user_id = u.user_id
                JOIN jobs j ON h.job_id = j.job_id
                ORDER BY h.history_id DESC");
} else {
    // Employer: chỉ xem lịch sử hồ sơ thuộc công ty của mình
    $db->query("SELECT h.history_id, u.full_name, j.title AS job_title, h.action
                FROM applicationhistory h
                JOIN users u ON h.user_id = u.user_id
                JOIN jobs j ON h.job_id = j.job_id
                JOIN companies c ON j.company_id = c.company_id
                WHERE c.user_id = :eid
                ORDER BY h.history_id DESC");
    $db->bind(':eid', $user_id);
}

$history = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Lịch sử ứng tuyển</h3>

    <table class="table table-bordered table-hover mt-3">
      <thead class="thead-dark">
        <tr>
          <th>ID</th>
          <th>Ứng viên</th>
          <th>Công việc</th>
          <th>Hành động</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($history)): ?>
          <?php foreach ($history as $h): ?>
            <tr>
              <td><?php echo $h['history_id']; ?></td>
              <td><?php echo htmlspecialchars($h['full_name']); ?></td>
              <td><?php echo htmlspecialchars($h['job_title']); ?></td>
              <td><?php echo htmlspecialchars($h['action']); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4" class="text-center">Chưa có lịch sử nào.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <a href="index.php?page=application-list" class="btn btn-secondary mt-3">
      <i class="fas fa-arrow-left"></i> Quay lại danh sách hồ sơ
    </a>
  </div>
</section>
