<?php

// Chỉ cho phép Employer (role_id = 2) chỉnh sửa công ty
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 2) {
    echo "<div class='alert alert-danger'>Bạn không có quyền chỉnh sửa công ty.</div>";
    exit;
}

$company_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'] ?? 0;

if ($company_id <= 0 || $user_id == 0) {
    echo "<div class='alert alert-warning'>Thiếu thông tin công ty hoặc người dùng.</div>";
    exit;
}

// Lấy thông tin công ty VÀ KIỂM TRA QUYỀN SỞ HỮU
$db->query("SELECT * FROM companies WHERE company_id = :cid AND user_id = :uid");
$db->bind(':cid', $company_id);
$db->bind(':uid', $user_id);
$company = $db->single();

if (!$company) {
    echo "<div class='alert alert-danger'>Không tìm thấy công ty HOẶC bạn không phải chủ sở hữu.</div>";
    exit;
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = trim($_POST['company_name'] ?? '');
    $industry     = trim($_POST['industry'] ?? '');
    $location     = trim($_POST['location'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $logo_name    = $_FILES['logo']['name'] ?? '';

    $errors = [];
    if (empty($company_name)) $errors[] = "Vui lòng nhập tên công ty.";
    if (empty($industry))     $errors[] = "Vui lòng nhập ngành nghề.";
    if (empty($location))     $errors[] = "Vui lòng nhập địa điểm.";
    if (empty($description))  $errors[] = "Vui lòng nhập mô tả.";

    $logo_url_db = $company['logo_url']; // Mặc định giữ logo cũ

    // Xử lý upload logo mới (Đã tối ưu hóa)
    if (!empty($logo_name) && $_FILES['logo']['error'] === 0) {
        $target_dir = "assets/uploads/companies/";
        
        // Bổ sung logic TẠO THƯ MỤC
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_type = strtolower(pathinfo($logo_name, PATHINFO_EXTENSION));

        if (!in_array($file_type, ['jpg', 'jpeg', 'png', 'gif'])) {
            $errors[] = "Logo phải là file ảnh (jpg, png, gif).";
        } else {
            // Đổi tên file để tránh trùng lặp: company_ID_time.ext
            $new_logo_name = 'logo_' . $company_id . '_' . time() . '.' . $file_type;
            $target_file = $target_dir . $new_logo_name;

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
                // Xóa file cũ nếu nó tồn tại
                if (!empty($company['logo_url']) && file_exists($company['logo_url'])) {
                    unlink($company['logo_url']);
                }
                $logo_url_db = $target_file; // Lưu đường dẫn mới
            } else {
                $errors[] = "Không thể upload logo. Kiểm tra quyền ghi của thư mục uploads.";
            }
        }
    }

    if (empty($errors)) {
        // Cập nhật thông tin công ty
        $db->query("UPDATE companies
                    SET company_name = :name,
                        industry = :industry,
                        location = :location,
                        description = :desc,
                        logo_url = :logo
                    WHERE company_id = :cid");
        $db->bind(':name', $company_name);
        $db->bind(':industry', $industry);
        $db->bind(':location', $location);
        $db->bind(':desc', $description);
        $db->bind(':logo', $logo_url_db);
        $db->bind(':cid', $company_id);

        if ($db->execute()) {
            echo "<div class='alert alert-success'>Cập nhật công ty thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=company-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi cập nhật công ty.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'><ul style='margin:0;padding-left:18px;'>";
        foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
        echo "</ul></div>";
    }
}
?>

<section class="content">
  <div class="container-fluid">
    <h3>Chỉnh sửa thông tin công ty</h3>


    <form method="POST" enctype="multipart/form-data">
      <div class="form-group">
        <label for="company_name">Tên công ty</label>
        <input type="text" name="company_name" id="company_name" class="form-control"
               value="<?php echo htmlspecialchars($company['company_name']); ?>" required>
      </div>

      <div class="form-group">
        <label for="industry">Ngành nghề</label>
        <input type="text" name="industry" id="industry" class="form-control"
               value="<?php echo htmlspecialchars($company['industry']); ?>" required>
      </div>

      <div class="form-group">
        <label for="location">Địa điểm</label>
        <input type="text" name="location" id="location" class="form-control"
               value="<?php echo htmlspecialchars($company['location']); ?>" required>
      </div>

      <div class="form-group">
        <label for="description">Mô tả công ty</label>
        <textarea name="description" id="description" class="form-control" rows="5" required><?php
          echo htmlspecialchars($company['description']);
        ?></textarea>
      </div>

      <div class="form-group">
        <label for="logo">Logo công ty (tùy chọn)</label><br>
        <?php if (!empty($company['logo_url'])): ?>
          <img src="<?php echo htmlspecialchars($company['logo_url']); ?>" 
               alt="Logo" style="width:80px;height:80px;object-fit:contain;margin-bottom:10px;">
        <?php endif; ?>
        <input type="file" name="logo" id="logo" class="form-control-file">
      </div>

      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Lưu thay đổi
      </button>
      <a href="index.php?page=company-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>