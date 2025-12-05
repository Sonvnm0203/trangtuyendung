<?php
// Truy vấn danh sách vai trò từ bảng roles
$db->query('SELECT role_id, role_name FROM roles ORDER BY role_id ASC');
$roles = $db->resultSet();
?>

<!-- Hiển thị dropdown chọn vai trò -->
<div class="form-group">
  <label for="role_id">Vai trò</label>
  <select name="role_id" id="role_id" class="form-control">
    <?php foreach ($roles as $role): ?>
      <option value="<?php echo $role['role_id']; ?>">
        <?php echo htmlspecialchars($role['role_name']); ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>

<!-- Hiển thị tên vai trò trong danh sách -->
<?php
// Giả sử bạn có biến $role_id từ người dùng
$current_role = null;
foreach ($roles as $role) {
    if ($role['role_id'] == $role_id) {
        $current_role = $role['role_name'];
        break;
    }
}
?>

<?php if ($current_role): ?>
  <span class="badge badge-secondary"><?php echo htmlspecialchars($current_role); ?></span>
<?php endif; ?>
