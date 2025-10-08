<?php
// admin/pending_orders.php - list orders placed by users
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../users/dashboard.php'); exit;
}

$page_title = 'Pending Orders';
$page_subtitle = 'Orders awaiting processing';
require_once __DIR__ . '/../users/include/layout.php';

$ordersFile = __DIR__ . '/../users/data/orders.json';
$orders = [];
if (file_exists($ordersFile)){
    $raw = file_get_contents($ordersFile);
    $arr = json_decode($raw, true);
    if (is_array($arr)) $orders = $arr;
}

?>
<div class="container-fluid">
    <div class="card-stub">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
            
        </div>

        <div style="overflow:auto">
            <table class="table table-striped table-hover table-bordered">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>FullName</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>GCash no.</th>
                        <th>Reference no.</th>
                        <th>Proof</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="10" class="text-center">No orders yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($o['id'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($o['fullname'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($o['contact'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($o['address'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($o['gcash'] ?? ''); ?></td>
                            <td style="width:140px;white-space:normal;word-break:break-word"><?php echo htmlspecialchars($o['reference'] ?? ''); ?></td>
                            <td style="width:120px">
                                <?php if (!empty($o['proof'])): ?>
                                    <a href="<?php echo htmlspecialchars($basePath . '/../assets/images/' . $o['proof']); ?>" target="_blank">
                                        <img src="<?php echo htmlspecialchars($basePath . '/../assets/images/' . $o['proof']); ?>" style="width:80px;height:60px;object-fit:cover;border-radius:4px">
                                    </a>
                                <?php else: ?>
                                    <div class="text-muted small">No proof</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($o['items']) && is_array($o['items'])): ?>
                                    <ul style="margin:0;padding-left:16px">
                                    <?php foreach ($o['items'] as $k => $it): ?>
                                        <li><?php echo htmlspecialchars(($it['title'] ?? 'Item') . ' x' . ($it['qty'] ?? 1)); ?></li>
                                    <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="small text-muted">No items</div>
                                <?php endif; ?>
                            </td>
                            <td class="order-status">
                                <?php $st = $o['status'] ?? 'pending';
                                    if ($st === 'accepted') echo '<span class="badge badge-success">Accepted</span>';
                                    elseif ($st === 'rejected') echo '<span class="badge badge-danger">Rejected</span>';
                                    else echo '<span class="badge badge-warning">Pending</span>';
                                ?>
                            </td>
                            <td class="order-action">
                                <?php if (($o['status'] ?? 'pending') === 'pending'): ?>
                                    <button class="btn btn-success btn-sm js-confirm" data-id="<?php echo htmlspecialchars($o['id']); ?>" style="padding:4px 8px;font-size:0.85rem;border-radius:4px">Confirm</button>
                                    <button class="btn btn-danger btn-sm js-reject" data-id="<?php echo htmlspecialchars($o['id']); ?>" style="padding:4px 8px;font-size:0.85rem;border-radius:4px;margin-left:6px">Reject</button>
                                    <button class="btn btn-primary btn-sm js-record-payment" data-id="<?php echo htmlspecialchars($o['id']); ?>" style="padding:4px 8px;font-size:0.85rem;border-radius:4px;margin-left:6px">Record Payment</button>
                                <?php else: ?>
                                    <button class="btn btn-primary btn-sm js-record-payment" data-id="<?php echo htmlspecialchars($o['id']); ?>" style="padding:4px 8px;font-size:0.85rem;border-radius:4px">Record Payment</button>
                                <?php endif; ?>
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
// Attach event listeners for confirm/reject buttons
(function(){
    function postStatus(id, status, btn){
        var fd = new FormData(); fd.append('id', id); fd.append('status', status);
        fetch('<?php echo htmlspecialchars($basePath . '/admin/update_order_status.php'); ?>', { method:'POST', body: fd })
        .then(r=>r.json()).then(function(j){
            if (j && j.success){
                // update badge and disable buttons
                var row = btn.closest('tr');
                var badgeCell = row.querySelector('td:nth-last-child(2)');
                if (badgeCell) badgeCell.innerHTML = status === 'accepted' ? '<span class="badge badge-success">Accepted</span>' : '<span class="badge badge-danger">Rejected</span>';
                var actionCell = row.querySelector('td:last-child'); if (actionCell) actionCell.innerHTML = '<span class="text-muted small">No actions</span>';
            } else {
                alert('Failed: ' + (j && j.error? j.error : 'unknown'));
            }
        }).catch(function(){ alert('Network error'); });
    }

    document.addEventListener('click', function(e){
        var t = e.target;
        if (t.matches('.js-confirm')){ e.preventDefault(); if (!confirm('Mark order as accepted?')) return; postStatus(t.getAttribute('data-id'),'accepted',t); }
        if (t.matches('.js-reject')){ e.preventDefault(); if (!confirm('Reject this order?')) return; postStatus(t.getAttribute('data-id'),'rejected',t); }
    });
})();
</script>

<!-- Record Payment Modal -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Record Payment</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="record-payment-form" enctype="multipart/form-data">
                    <input type="hidden" name="order_id" id="rp-order-id">
                    <div class="form-group"><label>Order ID</label><input type="text" id="rp-order-id-display" class="form-control" disabled></div>
                    <div class="form-group"><label>Grand Total</label><div id="rp-grand-total" class="font-weight-bold"></div></div>
                    <div class="form-group"><label>Remaining Balance</label><div id="rp-remaining" class="font-weight-bold text-danger"></div></div>
                      <div class="form-group"><label>Amount to record</label><input type="number" step="0.01" name="amount" id="rp-amount" class="form-control" required></div>
                      <div class="form-group"><label>Payment Type</label><select name="payment_type" id="rp-payment-type" class="form-control"><option value="downpayment">50% Downpayment</option><option value="full">Full Payment</option><option value="manual">Manual</option></select></div>
                      <div class="form-group"><label>Method</label><select name="method" id="rp-method" class="form-control"><option>COD</option><option>GCash</option><option>BankTransfer</option><option>manual</option></select></div>
                    <div class="form-group"><label>Reference (optional)</label><input type="text" name="ref" id="rp-ref" class="form-control"></div>
                    <div class="form-group"><label>Proof (optional)</label><input type="file" name="proof" id="rp-proof" accept="image/*" class="form-control-file"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" id="rp-submit" class="btn btn-primary">Save Payment</button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function(){
        // open modal and populate order balance
        document.addEventListener('click', function(e){
                var t = e.target;
                if (t.matches('.js-record-payment')){
                        var id = t.getAttribute('data-id');
                        if (!id) return;
                        // set order id
                        document.getElementById('rp-order-id').value = id;
                        document.getElementById('rp-order-id-display').value = id;
                            // STATIC demo mode: prefill with hardcoded values (no server call)
                            var demoTotal = 1515151.00; // hardcoded demo total
                            var demoRemaining = 757575.50; // hardcoded demo remaining (50%)
                            document.getElementById('rp-grand-total').textContent = '₱' + Number(demoTotal).toLocaleString('en-PH',{minimumFractionDigits:2});
                            document.getElementById('rp-remaining').textContent = '₱' + Number(demoRemaining).toLocaleString('en-PH',{minimumFractionDigits:2});
                            // default to downpayment (50%)
                            var ptype = document.getElementById('rp-payment-type'); if (ptype) ptype.value = 'downpayment';
                            document.getElementById('rp-amount').value = demoRemaining;
                            // wire payment type change to update amount (since this is demo mode, compute based on demoTotal)
                            var psel = document.getElementById('rp-payment-type');
                            if (psel) psel.addEventListener('change', function(){
                                var v = this.value;
                                var amt = v === 'downpayment' ? demoTotal * 0.5 : demoTotal;
                                document.getElementById('rp-amount').value = amt;
                                document.getElementById('rp-remaining').textContent = '₱' + Number(v === 'downpayment' ? demoTotal*0.5 : demoTotal).toLocaleString('en-PH',{minimumFractionDigits:2});
                            });
                            if (window.jQuery && typeof jQuery('#recordPaymentModal').modal === 'function') jQuery('#recordPaymentModal').modal('show');
                }
        });

        // submit payment
        document.getElementById('rp-submit').addEventListener('click', function(){
                var form = document.getElementById('record-payment-form');
                var fd = new FormData(form);
                // append recorded_by
                fd.append('recorded_by', '<?php echo addslashes($_SESSION['user_id'] ?? ''); ?>');
                    // STATIC demo: simulate successful save (no server call)
                    alert('Payment recorded (demo mode)');
                    if (window.jQuery && typeof jQuery('#recordPaymentModal').modal === 'function') jQuery('#recordPaymentModal').modal('hide');
                    // optionally highlight the row or reload
                    // location.reload();
        });
})();
</script>
