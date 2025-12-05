<?php

// Chỉ cho phép Employer (role_id = 2) thêm công ty
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 2) {
    echo "<div class='alert alert-danger'>Bạn không có quyền thêm công ty.</div>";
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id == 0) {
    echo "<div class='alert alert-danger'>Lỗi: Không tìm thấy ID người dùng. Vui lòng đăng nhập lại.</div>";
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

    $logo_url_db = ''; // Khởi tạo biến lưu vào DB

    // Xử lý upload logo nếu có
    if (!empty($logo_name) && $_FILES['logo']['error'] === 0) {
        $target_dir = "uploads/logos/";
        
        // Bổ sung logic TẠO THƯ MỤC
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_type = strtolower(pathinfo($logo_name, PATHINFO_EXTENSION));

        if (!in_array($file_type, ['jpg', 'jpeg', 'png', 'gif'])) {
            $errors[] = "Logo phải là file ảnh (jpg, png, gif).";
        } else {
            // Đổi tên file để tránh trùng lặp: user_ID_time.ext
            $new_logo_name = 'logo_' . $user_id . '_' . time() . '.' . $file_type;
            $target_file = $target_dir . $new_logo_name;

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
                $logo_url_db = $target_file; // Lưu đường dẫn tương đối vào DB
            } else {
                $errors[] = "Không thể upload logo. Kiểm tra quyền ghi của thư mục uploads.";
            }
        }
    }

    if (empty($errors)) {
        // Chèn công ty mới, bổ sung user_id (Người tạo) và trạng thái chờ duyệt (0)
        $db->query("INSERT INTO companies (company_name, industry, location, description, logo_url, approval_status, user_id)
                    VALUES (:name, :industry, :location, :desc, :logo, 0, :uid)");
        $db->bind(':name', $company_name);
        $db->bind(':industry', $industry);
        $db->bind(':location', $location);
        $db->bind(':desc', $description);
        $db->bind(':logo', $logo_url_db);
        $db->bind(':uid', $user_id); // Gán người tạo
        

        if ($db->execute()) {
            // Cập nhật company_id vào tài khoản Employer (quan trọng)
            $new_company_id = $db->lastInsertId();
            $db->query("UPDATE users SET company_id = :cid WHERE user_id = :uid");
            $db->bind(':cid', $new_company_id);
            $db->bind(':uid', $user_id);
            $db->execute();
            $_SESSION['company_id'] = $new_company_id; // Cập nhật session

            echo "<div class='alert alert-success'>Thêm công ty thành công! Vui lòng chờ admin duyệt.</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=company-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi lưu công ty.</div>";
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
    <h3>Thêm công ty mới</h3>
    <!-- Lưu ý: Cần đảm bảo cột 'user_id' tồn tại trong bảng 'companies' -->

    <form method="POST" enctype="multipart/form-data">
      <div class="form-group">
        <label for="company_name">Tên công ty</label>
        <input type="text" name="company_name" id="company_name" class="form-control" required>
      </div>

      <div class="form-group">
        <label for="industry">Ngành nghề</label>
        <input type="text" name="industry" id="industry" class="form-control" required>
      </div>

      <div class="form-group">
        <label for="location">Địa điểm</label>
        <input type="text" name="location" id="location" class="form-control" required>
      </div>

      <div class="form-group">
        <label for="description">Mô tả công ty</label>
        <textarea name="description" id="description" class="form-control" rows="5" required></textarea>
      </div>

      <div class="form-group">
        <label for="logo">Logo công ty (tùy chọn)</label>
        <input type="file" name="logo" id="logo" class="form-control-file">
      </div>

      <button type="submit" class="btn btn-success">
        <i class="fas fa-plus"></i> Thêm công ty
      </button>
      <a href="index.php?page=company-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>