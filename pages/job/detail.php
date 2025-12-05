<?php
// File: pages/job/detail.php

$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($job_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID việc làm cần xem chi tiết.</div>";
    exit;
}

// Lấy chi tiết job + tên công ty + TÊN NGÀNH NGHỀ
$db->query("SELECT 
              j.*, 
              c.company_name, c.user_id AS company_owner_id,
              i.industry_name
            FROM jobs j
            JOIN companies c ON j.company_id = c.company_id
            LEFT JOIN industry i ON j.industry_id = i.industry_id
            WHERE j.job_id = :jid");
$db->bind(':jid', $job_id);
$job = $db->single();

if (!$job) {
    echo "<div class='alert alert-danger'>Không tìm thấy việc làm.</div>";
    exit;
}

// Kiểm tra quyền xem (Ứng viên không được xem tin chưa duyệt)
$role_id = $_SESSION['role_id'] ?? 0;
if ($role_id == 3 && $job['approval_status'] != 1) {
     echo "<div class='alert alert-danger'>Tin tuyển dụng này chưa được Admin phê duyệt.</div>";
     exit;
}

// Xác định quyền sở hữu để hiển thị nút Sửa/Xóa
$isOwner = ($role_id == 2 && $job['company_owner_id'] == $_SESSION['user_id']);
$isAdmin = ($role_id == 1);

?>

<section class="content">
  <div class="container-fluid">
    <h3>Chi tiết việc làm</h3>

    <div class="card mt-3">
      <div class="card-header bg-primary text-white">
        <h4><?php echo htmlspecialchars($job['title']); ?></h4>
        <small>Công ty: <?php echo htmlspecialchars($job['company_name']); ?></small>
      </div>
      <div class="card-body">
        <p><strong>Ngành nghề:</strong> <?php echo htmlspecialchars($job['industry_name'] ?? 'Không rõ'); ?></p>
        <p><strong>Vị trí:</strong> <?php echo htmlspecialchars($job['location'] ?? 'Không rõ'); ?></p>
        <p><strong>Mức lương:</strong> <?php echo htmlspecialchars($job['salary'] ?? 'Thỏa thuận'); ?></p>
        <p><strong>Loại hình:</strong> <?php echo htmlspecialchars($job['job_type'] ?? 'Không rõ'); ?></p>
        <p><strong>Hạn nộp:</strong> 
          <?php echo !empty($job['deadline']) ? date('d/m/Y', strtotime($job['deadline'])) : 'Không rõ'; ?>
        </p>
        <p><strong>Trạng thái duyệt:</strong> 
          <?php 
            $status = isset($job['approval_status']) ? (int)$job['approval_status'] : 0;
            $status_text = ($status === 1) ? '<span class="badge badge-success">Đã duyệt</span>' : (($status === 0) ? '<span class="badge badge-warning">Chờ duyệt</span>' : 'Không rõ');
            echo $status_text;
          ?>
        </p>
        <p><strong>Mô tả công việc:</strong></p>
        <div class="border p-3 bg-light">
          <?php echo nl2br(htmlspecialchars($job['description'] ?? 'Chưa có mô tả')); ?>
        </div>
        
        <?php if ($role_id == 3 && $job['approval_status'] == 1): ?>
        <a href="index.php?page=application-add&job_id=<?php echo $job['job_id']; ?>" class="btn btn-success mt-3">
             <i class="fas fa-paper-plane"></i> Ứng tuyển ngay
        </a>
        <?php endif; ?>
      </div>
    </div>

    <a href="index.php?page=job-list" class="btn btn-secondary mt-3">
      <i class="fas fa-arrow-left"></i> Quay lại danh sách
    </a>

    <?php if ($isOwner || $isAdmin): ?>
      <a href="index.php?page=job-edit&id=<?php echo $job['job_id']; ?>" class="btn btn-warning mt-3">
        <i class="fas fa-edit"></i> Sửa
      </a>
      <a href="index.php?page=job-delete&id=<?php echo $job['job_id']; ?>" 
         class="btn btn-danger mt-3"
         onclick="return confirm('Bạn có chắc muốn xóa việc làm này?');">
        <i class="fas fa-trash"></i> Xóa
      </a>
      <?php if ($isAdmin && $job['approval_status'] == 0): ?>
      <a href="index.php?page=job-approve&id=<?php echo $job['job_id']; ?>" class="btn btn-success mt-3">
        <i class="fas fa-check"></i> Duyệt tin
      </a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>