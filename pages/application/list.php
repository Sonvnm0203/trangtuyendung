<?php

$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Lấy danh sách hồ sơ ứng tuyển tùy theo vai trò
if ($role_id == 3) {
    // Candidate: chỉ xem hồ sơ của mình
    $db->query("SELECT a.*, j.title AS job_title, s.status_name, c.company_name
                FROM applications a
                JOIN jobs j ON a.job_id = j.job_id
                JOIN applicationstatus s ON a.status_id = s.status_id
                JOIN companies c ON j.company_id = c.company_id
                WHERE a.user_id = :uid
                ORDER BY a.application_id DESC");
    $db->bind(':uid', $user_id);

} elseif ($role_id == 2) {
    // Employer: xem hồ sơ ứng tuyển vào job thuộc công ty của mình
    $db->query("SELECT a.*, j.title AS job_title, s.status_name, u.full_name, c.company_name
                FROM applications a
                JOIN jobs j ON a.job_id = j.job_id
                JOIN applicationstatus s ON a.status_id = s.status_id
                JOIN companies c ON j.company_id = c.company_id
                JOIN users u ON a.user_id = u.user_id
                WHERE c.user_id = :eid
                ORDER BY a.application_id DESC");
    $db->bind(':eid', $user_id);

} else {
    // Admin: xem tất cả hồ sơ
    $db->query("SELECT a.*, j.title AS job_title, u.full_name, s.status_name, c.company_name
                FROM applications a
                JOIN jobs j ON a.job_id = j.job_id
                JOIN users u ON a.user_id = u.user_id
                JOIN applicationstatus s ON a.status_id = s.status_id
                JOIN companies c ON j.company_id = c.company_id
                ORDER BY a.application_id DESC");
}

$applications = $db->resultSet();

// Lấy danh sách trạng thái một lần (cho Admin/Employer)
$all_statuses = [];
if ($role_id != 3) {
    $db->query("SELECT status_id, status_name FROM applicationstatus ORDER BY status_id ASC");
    $all_statuses = $db->resultSet();
}
?>

<section class="content">
  <div class="container-fluid">
    <h3>Danh sách hồ sơ ứng tuyển</h3>

    <table class="table table-bordered table-hover mt-3">
      <thead class="thead-dark">
        <tr>
          <th style="width: 50px;">ID</th>
          <th>Công việc</th>
          <?php if ($role_id != 3): // Admin và Employer thấy tên ứng viên ?>
            <th style="width: 15%;">Ứng viên</th>
            <th style="width: 15%;">Công ty</th>
          <?php endif; ?>
          <th style="width: 100px;">Trạng thái</th>
          <th style="width: 80px;">File đính kèm</th>
          <th style="width: 120px;">Thư ứng tuyển</th>
          <th style="width: 100px;">Hành động</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($applications)): ?>
          <?php foreach ($applications as $a): ?>
            <tr>
              <td><?php echo $a['application_id']; ?></td>
              <td><?php echo htmlspecialchars($a['job_title']); ?></td>
              <?php if ($role_id != 3): ?>
                <td><?php echo htmlspecialchars($a['full_name']); ?></td>
                <td><?php echo htmlspecialchars($a['company_name'] ?? 'N/A'); ?></td>
              <?php endif; ?>
              <td>
                <?php if ($role_id != 3): ?>
                  <!-- Gửi qua router để đảm bảo session và phân quyền -->
                  <form method="POST" action="index.php?page=application-status" style="margin:0;">
                    <input type="hidden" name="application_id" value="<?php echo $a['application_id']; ?>">
                    <select name="status_id" class="form-control form-control-sm" onchange="this.form.submit()">
                      <?php foreach ($all_statuses as $s): ?>
                        <option value="<?php echo $s['status_id']; ?>" 
                                <?php echo $s['status_id'] == $a['status_id'] ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($s['status_name']); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                <?php else: ?>
                  <?php echo htmlspecialchars($a['status_name']); ?>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php if (!empty($a['attachment_file'])): ?>
                  <a href="uploads/applications/<?php echo htmlspecialchars($a['attachment_file']); ?>" target="_blank">
                    <i class="fas fa-file-pdf fa-lg"></i>
                  </a>
                <?php else: ?>
                  <em>Không</em>
                <?php endif; ?>
              </td>
              <td>
                <!-- Hiển thị 15 ký tự đầu để tiết kiệm không gian -->
                <?php echo htmlspecialchars(substr($a['cover_letter'], 0, 15)) . (strlen($a['cover_letter']) > 15 ? '...' : ''); ?>
              </td>
              <td>
                <!-- NÚT HÀNH ĐỘNG DẠNG DROPDOWN -->
                <div class="btn-group">
                    <a href="index.php?page=application-detail&id=<?php echo $a['application_id']; ?>" 
                        class="btn btn-info btn-sm">
                        <i class="fas fa-eye"></i> Xem
                    </a>
                    
                    <?php if ($role_id != 3): // Admin và Employer mới có hành động quản lý ?>
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                          <span class="sr-only">Toggle Dropdown</span>
                          <!-- SỬA LỖI TRÀN MÀN HÌNH: Dùng class dropdown-menu-right -->
                          <div class="dropdown-menu dropdown-menu-right" role="menu">
                            <a class="dropdown-item" href="index.php?page=application-status&id=<?php echo $a['application_id']; ?>">
                                <i class="fas fa-edit"></i> Cập nhật trạng thái
                            </a>
                            <?php if ($role_id == 1): // Chỉ Admin mới có quyền xóa hoàn toàn ?>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item text-danger" 
                               href="index.php?page=application-delete&id=<?php echo $a['application_id']; ?>" 
                               onclick="return confirm('Bạn có chắc muốn xóa hồ sơ này và toàn bộ lịch sử liên quan?');">
                                <i class="fas fa-trash"></i> Xóa
                            </a>
                            <?php endif; ?>
                          </div>
                        </button>
                    <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="<?php echo $role_id != 3 ? 8 : 6; ?>" class="text-center">Chưa có hồ sơ nào.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($role_id == 3): ?>
      <!-- Candidate có quyền nộp hồ sơ -->
      <a href="index.php?page=application-add" class="btn btn-success mt-3">
        <i class="fas fa-paper-plane"></i> Nộp hồ sơ mới
      </a>
    <?php endif; ?>
  </div>
</section>
