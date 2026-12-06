<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../includes/db.php';

$error = "";
$id = isset($_POST['id']) ? (int) $_POST['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);

// Load the product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: manage_products.php");
    exit();
}

// Save changes
if (isset($_POST['update_product'])) {
    $name        = trim($_POST['name']);
    $price       = (float) $_POST['price'];
    $description = trim($_POST['description']);
    $stock = max(0, (int) $_POST['stock']);
    $image       = $product['image'];   // keep old cover by default

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed)) {
            $image = time() . "_" . preg_replace('/[^A-Za-z0-9._-]/', '', basename($_FILES['image']['name']));
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . "/../images/" . $image);
        } else {
            $error = "Only JPG, PNG, GIF or WEBP images are allowed.";
        }
    }

    if ($error === "") {
        $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, description = ?, image = ?, stock = ? WHERE id = ?");
        $stmt->bind_param("sdssii", $name, $price, $description, $image, $stock, $id);
        $stmt->execute();
        $stmt->close();

        header("Location: manage_products.php");
        exit();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <a href="dashboard.php" class="brand">
            <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            </svg>
            Bookstore Admin
        </a>
        <nav class="top-actions">
            <a href="dashboard.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="manage_products.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                <span>Books</span>
            </a>
            <a href="orders.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg>
                <span>Orders</span>
            </a>
            <a href="logout.php" class="nav-link">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                <span>Logout</span>
            </a>
        </nav>
    </div>
</header>

<main class="page">
    <div class="form-wrap">
        <div class="page-head">
            <div>
                <h2>Edit book</h2>
                <p>ID #<?= (int) $product['id']; ?></p>
            </div>
        </div>

        <?php if ($error !== "") : ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-card">
            <input type="hidden" name="id" value="<?= (int) $product['id']; ?>">

            <div class="form-grid">

                <div class="cover-col">
                    <div class="cover-preview" id="preview">
                        <?php if (!empty($product['image'])) : ?>
                            <img src="../images/<?= htmlspecialchars($product['image']); ?>" alt="Current cover">
                        <?php else : ?>
                            No cover
                        <?php endif; ?>
                    </div>
                    <label class="btn btn-secondary upload-btn">
                        <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/></svg>
                        Change cover
                        <input type="file" name="image" id="image" accept="image/*">
                    </label>
                    <p class="hint">Leave empty to keep the current cover</p>
                </div>

                <div>
                    <div class="field">
                        <label for="name">Title</label>
                        <input type="text" name="name" id="name" value="<?= htmlspecialchars($product['name']); ?>" required>
                    </div>
                    <div class="field">
                        <label for="price">Price ($)</label>
                        <input type="number" step="0.01" min="0" name="price" id="price" value="<?= htmlspecialchars($product['price']); ?>" required>
                    </div>
                    <div class="field">
                        <label for="stock">Stock quantity</label>
                        <input type="number" min="0" name="stock" id="stock" value="<?= (int) $product['stock']; ?>" required>
                    </div>
                    <div class="field">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" required><?= htmlspecialchars($product['description']); ?></textarea>
                    </div>
                    <div class="btn-row">
                        <a href="manage_products.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" name="update_product" class="btn btn-primary">Save changes</button>
                    </div>
                </div>

            </div>
        </form>
    </div>
</main>

<script>
document.getElementById('image').addEventListener('change', function () {
    var box = document.getElementById('preview');
    if (this.files && this.files[0]) {
        var img = document.createElement('img');
        img.src = URL.createObjectURL(this.files[0]);
        box.innerHTML = '';
        box.appendChild(img);
    }
});
</script>

</body>
</html>