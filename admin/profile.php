<?php
// admin/profile.php - edit admin profile (simple, session-backed)
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../users/dashboard.php'); exit;
}

$page_title = 'Profile Settings';
$page_subtitle = 'Edit your account details';
require_once __DIR__ . '/../users/include/layout.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // basic processing: update session and optionally save avatar
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username) $_SESSION['username'] = $username;
    if ($first) $_SESSION['first_name'] = $first;
    if ($last) $_SESSION['last_name'] = $last;
    if ($email) $_SESSION['email'] = $email;
    // NOTE: this demo stores no real user DB; password change is a no-op here

    // handle avatar upload
    if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['avatar']['tmp_name'];
        $orig = basename($_FILES['avatar']['name']);
        $ext = pathinfo($orig, PATHINFO_EXTENSION);
        $safe = preg_replace('/[^a-z0-9\-_.]/i','-', pathinfo($orig, PATHINFO_FILENAME));
        $newName = $safe . '-' . time() . '.' . $ext;
        $destDir = __DIR__ . '/../assets/images/';
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        if (move_uploaded_file($tmp, $destDir . $newName)) {
            $_SESSION['avatar'] = $newName;
            $msg = 'Profile updated.';
        } else {
            $msg = 'Profile updated, but avatar upload failed.';
        }
    } else {
        if (!$msg) $msg = 'Profile updated.';
    }
}

$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';
$first = $_SESSION['first_name'] ?? '';
$last = $_SESSION['last_name'] ?? '';
$avatar = $_SESSION['avatar'] ?? '';

?>
<div class="container-fluid">
    <div class="card-stub">
        <?php if ($msg): ?>
            <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="adminProfileForm">
            <div class="form-row" style="display:flex;gap:12px;flex-wrap:wrap">
                <div style="flex:1;min-width:260px">
                    <label>Username</label>
                    <input class="form-control" name="username" value="<?php echo htmlspecialchars($username); ?>">
                </div>
                <div style="width:180px">
                    <label>First Name</label>
                    <input class="form-control" name="first_name" value="<?php echo htmlspecialchars($first); ?>">
                </div>
                <div style="width:180px">
                    <label>Last Name</label>
                    <input class="form-control" name="last_name" value="<?php echo htmlspecialchars($last); ?>">
                </div>
                <div style="width:260px">
                    <label>Email</label>
                    <input class="form-control" name="email" value="<?php echo htmlspecialchars($email); ?>">
                </div>
            </div>

            <div style="margin-top:12px;display:flex;gap:12px;align-items:flex-start">
                <div style="width:140px;flex:0 0 140px">
                    <label class="d-block">Avatar</label>
                    <div style="width:120px;height:120px;border:1px solid #eee;border-radius:6px;overflow:hidden;display:flex;align-items:center;justify-content:center;background:#fff">
                        <?php if ($avatar): ?>
                            <img id="avatarPreview" src="<?php echo htmlspecialchars($basePath . '/../assets/images/' . $avatar); ?>" style="max-width:100%;max-height:100%">
                        <?php else: ?>
                            <div id="avatarPreviewPlaceholder" class="text-muted small">No avatar</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="flex:1">
                    <label>Change Avatar</label>
                    <input type="file" name="avatar" id="avatarInput" accept="image/*" class="form-control">
                    <small class="form-text text-muted">PNG/JPG preferred. Max 2MB recommended.</small>

                    <div style="margin-top:12px">
                        <label>New Password (optional)</label>
                        <input class="form-control" type="password" name="password" placeholder="Leave blank to keep current password">
                    </div>

                    <div style="margin-top:12px;text-align:right">
                        <button class="btn btn-secondary" type="reset">Reset</button>
                        <button class="btn btn-primary" type="submit">Save Changes</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// preview avatar
(function(){
    var inp = document.getElementById('avatarInput');
    var prev = document.getElementById('avatarPreview');
    var placeholder = document.getElementById('avatarPreviewPlaceholder');
    if (inp) inp.addEventListener('change', function(){
        var f = this.files && this.files[0];
        if (f) {
            var r = new FileReader();
            r.onload = function(e){
                if (!prev) {
                    var img = document.createElement('img'); img.id='avatarPreview'; img.style.maxWidth='100%'; img.style.maxHeight='100%';
                    var cont = placeholder ? placeholder.parentNode : null;
                    if (cont) cont.innerHTML=''; cont && cont.appendChild(img);
                    prev = document.getElementById('avatarPreview');
                }
                prev.src = e.target.result; if (placeholder) placeholder.style.display='none';
            };
            r.readAsDataURL(f);
        }
    });
})();
</script>

<?php layout_footer();

?>
