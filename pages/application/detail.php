<?php

$application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($application_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID hồ sơ cần xem chi tiết.</div>";
    exit;
}

// Lấy thông tin hồ sơ
$db->query("SELECT a.*, j.title AS job_title, u.full_name, s.status_name, j.company_id
            FROM applications a
            JOIN jobs j ON a.job_id = j.job_id
            JOIN users u ON a.user_id = u.user_id
            JOIN applicationstatus s ON a.status_id = s.status_id
            WHERE a.application_id = :aid");
$db->bind(':aid', $application_id);
$app = $db->single();

if (!$app) {
    echo "<div class='alert alert-danger'>Không tìm thấy hồ sơ ứng tuyển.</div>";
    exit;
}

// Kiểm tra quyền truy cập
$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

if ($role_id == 3 && $app['user_id'] != $user_id) {
    echo "<div class='alert alert-danger'>Bạn không có quyền xem hồ sơ này.</div>";
    exit;
}

if ($role_id == 2) {
    // Kiểm tra employer có phải chủ công ty của job này không
    $db->query("SELECT user_id FROM companies WHERE company_id = :cid");
    $db->bind(':cid', $app['company_id']);
    $company = $db->single();
    if (!$company || $company['user_id'] != $user_id) {
        echo "<div class='alert alert-danger'>Bạn không có quyền xem hồ sơ này.</div>";
        exit;
    }
}
?>

<section class="content">
  <div class="container-fluid">
    <h3>Chi tiết hồ sơ ứng tuyển</h3>

    <div class="card mt-3">
      <div class="card-header bg-primary text-white">
        <h4><?php echo htmlspecialchars($app['job_title']); ?></h4>
      </div>
      <div class="card-body">
        <p><strong>Ứng viên:</strong> <?php echo htmlspecialchars($app['full_name']); ?></p>
        <p><strong>Trạng thái:</strong> <?php echo htmlspecialchars($app['status_name']); ?></p>
        <p><strong>Thư ứng tuyển:</strong></p>
        <p><?php echo nl2br(htmlspecialchars($app['cover_letter'])); ?></p>
        <p><strong>File đính kèm:</strong>
          <?php if (!empty($app['attachment_file'])): ?>
            <a href="uploads/applications/<?php echo htmlspecialchars($app['attachment_file']); ?>" target="_blank">
              <?php echo htmlspecialchars($app['attachment_file']); ?>
            </a>
          <?php else: ?>
            <em>Không có</em>
          <?php endif; ?>
        </p>
      </div>
    </div>

    <a href="index.php?page=application-list" class="btn btn-secondary mt-3">
      <i class="fas fa-arrow-left"></i> Quay lại danh sách
    </a>
  </div>
</section>
