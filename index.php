<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "shop");
if (!$conn) { die("ต่อฐานข้อมูลไม่ได้"); }

// สมัครสมาชิก
if(isset($_POST['register'])){
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    mysqli_query($conn,"INSERT INTO users (username,password)
    VALUES ('$username','$password')");
    echo "สมัครสำเร็จ<br>";
}

// ล็อกอิน
if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $result = mysqli_query($conn,"SELECT * FROM users WHERE username='$username'");
    $user = mysqli_fetch_assoc($result);

    if($user && password_verify($password,$user['password'])){
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
    } else {
        echo "ล็อกอินไม่สำเร็จ<br>";
    }
}

// ออกจากระบบ
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: shop.php");
}

// ซื้อสินค้า
if(isset($_GET['buy']) && isset($_SESSION['user_id'])){
    $product_id = $_GET['buy'];
    $user_id = $_SESSION['user_id'];

    $check = mysqli_query($conn,"SELECT stock FROM products WHERE id=$product_id");
    $data = mysqli_fetch_assoc($check);

    if($data['stock'] > 0){

        mysqli_query($conn,"INSERT INTO orders (user_id) VALUES ($user_id)");
        $order_id = mysqli_insert_id($conn);

        mysqli_query($conn,"
        INSERT INTO order_items (order_id, product_id, quantity)
        VALUES ($order_id, $product_id, 1)
        ");

        mysqli_query($conn,"
        UPDATE products SET stock = stock - 1 WHERE id=$product_id
        ");
    }
}

// ======= HTML เริ่มตรงนี้ =======
?>

<h1>ร้านค้า</h1>

<?php if(!isset($_SESSION['user_id'])){ ?>

<h2>สมัครสมาชิก</h2>
<form method="POST">
<input type="text" name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button name="register">สมัคร</button>
</form>

<h2>เข้าสู่ระบบ</h2>
<form method="POST">
<input type="text" name="username" required>
<input type="password" name="password" required>
<button name="login">ล็อกอิน</button>
</form>

<?php } else { ?>

<h3>ยินดีต้อนรับ <?php echo $_SESSION['username']; ?></h3>
<a href="?logout=1">ออกจากระบบ</a>
<hr>

<h2>สินค้า</h2>

<?php
$result = mysqli_query($conn,"SELECT * FROM products");
while($row = mysqli_fetch_assoc($result)){
    echo "<b>".$row['name']."</b><br>";
    echo "ราคา ".$row['price']." บาท<br>";
    echo "เหลือ ".$row['stock']." ชิ้น<br>";
    if($row['stock'] > 0){
        echo "<a href='?buy=".$row['id']."'>ซื้อ</a>";
    } else {
        echo "สินค้าหมด";
    }
    echo "<hr>";
}
?>

<h2>ประวัติการซื้อ</h2>

<?php
$user_id = $_SESSION['user_id'];
$result = mysqli_query($conn,"
SELECT orders.order_date, products.name
FROM orders
JOIN order_items ON orders.id = order_items.order_id
JOIN products ON order_items.product_id = products.id
WHERE orders.user_id = $user_id
ORDER BY orders.order_date DESC
");

while($row = mysqli_fetch_assoc($result)){
    echo "วันที่ ".$row['order_date']." - ".$row['name']."<br>";
}
?>

<?php } ?>