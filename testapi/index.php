<?php
include 'config.php';
if(isset($_SESSION['UID'])){
    header("Location: dashboard.php");
    exit;
}

$response = [];
if(isset($_POST['login'])){
    $account = trim($_POST['account']);
    $password = trim($_POST['password']);

    $sql  = "SELECT uid, account, passwd, Point 
             FROM usertbl 
             WHERE LTRIM(RTRIM(account)) = ? AND LTRIM(RTRIM(passwd)) = ?";
    $stmt = odbc_prepare($Get_User, $sql);
    $exec = odbc_execute($stmt, [$account, $password]);

    if($exec && ($data = odbc_fetch_array($stmt))){
        $_SESSION["UID"]      = $data['uid'];
        $_SESSION["username"] = $data['account'];
        $_SESSION["Point"]    = $data['Point'];
        header("Location: dashboard.php");
        exit;
    } else {
        $response['message'] = "Account atau password salah";
    }
}
?>
<form method="POST">
    <input type="text" name="account" placeholder="User ID" required>
    <input type="password" name="password" placeholder="Password" required>
    <button name="login">Login</button>
</form>
<?php if(isset($response['message'])) echo "<p>".$response['message']."</p>"; ?>
