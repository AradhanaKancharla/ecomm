<?php
require __DIR__ . '/../includes/db.php';
session_start();

$error_message = "";

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['admin_id'] = $user['id'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error_message = "Invalid credentials or not an admin.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin.css">
    <style>
    .input-wrap { position: relative; }

    .input-wrap input.has-toggle { padding-right: 42px !important; }

    .input-wrap .toggle-pw {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        width: 28px;
        height: 28px;
        padding: 0;
        margin: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        border-radius: 6px;
        background: transparent;
        color: #9ca3af;
        cursor: pointer;
    }
    .input-wrap .toggle-pw:hover { color: #111827; background: #f3f4f6; }

    .input-wrap .toggle-pw svg {
        position: static;
        left: auto;
        top: auto;
        transform: none;
        width: 16px;
        height: 16px;
        pointer-events: none;
    }
   .input-wrap .toggle-pw .eye-on { display: none; }
.input-wrap .toggle-pw.visible .eye-off { display: none; }
.input-wrap .toggle-pw.visible .eye-on { display: block; }
</style>
</head>
<body class="auth">

    <div class="auth-card">
        <h2>Admin sign in</h2>
        <p class="auth-sub">Enter your credentials to continue.</p>

        <?php if (!empty($error_message)) : ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field">
                <label for="email">Email</label>
                <div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>
                    </svg>
                    <input type="email" name="email" id="email" placeholder="you@example.com" autocomplete="username" required>
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                    <input type="text" name="password" id="password" class="has-toggle" placeholder="Enter your password" autocomplete="current-password" required>

                    <button type="button" id="togglePw" aria-label="Hide password" title="Hide password"
                            style="position:absolute; right:8px; top:50%; transform:translateY(-50%); width:28px; height:28px; padding:0; margin:0; border:none; background:transparent; color:#6b7280; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                        <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                             style="position:static; transform:none; left:auto; top:auto; width:18px; height:18px; pointer-events:none;">
                            <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn btn-primary btn-block">Sign in</button>
        </form>
    </div>

<script>
var EYE_OPEN  = '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>';
var EYE_SLASH = '<path d="M17.94 17.94A10.1 10.1 0 0 1 12 19c-6 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94"/>' +
                '<path d="M9.9 4.24A9.1 9.1 0 0 1 12 4c6 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/>' +
                '<path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/>';

document.getElementById('togglePw').addEventListener('click', function () {
    var input = document.getElementById('password');
    var icon  = document.getElementById('eyeIcon');
    var hide  = input.type === 'text';

    input.type     = hide ? 'password' : 'text';
    icon.innerHTML = hide ? EYE_SLASH : EYE_OPEN;
    this.title     = hide ? 'Show password' : 'Hide password';
    this.setAttribute('aria-label', this.title);
});
</script>
</body>