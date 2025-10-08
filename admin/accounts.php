<?php
// admin/accounts.php - list user accounts for admin
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../users/dashboard.php'); exit;
}

$page_title = 'Accounts';
$page_subtitle = 'Manage user accounts';
require_once __DIR__ . '/../users/include/layout.php';

$usersFile = __DIR__ . '/../users/data/users.json';
$users = [];
if (file_exists($usersFile)) {
    $raw = file_get_contents($usersFile);
    $arr = json_decode($raw, true);
    if (is_array($arr)) $users = $arr;
}

?>
<div class="container-fluid">
    <div class="card-stub">
        <div style="display:flex;justify-content:flex-start;align-items:center;margin-bottom:12px">
            <h3 style="margin:0">User Accounts</h3>
        </div>

        <div style="overflow:auto">
            <table class="table table-striped table-hover table-bordered">
                <thead>
                    <tr><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php
                // Only list non-admin users (customers) and skip archived accounts.
                $customers = [];
                foreach ($users as $email => $u) {
                    $role = $u['role'] ?? 'user';
                    if (strtolower($role) === 'admin') continue;
                    if (!empty($u['archived'])) continue; // skip archived accounts
                    $customers[$email] = $u;
                }

                if (empty($customers)): ?>
                    <tr>
                        <td colspan="5" class="text-center" style="padding:40px">
                            <div style="opacity:.9">
                                <h5 style="margin-bottom:8px">No customer accounts</h5>
                                <p class="text-muted" style="margin:0">There are no non-admin user accounts yet.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $email => $u): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($u['username'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))); ?></td>
                            <td><?php echo htmlspecialchars($email); ?></td>
                            <td><?php echo htmlspecialchars($u['role'] ?? 'user'); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning archive-user" data-email="<?php echo htmlspecialchars($email); ?>">Archive</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php layout_footer(); ?>

<script>
document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.archive-user').forEach(function(btn){
        btn.addEventListener('click', function(){
            if (!confirm('Archive this user? They will be hidden from the accounts list.')) return;
            var email = this.getAttribute('data-email');
            var row = this.closest('tr');
            var fd = new FormData(); fd.append('email', email);
            fetch('archive_user.php', { method: 'POST', body: fd }).then(function(res){ return res.json(); }).then(function(json){
                if (json && json.success){
                    if (row && row.parentNode) row.parentNode.removeChild(row);
                } else {
                    alert('Failed to archive user: ' + (json && json.error ? json.error : 'Unknown error'));
                }
            }).catch(function(){ alert('Network error while archiving user.'); });
        });
    });
});
</script>
