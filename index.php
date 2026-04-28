<?php
// ==========================================
// 1. 資料庫連線設定
// ==========================================
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "school";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("資料庫連線失敗: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// ==========================================
// 2. 處理登出請求 (清除 Cookie)
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    // 把 Cookie 的過期時間設定為「過去的時間」，瀏覽器就會自動刪除這張通行證
    setcookie("current_user", "", time() - 3600, "/"); 
    header("Location: index.php"); // 重新導向回首頁
    exit;
}

// ==========================================
// 3. 處理表單提交（註冊 或 登錄）
// ==========================================
$message = "";

// --- 處理註冊 ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $realname = $conn->real_escape_string($_POST['realname']);
    $gender = $conn->real_escape_string($_POST['gender']);

    // 檢查是否已經註冊過
    $check_sql = "SELECT * FROM student WHERE realname = '$realname'";
    if ($conn->query($check_sql)->num_rows > 0) {
        $message = "⚠️ 這個姓名已經註冊過了，請直接登錄！";
    } else {
        $sql_insert = "INSERT INTO student (realname, gender) VALUES ('$realname', '$gender')";
        if ($conn->query($sql_insert) === TRUE) {
            $message = "✅ 註冊成功！請在下方登錄。";
        } else {
            $message = "❌ 發生錯誤: " . $conn->error;
        }
    }
}

// --- 處理登錄 ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $login_name = $conn->real_escape_string($_POST['login_name']);
    
    // 去資料庫比對有沒有這個人
    $sql_login = "SELECT * FROM student WHERE realname = '$login_name'";
    $result = $conn->query($sql_login);

    if ($result->num_rows > 0) {
        // 登錄成功！發放 Cookie VIP 卡，設定有效期限為 30 天
        setcookie("current_user", $login_name, time() + (86400 * 30), "/");
        header("Location: index.php"); // 刷新頁面讓 Cookie 生效
        exit;
    } else {
        $message = "❌ 找不到這個姓名，請先註冊！";
    }
}
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>學生登錄系統 - 華東師範大學作業</title>
    <style>
        body { font-family: 'Microsoft JhengHei', Arial, sans-serif; margin: 40px; background-color: #f4f7f6; }
        .container { max-width: 700px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; margin-bottom: 20px; }
        .form-box { background: #eef2f5; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: inline-block; width: 60px; font-weight: bold; color: #333; }
        input[type="text"], select { padding: 8px; width: 200px; border: 1px solid #ccc; border-radius: 4px; }
        .btn { padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; color: white; margin-top: 5px;}
        .btn-blue { background-color: #3498db; }
        .btn-blue:hover { background-color: #2980b9; }
        .btn-green { background-color: #2ecc71; }
        .btn-green:hover { background-color: #27ae60; }
        .btn-red { background-color: #e74c3c; text-decoration: none; display: inline-block; }
        .btn-red:hover { background-color: #c0392b; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: center; }
        th { background-color: #3498db; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .msg { color: #d35400; font-weight: bold; margin-bottom: 15px; text-align: center; padding: 10px; background: #fdebd0; border-radius: 5px;}
    </style>
</head>
<body>

<div class="container">
    <?php if(!empty($message)) echo "<div class='msg'>$message</div>"; ?>

    <?php 
    // 核心邏輯切換：檢查使用者瀏覽器裡有沒有我們發的 Cookie 通行證
    if(isset($_COOKIE['current_user'])): 
    ?>
        <h2>👋 歡迎回來，<?php echo htmlspecialchars($_COOKIE['current_user']); ?>！</h2>
        <a href="?action=logout" class="btn btn-red">登出系統</a>

        <h2 style="margin-top: 40px;">📊 系統內所有學生資料</h2>
        <?php
        $sql_select = "SELECT id, realname, gender FROM student";
        $result = $conn->query($sql_select);
        if ($result->num_rows > 0) {
            echo "<table><tr><th>ID</th><th>姓名 (Realname)</th><th>性別 (Gender)</th></tr>";
            while($row = $result->fetch_assoc()) {
                echo "<tr><td>{$row["id"]}</td><td>" . htmlspecialchars($row["realname"]) . "</td><td>" . htmlspecialchars($row["gender"]) . "</td></tr>";
            }
            echo "</table>";
        }
        ?>

    <?php 
    // 如果沒有 Cookie，顯示登錄與註冊表單
    else: 
    ?>
        <h2>🔐 登錄系統</h2>
        <div class="form-box">
            <form method="POST" action="">
                <div class="form-group">
                    <label>姓名：</label>
                    <input type="text" name="login_name" required placeholder="請輸入註冊時的姓名">
                </div>
                <input type="submit" name="login" value="登錄" class="btn btn-green">
            </form>
        </div>

        <h2>📝 新生註冊</h2>
        <div class="form-box">
            <form method="POST" action="">
                <div class="form-group">
                    <label>姓名：</label>
                    <input type="text" name="realname" required placeholder="請輸入真實姓名">
                </div>
                <div class="form-group">
                    <label>性別：</label>
                    <select name="gender">
                        <option value="男">男</option>
                        <option value="女">女</option>
                    </select>
                </div>
                <input type="submit" name="register" value="註冊帳號" class="btn btn-blue">
            </form>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
<?php $conn->close(); ?>