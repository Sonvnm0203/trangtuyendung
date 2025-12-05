<?php
// Truy vấn danh sách trạng thái từ bảng status
$db->query('SELECT status_id, status_name FROM status ORDER BY status_id ASC');
$statuses = $db->resultSet();
?>

<!-- Hiển thị dropdown chọn trạng thái -->
<div class="form-group">
  <label for="status_id">Trạng thái</label>
  <select name="status_id" id="status_id" class="form-control">
    <?php foreach ($statuses as $status): ?>
      <option value="<?php echo $status['status_id']; ?>">
        <?php echo htmlspecialchars($status['status_name']); ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>

<!-- Hiển thị trạng thái dưới dạng badge -->
<?php
// Giả sử bạn có biến $status_id từ hồ sơ ứng tuyển
$current_status = null;
foreach ($statuses as $status) {
    if ($status['status_id'] == $status_id) {
        $current_status = $status['status_name'];
        break;
    }
}
?>

<?php if ($current_status): ?>
  <span class="badge badge-info"><?php echo htmlspecialchars($current_status); ?></span>
<?php endif; ?>
