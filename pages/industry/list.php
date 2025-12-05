<?php

// Lấy dữ liệu từ bảng industry
$db->query("SELECT * FROM industry ORDER BY industry_id DESC");
$industries = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Danh sách Ngành nghề</h3>

    <?php if ($_SESSION['role_id'] == 1): // Dùng $_SESSION['role_id'] thay vì $user_role_id ?>
      <a href="index.php?page=industry-add" class="btn btn-primary mb-3">+ Thêm ngành nghề</a>
    <?php endif; ?>

    <table class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tên ngành nghề</th>
          <th>Mô tả</th>
          <!-- Đã loại bỏ cột Ngày tạo để tránh lỗi do thiếu cột này trong DB -->
          <?php if ($_SESSION['role_id'] == 1): ?>
            <th>Hành động</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($industries)): ?>
          <?php foreach ($industries as $i): ?>
            <tr>
              <td><?php echo $i['industry_id']; ?></td>
              <td><?php echo htmlspecialchars($i['industry_name']); ?></td>
              <td><?php echo htmlspecialchars($i['description']); ?></td>
              <!-- Đã loại bỏ cột Ngày tạo -->
              <?php if ($_SESSION['role_id'] == 1): ?>
                <td>
                  <a href="index.php?page=industry-edit&id=<?php echo $i['industry_id']; ?>" class="btn btn-sm btn-warning">Sửa</a>
                  <a href="index.php?page=industry-delete&id=<?php echo $i['industry_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc muốn xóa ngành nghề này?');">Xóa</a>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="<?php echo ($_SESSION['role_id'] == 1 ? 4 : 3); ?>" class="text-center">Chưa có ngành nghề nào</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>