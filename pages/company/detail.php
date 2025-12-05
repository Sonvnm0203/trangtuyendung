<?php

$company_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($company_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID công ty cần xem chi tiết.</div>";
    exit;
}

// Lấy thông tin công ty
$db->query("SELECT * FROM companies WHERE company_id = :cid");
$db->bind(':cid', $company_id);
$company = $db->single();

if (!$company) {
    echo "<div class='alert alert-danger'>Không tìm thấy công ty.</div>";
    exit;
}

// Nếu Candidate (role_id = 3) thì chỉ xem công ty đã duyệt
if ($_SESSION['role_id'] == 3 && $company['approval_status'] != 1) {
    echo "<div class='alert alert-danger'>Công ty này chưa được duyệt, bạn không thể xem chi tiết.</div>";
    exit;
}
?>

<section class="content">
  <div class="container-fluid">
    <h3>Chi tiết công ty</h3>

    <div class="card mt-3">
      <div class="card-header bg-primary text-white">
        <h4><?php echo htmlspecialchars($company['company_name']); ?></h4>
      </div>
      <div class="card-body">
        <?php if (!empty($company['logo_url'])): ?>
          <p><img src="uploads/logos/<?php echo htmlspecialchars($company['logo_url']); ?>" 
                  alt="Logo" style="width:120px;height:120px;object-fit:contain;"></p>
        <?php endif; ?>

        <p><strong>Ngành nghề:</strong> <?php echo htmlspecialchars($company['industry']); ?></p>
        <p><strong>Địa điểm:</strong> <?php echo htmlspecialchars($company['location']); ?></p>
        <p><strong>Mô tả:</strong></p>
        <p><?php echo nl2br(htmlspecialchars($company['description'])); ?></p>
        <p><strong>Trạng thái duyệt:</strong> 
          <?php echo $company['approval_status'] == 1 ? 
            "<span class='text-success'>Đã duyệt</span>" : 
            "<span class='text-warning'>Chưa duyệt</span>"; ?>
        </p>
      </div>
    </div>

    <a href="index.php?page=company-list" class="btn btn-secondary mt-3">
      <i class="fas fa-arrow-left"></i> Quay lại danh sách
    </a>

    <?php if ($_SESSION['role_id'] == 1 && $company['approval_status'] == 0): ?>
      <!-- Admin có quyền duyệt -->
      <a href="index.php?page=company-approve&id=<?php echo $company['company_id']; ?>" 
         class="btn btn-success mt-3">
        <i class="fas fa-check"></i> Duyệt công ty
      </a>
    <?php endif; ?>
  </div>
</section>
