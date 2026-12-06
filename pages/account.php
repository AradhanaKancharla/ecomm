<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../includes/db.php';

$user_id = (int) $_SESSION['user_id'];
$msg = $msg_type = $pw_msg = $pw_type = "";

// Save name
if (isset($_POST['save_profile'])) {
    $name = trim($_POST['name']);
    $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $stmt->bind_param("si", $name, $user_id);
    $stmt->execute();
    $stmt->close();
    $msg = "Profile updated.";
    $msg_type = "success";
}

// Change password
if (isset($_POST['change_password'])) {
    $current = $_POST['current'];
    $new     = $_POST['new'];
    $confirm = $_POST['confirm'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || !password_verify($current, $row['password'])) {
        $pw_msg = "Current password is incorrect.";
        $pw_type = "error";
    } elseif (strlen($new) < 6) {
        $pw_msg = "New password must be at least 6 characters.";
        $pw_type = "error";
    } elseif ($new !== $confirm) {
        $pw_msg = "New passwords do not match.";
        $pw_type = "error";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $user_id);
        $stmt->execute();
        $stmt->close();
        $pw_msg = "Password changed.";
        $pw_type = "success";
    }
}

function count_of($conn, $sql, $uid) {
    $s = $conn->prepare($sql);
    $s->bind_param("i", $uid);
    $s->execute();
    $n = (int) $s->get_result()->fetch_row()[0];
    $s->close();
    return $n;
}

$stmt = $conn->prepare("SELECT email, name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$orders_n   = count_of($conn, "SELECT COUNT(*) FROM orders WHERE user_id = ?", $user_id);
$wishlist_n = count_of($conn, "SELECT COUNT(*) FROM wishlist WHERE user_id = ?", $user_id);
$cart_n     = count_of($conn, "SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?", $user_id);

$base = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/store_header.php'; ?>

<main class="page narrow">
    <div class="page-head">
        <div>
            <h2>Hello, <?= htmlspecialchars($user['name'] ?: $user['email']); ?></h2>
            <p>Your account overview.</p>
        </div>
        <a href="../shop.php" class="btn btn-primary btn-sm">Browse books</a>
    </div>

    <div class="acct-stats">
        <a href="orders.php" class="acct-stat"><div class="label">Orders</div><div class="num"><?= $orders_n; ?></div></a>
        <a href="wishlist.php" class="acct-stat"><div class="label">Wishlist</div><div class="num"><?= $wishlist_n; ?></div></a>
        <a href="cart.php" class="acct-stat"><div class="label">Items in cart</div><div class="num"><?= $cart_n; ?></div></a>
    </div>

    <div class="panel-grid">
        <section class="panel">
            <h3>Profile</h3>
            <p class="sub">Update how your name appears.</p>
            <?php if ($msg) : ?><div class="alert alert-<?= $msg_type; ?>"><?= htmlspecialchars($msg); ?></div><?php endif; ?>
            <form method="POST">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" value="<?= htmlspecialchars($user['email']); ?>" disabled>
                </div>
                <div class="field">
                    <label for="name">Name</label>
                    <input type="text" name="name" id="name" value="<?= htmlspecialchars($user['name'] ?? ''); ?>" placeholder="Your name">
                </div>
                <button type="submit" name="save_profile" class="btn btn-primary">Save changes</button>
            </form>
        </section>

        <section class="panel">
            <h3>Change password</h3>
            <p class="sub">Use at least 6 characters.</p>
            <?php if ($pw_msg) : ?><div class="alert alert-<?= $pw_type; ?>"><?= htmlspecialchars($pw_msg); ?></div><?php endif; ?>
            <form method="POST">
                <div class="field">
                    <label for="current">Current password</label>
                    <input type="password" name="current" id="current" autocomplete="current-password" required>
                </div>
                <div class="field">
                    <label for="new">New password</label>
                    <input type="password" name="new" id="new" autocomplete="new-password" required>
                </div>
                <div class="field">
                    <label for="confirm">Confirm new password</label>
                    <input type="password" name="confirm" id="confirm" autocomplete="new-password" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">Update password</button>
            </form>
        </section>
    </div>
</main>

<footer class="site-footer">&copy; <?= date('Y'); ?> Bookstore. All rights reserved.</footer>

</body>
</html>