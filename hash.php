<?php
// Tên tệp dùng để lưu trữ lịch sử mật khẩu
$historyFile = 'password_history.txt';


$plainPassword = '123123'; 


$history = file_exists($historyFile) ? file($historyFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];


if (!in_array($plainPassword, $history)) {
    // Thêm mật khẩu gốc mới vào đầu mảng lịch sử (LIFO/Stack)
    array_unshift($history, $plainPassword);
    
    // Giới hạn lịch sử chỉ 5 mục gần nhất để tránh tệp quá lớn
    $history = array_slice($history, 0, 5);

    // Dùng implode để chuyển mảng thành chuỗi, mỗi phần tử là một dòng mới
    file_put_contents($historyFile, implode("\n", $history));
}


$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

// hiển thị kết quả ---

echo "<h1>Lịch sử Mật khẩu Gốc đã Nhập</h1>";

echo "<h2>1. Mật khẩu Hiện tại (Đang được Mã hóa)</h2>";
echo "<p>Mật khẩu gốc: $plainPassword</p>";
echo "<p>Mật khẩu đã mã hóa: $hashedPassword</p>";

// Hiển thị lịch sử
echo "<h2>2. Lịch sử Các Mật khẩu Gốc đã Nhập Trước Đó (Tối đa 5 lần)</h2>";
if (count($history) > 1) {
    echo "<ul>";
    // Bỏ qua phần tử đầu tiên vì nó là mật khẩu hiện tại
    for ($i = 1; $i < count($history); $i++) {
        echo "<li>" . htmlspecialchars($history[$i]) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>Chưa có mật khẩu nào được lưu trữ trước đây.</p>";
}
?>