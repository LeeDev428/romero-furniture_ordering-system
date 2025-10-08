<?php
// admin/customer_payments.php - list customer payments for admin
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../users/dashboard.php'); exit;
}

$page_title = 'Customer Payments';
$page_subtitle = 'Payments submitted by customers (downpayments and full payments)';
require_once __DIR__ . '/../users/include/layout.php';

$paymentsFile = __DIR__ . '/../users/data/payments.json';
$payments = [];
if (file_exists($paymentsFile)) {
    $raw = file_get_contents($paymentsFile);
    $payments = json_decode($raw, true) ?: [];
}

// load orders to look up fullname/contact/address by order_id
$ordersFile = __DIR__ . '/../users/data/orders.json';
$orders = [];
if (file_exists($ordersFile)){
    $rawo = file_get_contents($ordersFile);
    $arro = json_decode($rawo, true);
    if (is_array($arro)) $orders = $arro;
}
// build order lookup
$orderMap = [];
foreach ($orders as $o){ if (!empty($o['id'])) $orderMap[$o['id']] = $o; }

?>
<div class="container-fluid">
    <div class="card-stub">
        <h3 style="margin-top:0">Customer Payments</h3>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
            <div style="font-weight:600">Payments</div>
            <div style="min-width:320px;text-align:right">
                <input id="payments-search" class="form-control form-control-sm" placeholder="Search payments, order id, user, fullname, contact..." style="display:inline-block;width:320px" />
            </div>
        </div>

        <?php if (empty($payments)): ?>
            <div class="text-muted">No payments recorded yet.</div>
        <?php else: ?>
            <div style="overflow:auto;margin-top:12px">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Order ID</th>
                            <th>Fullname</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>When</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($p['id'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($p['order_id'] ?? ''); ?></td>
                                <?php
                                    $order = [];
                                    if (!empty($p['order_id']) && isset($orderMap[$p['order_id']])) $order = $orderMap[$p['order_id']];
                                ?>
                                <td><?php echo htmlspecialchars($order['fullname'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($order['contact'] ?? ''); ?></td>
                                <td style="max-width:220px;white-space:normal;word-break:break-word"><?php echo htmlspecialchars($order['address'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($p['user_email'] ?? ''); ?></td>
                                <td><?php echo '₱' . number_format(floatval($p['amount'] ?? 0), 2); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($p['type'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($p['status'] ?? 'pending')); ?></td>
                                <td><?php echo htmlspecialchars($p['placed_at'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php layout_footer();

// add a small client-side search/filter for the payments table
?>
<script>
(function(){
    var input = document.getElementById('payments-search');
    if (!input) return;
    input.addEventListener('input', function(){
        var q = this.value.trim().toLowerCase();
        var rows = document.querySelectorAll('table tbody tr');
        rows.forEach(function(r){
            var txt = r.textContent.toLowerCase();
            r.style.display = q === '' || txt.indexOf(q) !== -1 ? '' : 'none';
        });
    });
})();
</script>
