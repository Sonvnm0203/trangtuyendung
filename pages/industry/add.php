<?php
// Kiểm tra quyền truy cập: Chỉ cho phép Admin (role_id = 1)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền thêm ngành nghề mới.</div>";
    exit;
}

// Xử lý khi form được submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $industry_name = trim($_POST['industry_name'] ?? '');
    $description   = trim($_POST['description'] ?? '');

    if (!empty($industry_name)) {
        // Kiểm tra trùng lặp (Tùy chọn: nên kiểm tra để tránh trùng tên)
        
        $db->query("INSERT INTO industry (industry_name, description) VALUES (:name, :desc)");
        $db->bind(':name', $industry_name);
        $db->bind(':desc', $description);
        $db->execute();

        // Sau khi thêm xong, chuyển về danh sách
        header("Location: index.php?page=industry-list");
        exit;
    } else {
        $error = "Tên ngành nghề không được để trống!";
    }
}
?>

<section class="content">
  <div class="container-fluid">
    <h3>Thêm Ngành nghề mới</h3>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label for="industry_name">Tên ngành nghề</label>
        <input type="text" name="industry_name" id="industry_name" class="form-control" required>
      </div>

      <div class="form-group">
        <label for="description">Mô tả</label>
        <textarea name="description" id="description" class="form-control"></textarea>
      </div>

      <button type="submit" class="btn btn-success">Thêm</button>
      <a href="index.php?page=industry-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>