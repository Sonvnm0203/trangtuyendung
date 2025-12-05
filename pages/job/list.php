<?php
// File: pages/job/list.php

$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];
$where_clause = "";
$binds = [];

// Xây dựng truy vấn SQL với điều kiện lọc theo vai trò
$sql = "SELECT j.job_id, j.title, j.description, j.deadline, j.company_id, j.approval_status,
                c.company_name, i.industry_name
        FROM jobs j
        JOIN companies c ON j.company_id = c.company_id
        JOIN industry i ON j.industry_id = i.industry_id "; // ĐÃ SỬA: industries -> industry

if ($role_id == 3) {
    // Candidate: Chỉ xem các job ĐÃ DUYỆT và công ty ĐÃ DUYỆT
    $where_clause = "WHERE j.approval_status = 1 AND c.approval_status = 1";
} elseif ($role_id == 2) {
    // Employer: Chỉ xem các job thuộc công ty của mình (dù duyệt hay chưa)
    $where_clause = "WHERE j.company_id = :cid";
    $binds[':cid'] = $_SESSION['company_id'] ?? 0;
} else {
    // Admin (Role 1): Xem tất cả
    $where_clause = "";
}

$sql .= $where_clause . " ORDER BY j.deadline DESC";

$db->query($sql);
foreach ($binds as $key => $val) {
    $db->bind($key, $val);
}

$jobs = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Danh sách việc làm</h3>
    
    <?php if ($role_id == 2 && (!isset($_SESSION['company_id']) || empty($jobs))): ?>
        <div class="alert alert-warning">
            Bạn chưa có công ty nào được gán hoặc chưa đăng tin tuyển dụng.
            <?php if (!isset($_SESSION['company_id'])): ?>
                Vui lòng <a href="index.php?page=company-add">thêm công ty</a> và đợi Admin duyệt.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <table class="table table-bordered table-hover mt-3">
      <thead class="thead-dark">
        <tr>
          <th>ID</th>
          <th>Tiêu đề</th>
          <th>Công ty</th>
          <th>Ngành nghề</th>
          <?php if ($role_id != 3): ?>
            <th>Trạng thái</th>
          <?php endif; ?>
          <th>Hạn nộp</th>
          <th>Hành động</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($jobs)): ?>
          <?php foreach ($jobs as $job): ?>
            <tr>
              <td><?php echo $job['job_id']; ?></td>
              <td><?php echo htmlspecialchars($job['title']); ?></td>
              <td><?php echo htmlspecialchars($job['company_name']); ?></td>
              <td><?php echo htmlspecialchars($job['industry_name']); ?></td>
              <?php if ($role_id != 3): ?>
                <td>
                    <?php if ($job['approval_status'] == 1): ?>
                        <span class="badge badge-success">Đã duyệt</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Chờ duyệt</span>
                    <?php endif; ?>
                </td>
              <?php endif; ?>
              <td><?php echo date('d/m/Y', strtotime($job['deadline'])); ?></td>
              <td>
                <a href="index.php?page=job-detail&id=<?php echo $job['job_id']; ?>" class="btn btn-info btn-sm">
                  <i class="fas fa-eye"></i> Xem
                </a>

                <?php
                $canModify = false;
                if ($role_id == 1) {
                    $canModify = true;
                } elseif ($role_id == 2 && isset($_SESSION['company_id']) && $_SESSION['company_id'] == $job['company_id']) {
                    $canModify = true;
                }
                ?>

                <?php if ($canModify): ?>
                  <a href="index.php?page=job-edit&id=<?php echo $job['job_id']; ?>" class="btn btn-warning btn-sm">
                    <i class="fas fa-edit"></i> Sửa
                  </a>
                  <a href="index.php?page=job-delete&id=<?php echo $job['job_id']; ?>" 
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Bạn có chắc muốn xóa việc làm này?');">
                    <i class="fas fa-trash"></i> Xóa
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="<?php echo ($role_id != 3) ? 7 : 5; ?>" class="text-center">Chưa có việc làm nào.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($role_id == 2): ?>
      <a href="index.php?page=job-add" class="btn btn-success mt-3">
        <i class="fas fa-plus"></i> Thêm việc làm mới
      </a>
    <?php endif; ?>
  </div>
</section>