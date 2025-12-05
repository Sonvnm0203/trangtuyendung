<?php

$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

// Lấy danh sách công ty tùy theo vai trò
if ($role_id == 1) {
    // Admin: Xem tất cả công ty, cả đã duyệt và chưa duyệt
    $db->query("SELECT company_id, company_name, industry, location, logo_url, approval_status, user_id
                FROM companies
                ORDER BY approval_status DESC, company_name ASC");
} elseif ($role_id == 2) {
    // Employer: Chỉ xem công ty của mình (dù đã duyệt hay chưa)
    $db->query("SELECT company_id, company_name, industry, location, logo_url, approval_status, user_id
                FROM companies
                WHERE user_id = :uid
                ORDER BY approval_status DESC, company_name ASC");
    $db->bind(':uid', $user_id);
} else {
    // Candidate (Role 3): Chỉ xem các công ty đã được duyệt
    $db->query("SELECT company_id, company_name, industry, location, logo_url, approval_status, user_id
                FROM companies
                WHERE approval_status = 1
                ORDER BY company_name ASC");
}

$companies = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Danh sách công ty</h3>
    
    <!-- Hiển thị thông báo chờ duyệt cho Admin -->
    <?php if ($role_id == 1): ?>
        <?php 
            $pending_count = 0;
            foreach ($companies as $c) {
                if ($c['approval_status'] == 0) $pending_count++;
            }
        ?>
        <?php if ($pending_count > 0): ?>
            <div class="alert alert-warning">
                Có **<?php echo $pending_count; ?>** công ty đang chờ duyệt. Vui lòng kiểm tra danh sách!
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <!-- Hiển thị thông báo chờ duyệt cho Employer -->
    <?php if ($role_id == 2 && !empty($companies) && $companies[0]['approval_status'] == 0): ?>
        <div class="alert alert-info">
            Công ty của bạn đang **chờ Admin phê duyệt**. Bạn sẽ không thể đăng tin tuyển dụng cho đến khi được duyệt.
        </div>
    <?php endif; ?>

    <table class="table table-bordered table-hover mt-3">
      <thead class="thead-dark">
        <tr>
          <th>ID</th>
          <th>Logo</th>
          <th>Tên công ty</th>
          <th>Ngành nghề</th>
          <th>Địa điểm</th>
          <?php if ($role_id == 1): // Chỉ Admin mới thấy cột này ?>
             <th>Trạng thái duyệt</th>
          <?php endif; ?>
          <th>Hành động</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($companies)): ?>
          <?php foreach ($companies as $c): ?>
            <tr>
              <td><?php echo $c['company_id']; ?></td>
              <td>
                <?php if (!empty($c['logo_url'])): ?>
                  <img src="<?php echo htmlspecialchars($c['logo_url']); ?>" 
                        alt="Logo" style="width:50px;height:50px;object-fit:contain;">
                <?php else: ?>
                  <em>Không có</em>
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($c['company_name']); ?></td>
              <td><?php echo htmlspecialchars($c['industry']); ?></td>
              <td><?php echo htmlspecialchars($c['location']); ?></td>
              <?php if ($role_id == 1): ?>
                 <td>
                    <?php if ($c['approval_status'] == 1): ?>
                        <span class="badge badge-success">Đã duyệt</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Chờ duyệt</span>
                    <?php endif; ?>
                 </td>
              <?php endif; ?>
              <td>
                <a href="index.php?page=company-detail&id=<?php echo $c['company_id']; ?>" 
                   class="btn btn-info btn-sm">
                  <i class="fas fa-eye"></i> Xem
                </a>

                <?php if ($role_id == 2 && $c['user_id'] == $user_id): ?>
                    <!-- Employer chỉ chỉnh sửa công ty của mình -->
                    <a href="index.php?page=company-edit&id=<?php echo $c['company_id']; ?>" 
                       class="btn btn-primary btn-sm">
                        <i class="fas fa-edit"></i> Sửa
                    </a>
                <?php endif; ?>
                
                <?php if ($role_id == 1): ?>
                    <!-- Admin có quyền duyệt hoặc xóa -->
                    <?php if ($c['approval_status'] == 0): ?>
                        <a href="index.php?page=company-approve&id=<?php echo $c['company_id']; ?>" 
                           class="btn btn-success btn-sm">
                            <i class="fas fa-check"></i> Duyệt
                        </a>
                    <?php endif; ?>
                    <a href="index.php?page=company-delete&id=<?php echo $c['company_id']; ?>" 
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Bạn có chắc muốn xóa công ty này? Điều này sẽ xóa tất cả Jobs và Applications liên quan!');">
                        <i class="fas fa-trash"></i> Xóa
                    </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="<?php echo $role_id == 1 ? 7 : 6; ?>" class="text-center">Chưa có công ty nào để hiển thị.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($role_id == 2): ?>
      <!-- Employer có quyền thêm công ty -->
      <a href="index.php?page=company-add" class="btn btn-success mt-3">
        <i class="fas fa-plus"></i> Thêm công ty mới
      </a>
    <?php endif; ?>
  </div>
</section>