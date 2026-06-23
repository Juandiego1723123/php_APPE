<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

$stmt = $conn->prepare('SELECT nombre, apellido, username, email, streak, created_at FROM usuarios WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totalQuizzes = 0;
$sq = $conn->prepare('SELECT COUNT(*) FROM resultados WHERE usuario_id = ?');
$sq->bind_param('i', $uid);
$sq->execute();
$sq->bind_result($totalQuizzes);
$sq->fetch();
$sq->close();

$topicsDone = 0;
$td = $conn->prepare('SELECT COUNT(*) FROM progreso WHERE usuario_id = ? AND completado = 1');
$td->bind_param('i', $uid);
$td->execute();
$td->bind_result($topicsDone);
$td->fetch();
$td->close();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'edit_profile') {
        $nombre   = trim($_POST['nombre']   ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $username = trim($_POST['username'] ?? '');

        if (strlen($nombre) < 2 || strlen($apellido) < 2 || strlen($username) < 3) {
            $error = 'Please fill in all fields correctly.';
        } else {
            $chk = $conn->prepare('SELECT id FROM usuarios WHERE username = ? AND id != ?');
            $chk->bind_param('si', $username, $uid);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $error = 'Username already taken.';
            } else {
                $upd = $conn->prepare('UPDATE usuarios SET nombre=?, apellido=?, username=? WHERE id=?');
                $upd->bind_param('sssi', $nombre, $apellido, $username, $uid);
                $upd->execute();
                $upd->close();
                $_SESSION['nombre']   = $nombre;
                $_SESSION['username'] = $username;
                $success = 'Profile updated successfully.';
                $user['nombre']   = $nombre;
                $user['apellido'] = $apellido;
                $user['username'] = $username;
            }
            $chk->close();
        }
    }

    if ($_POST['action'] === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $newPw   = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $chk = $conn->prepare('SELECT password FROM usuarios WHERE id = ?');
        $chk->bind_param('i', $uid);
        $chk->execute();
        $chk->bind_result($hash);
        $chk->fetch();
        $chk->close();

        if (!password_verify($current, $hash)) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPw) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($newPw !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $newHash = password_hash($newPw, PASSWORD_DEFAULT);
            $upd = $conn->prepare('UPDATE usuarios SET password=? WHERE id=?');
            $upd->bind_param('si', $newHash, $uid);
            $upd->execute();
            $upd->close();
            $success = 'Password changed successfully.';
        }
    }
}

$initials  = strtoupper(substr($user['nombre'], 0, 1) . substr($user['apellido'], 0, 1));
$basePath  = '..';
$activeNav = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Profile — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="profile-page">

    <div class="page-header" style="padding-bottom:0">
        <a href="../dashboard/dashboard.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
        <h2 style="font-size:1.1rem">Profile</h2>
        <div style="width:40px"></div>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success" style="margin:12px 20px 0"><?= icon('shield-check', 16) ?> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-error" style="margin:12px 20px 0"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="profile-hero">
        <div class="profile-avatar-wrap"><?= $initials ?></div>
        <div class="profile-name"><?= htmlspecialchars($user['nombre'] . ' ' . $user['apellido']) ?></div>
        <div class="profile-email">@<?= htmlspecialchars($user['username']) ?> · <?= htmlspecialchars($user['email']) ?></div>

        <div style="display:flex;gap:24px;justify-content:center;margin-top:18px">
            <div style="text-align:center">
                <div style="font-size:1.2rem;font-weight:800"><?= $totalQuizzes ?></div>
                <div style="font-size:0.72rem;color:var(--text-secondary)">Quizzes</div>
            </div>
            <div style="width:1px;background:var(--border)"></div>
            <div style="text-align:center">
                <div style="font-size:1.2rem;font-weight:800"><?= $user['streak'] ?></div>
                <div style="font-size:0.72rem;color:var(--text-secondary)">Day Streak</div>
            </div>
            <div style="width:1px;background:var(--border)"></div>
            <div style="text-align:center">
                <div style="font-size:1.2rem;font-weight:800"><?= $topicsDone ?></div>
                <div style="font-size:0.72rem;color:var(--text-secondary)">Completed</div>
            </div>
        </div>
    </div>

    <div class="profile-options stagger">

        <button class="profile-option" onclick="openModal('editProfileModal')">
            <div class="profile-opt-icon"><?= icon('edit', 18) ?></div>
            <div class="profile-opt-text">
                <strong>Edit Profile</strong>
                <small>Update your name and username</small>
            </div>
            <span class="profile-opt-arrow"><?= icon('arrow-right', 14) ?></span>
        </button>

        <button class="profile-option" onclick="openModal('changePasswordModal')">
            <div class="profile-opt-icon"><?= icon('lock', 18) ?></div>
            <div class="profile-opt-text">
                <strong>Change Password</strong>
                <small>Update your password</small>
            </div>
            <span class="profile-opt-arrow"><?= icon('arrow-right', 14) ?></span>
        </button>

        <a href="../historial/progreso.php" class="profile-option">
            <div class="profile-opt-icon"><?= icon('chart', 18) ?></div>
            <div class="profile-opt-text">
                <strong>Progress</strong>
                <small>View your learning progress</small>
            </div>
            <span class="profile-opt-arrow"><?= icon('arrow-right', 14) ?></span>
        </a>

        <a href="../historial/historial.php" class="profile-option">
            <div class="profile-opt-icon"><?= icon('history', 18) ?></div>
            <div class="profile-opt-text">
                <strong>Quiz History</strong>
                <small>See your past quiz results</small>
            </div>
            <span class="profile-opt-arrow"><?= icon('arrow-right', 14) ?></span>
        </a>

        <div class="profile-option" style="cursor:default;opacity:0.5">
            <div class="profile-opt-icon"><?= icon('trophy', 18) ?></div>
            <div class="profile-opt-text">
                <strong>Achievements</strong>
                <small>Coming soon</small>
            </div>
            <span class="profile-opt-arrow"><?= icon('arrow-right', 14) ?></span>
        </div>

        <a href="../auth/logout.php" class="profile-option danger">
            <div class="profile-opt-icon" style="color:var(--red)"><?= icon('logout', 18) ?></div>
            <div class="profile-opt-text">
                <strong>Log Out</strong>
                <small>Sign out of your account</small>
            </div>
            <span class="profile-opt-arrow"><?= icon('arrow-right', 14) ?></span>
        </a>

    </div>

    <p style="text-align:center;color:var(--text-muted);font-size:0.72rem;padding:20px">
        Member since <?= date('F Y', strtotime($user['created_at'])) ?>
    </p>

</div>

<!-- Edit Profile Modal -->
<div class="modal-overlay" id="editProfileModal">
    <div class="modal">
        <div class="modal-handle"></div>
        <h3 class="modal-title">Edit Profile</h3>
        <form method="POST" style="display:flex;flex-direction:column;gap:16px">
            <input type="hidden" name="action" value="edit_profile">
            <div class="form-group">
                <label class="form-label">First Name</label>
                <div class="input-wrapper">
                    <span class="input-icon"><?= icon('user-line', 18) ?></span>
                    <input type="text" name="nombre" class="form-input"
                           value="<?= htmlspecialchars($user['nombre']) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Last Name</label>
                <div class="input-wrapper">
                    <span class="input-icon"><?= icon('user-line', 18) ?></span>
                    <input type="text" name="apellido" class="form-input"
                           value="<?= htmlspecialchars($user['apellido']) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Username</label>
                <div class="input-wrapper">
                    <span class="input-icon"><?= icon('at-sign', 18) ?></span>
                    <input type="text" name="username" class="form-input"
                           value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('editProfileModal')">Cancel</button>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal-overlay" id="changePasswordModal">
    <div class="modal">
        <div class="modal-handle"></div>
        <h3 class="modal-title">Change Password</h3>
        <form method="POST" style="display:flex;flex-direction:column;gap:16px">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <div class="input-wrapper">
                    <span class="input-icon"><?= icon('lock', 18) ?></span>
                    <input type="password" name="current_password" class="form-input"
                           placeholder="Enter current password" required>
                    <button type="button" class="toggle-password"><?= icon('eye', 18) ?></button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">New Password</label>
                <div class="input-wrapper">
                    <span class="input-icon"><?= icon('lock', 18) ?></span>
                    <input type="password" name="new_password" class="form-input"
                           placeholder="Min 6 characters" required>
                    <button type="button" class="toggle-password"><?= icon('eye', 18) ?></button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <div class="input-wrapper">
                    <span class="input-icon"><?= icon('lock', 18) ?></span>
                    <input type="password" name="confirm_password" class="form-input"
                           placeholder="Repeat new password" required>
                    <button type="button" class="toggle-password"><?= icon('eye', 18) ?></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('changePasswordModal')">Cancel</button>
        </form>
    </div>
</div>

<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
</body>
</html>
