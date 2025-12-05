<?php
require_once 'includes/db.php'; // file kết nối PDO

$db = new Database();

// Lấy dữ liệu lọc từ GET
$search_keyword = $_GET['search_keyword'] ?? '';
$filter_role    = $_GET['filter_role'] ?? '';
$filter_status  = $_GET['filter_status'] ?? '';

// Tạo câu SQL
$sql = "SELECT u.*, r.role_name 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.role_id 
        WHERE 1";
$params = [];

if (!empty($search_keyword)) {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search_keyword%";
    $params[] = "%$search_keyword%";
}

if (!empty($filter_role)) {
    $sql .= " AND u.role_id = ?";
    $params[] = $filter_role;
}

if (!empty($filter_status)) {
    $sql .= " AND u.account_status = ?";
    $params[] = $filter_status;
}

// Thực thi truy vấn
$db->query($sql);
foreach ($params as $index => $value) {
    $db->bind($index + 1, $value); // bind theo vị trí
}
$users = $db->resultSet();

// Lấy danh sách vai trò cho bộ lọc
$db->query("SELECT * FROM roles");
$roles = $db->resultSet();
?>


<section class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1>Danh sách người dùng</h1>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
          <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
          <li class="breadcrumb-item active">Danh sách người dùng</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="content">
  <div class="container-fluid">

    <!-- HIỂN THỊ THÔNG BÁO TỪ SESSION -->
    <?php if (isset($_SESSION['success_message'])): ?>
      <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h5><i class="icon fas fa-check"></i> Thành công!</h5>
        <?php echo $_SESSION['success_message']; ?>
      </div>
      <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
      <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h5><i class="icon fas fa-ban"></i> Lỗi!</h5>
        <?php echo $_SESSION['error_message']; ?>
      </div>
      <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <div class="card">
      <div class="card-header">
        <div class="col-md-12" style="float: left;">
          <form action="index.php" method="GET">
            <input type="hidden" name="page" value="user-list">
            <div class="row">
              <!-- Ô tìm kiếm -->
              <div class="col-md-3">
                <div class="form-group">
                  <label for="search_keyword">Tìm kiếm</label>
                  <input type="text" name="search_keyword" id="search_keyword" class="form-control"
                         placeholder="Nhập họ tên hoặc email..."
                         value="<?php echo htmlspecialchars($_GET['search_keyword'] ?? ''); ?>">
                </div>
              </div>

              <!-- Lọc vai trò -->
              <div class="col-md-3">
                <div class="form-group">
                  <label for="filter_role">Vai trò</label>
                  <select name="filter_role" id="filter_role" class="form-control">
                    <option value="">-- Tất cả vai trò --</option>
                    <?php foreach ($roles as $role): ?>
                      <option value="<?php echo $role['role_id']; ?>"
                        <?php if (isset($_GET['filter_role']) && $_GET['filter_role'] == $role['role_id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($role['role_name']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <!-- Lọc trạng thái -->
              <div class="col-md-3">
                <div class="form-group">
                  <label for="filter_status">Trạng thái</label>
                  <select name="filter_status" id="filter_status" class="form-control">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="active" <?php if (isset($_GET['filter_status']) && $_GET['filter_status'] == 'active') echo 'selected'; ?>>Hoạt động</option>
                    <option value="inactive" <?php if (isset($_GET['filter_status']) && $_GET['filter_status'] == 'inactive') echo 'selected'; ?>>Không hoạt động</option>
                  </select>
                </div>
              </div>

              <!-- Nút lọc và reset -->
              <div class="col-md-3 d-flex align-items-end">
                <div class="form-group w-100">
                  <div class="row">
                    <div class="col-md-6" style="float: left;">
                      <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Lọc
                      </button>
                    </div>
                    <div class="col-md-6">
                      <a href="index.php?page=user-list" class="btn btn-secondary w-100">
                        <i class="fas fa-sync-alt"></i> Reset
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="card-body">
        <table id="usersTable" class="table table-bordered table-hover">
          <thead>
            <tr>
              <th>ID</th>
              <th>Ảnh</th>
              <th>Họ tên</th>
              <th>Email</th>
              <th>Vai trò</th>
              <th>SĐT</th>
              <th>Trạng thái</th>
              <th>Đăng nhập lần cuối</th>
              <th>
                <a href="index.php?page=user-add" class="btn btn-success w-100">
                  <i class="fas fa-plus"></i> Thêm mới
                </a>
              </th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($users)): ?>
              <?php foreach ($users as $user): ?>
                <tr>
                  <td><?php echo $user['user_id']; ?></td>
                  <td>
                    <?php $avatar_url = !empty($user['avatar_url']) ? $user['avatar_url'] : 'assets/dist/img/avatar.png'; ?>
                    <img src="<?php echo htmlspecialchars($avatar_url); ?>"
                         alt="<?php echo htmlspecialchars($user['full_name']); ?>"
                         width="50" class="img-circle">
                  </td>
                  <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                  <td><?php echo htmlspecialchars($user['email']); ?></td>
                  <td><?php echo htmlspecialchars($user['role_name']); ?></td>
                  <td><?php echo htmlspecialchars($user['phone_number'] ?? 'Chưa có'); ?></td>
                  <td>
                    <?php if ($user['account_status'] === 'active'): ?>
                      <span class="badge badge-success">Hoạt động</span>
                    <?php else: ?>
                      <span class="badge badge-secondary">Không hoạt động</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (!empty($user['last_login'])): ?>
                      <?php echo (new DateTime($user['last_login']))->format('H:i:s d-m-Y'); ?>
                    <?php else: ?>
                      <span class="text-muted">Chưa đăng nhập</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a href="index.php?page=user-edit&id=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-primary">
                      <i class="fas fa-edit"></i> Sửa
                    </a>
                    <a href="pages/user/delete.php?id=<?php echo $user['user_id']; ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Bạn có chắc chắn muốn xóa người dùng này không?');">
                      <i class="fas fa-trash"></i> Xóa
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" class="text-center">Không tìm thấy người dùng nào phù hợp với điều kiện lọc.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- HIỂN THỊ CÁC NÚT PHÂN TRANG -->
      <div class="card-footer clearfix">
        <?php if (isset($pagination_data['html'])) { echo $pagination_data['html']; } ?>
      </div>
    </div>
  </div>
</section>
