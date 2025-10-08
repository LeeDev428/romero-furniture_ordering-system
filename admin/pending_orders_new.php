<?php
// admin/pending_orders.php - Display real orders from database
session_start();
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../users/dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$page_title = 'Pending Orders';
$page_subtitle = 'Orders awaiting processing';
$current = 'pending_orders.php';
require_once __DIR__ . '/../users/include/layout.php';

// Load orders from database with user information and items
$orders = [];
try {
    $sql = "SELECT o.*, u.username, u.email,
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC";
    $stmt = $pdo->query($sql);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Load items for each order
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("SELECT oi.*, p.filename 
                              FROM order_items oi 
                              LEFT JOIN products p ON oi.product_id = p.id 
                              WHERE oi.order_id = ?");
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    error_log("Error loading orders: " . $e->getMessage());
}
?>

<div class="container-fluid">
    <div class="card-stub">
        <div id="msg" class="alert" style="display:none"></div>

        <div style="overflow:auto">
            <table class="table table-striped table-hover table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>GCash No.</th>
                        <th>Reference No.</th>
                        <th>Proof</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th style="width:200px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="12" class="text-center text-muted py-4">No orders yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): 
                        $status = $o['status'] ?? 'pending';
                        $badgeClass = [
                            'pending' => 'warning',
                            'processing' => 'info',
                            'confirmed' => 'primary',
                            'shipped' => 'info',
                            'delivered' => 'success',
                            'cancelled' => 'danger'
                        ][$status] ?? 'secondary';
                    ?>
                    <tr data-order-id="<?php echo htmlspecialchars($o['id']); ?>">
                        <td><strong><?php echo htmlspecialchars($o['id']); ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($o['fullname']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($o['user_email'] ?? $o['email'] ?? ''); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($o['contact']); ?></td>
                        <td style="max-width:200px;white-space:normal">
                            <small><?php echo htmlspecialchars($o['address']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($o['gcash_number'] ?? 'N/A'); ?></td>
                        <td style="max-width:120px;word-break:break-all">
                            <small><?php echo htmlspecialchars($o['reference_number'] ?? 'N/A'); ?></small>
                        </td>
                        <td>
                            <?php if (!empty($o['proof_image'])): ?>
                                <a href="<?php echo htmlspecialchars($basePath . '/../assets/images/proofs/' . $o['proof_image']); ?>" target="_blank">
                                    <img src="<?php echo htmlspecialchars($basePath . '/../assets/images/proofs/' . $o['proof_image']); ?>" 
                                         style="width:80px;height:60px;object-fit:cover;border-radius:4px" 
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                                    <div class="text-muted small" style="display:none">Invalid</div>
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">No proof</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($o['items']) && is_array($o['items'])): ?>
                                <ul style="margin:0;padding-left:16px;font-size:0.85rem">
                                <?php foreach ($o['items'] as $item): ?>
                                    <li><?php echo htmlspecialchars($item['title']); ?> × <?php echo $item['quantity']; ?></li>
                                <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted small">No items</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong>₱<?php echo number_format($o['total_amount'], 2); ?></strong><br>
                            <small class="text-muted">Paid: ₱<?php echo number_format($o['amount_paid'], 2); ?></small>
                        </td>
                        <td class="order-status">
                            <span class="badge badge-<?php echo $badgeClass; ?>">
                                <?php echo strtoupper($status); ?>
                            </span>
                        </td>
                        <td style="white-space:nowrap">
                            <small><?php echo date('M d, Y', strtotime($o['created_at'])); ?></small>
                        </td>
                        <td class="order-action">
                            <?php if ($status === 'pending'): ?>
                                <button class="btn btn-success btn-sm js-update-status" data-id="<?php echo htmlspecialchars($o['id']); ?>" data-status="confirmed" title="Confirm Order">
                                    <i class="fa fa-check"></i> Confirm
                                </button>
                                <button class="btn btn-danger btn-sm js-update-status" data-id="<?php echo htmlspecialchars($o['id']); ?>" data-status="cancelled" title="Cancel Order">
                                    <i class="fa fa-times"></i> Cancel
                                </button>
                            <?php elseif ($status === 'confirmed'): ?>
                                <button class="btn btn-info btn-sm js-update-status" data-id="<?php echo htmlspecialchars($o['id']); ?>" data-status="shipped" title="Mark as Shipped">
                                    <i class="fa fa-truck"></i> Ship
                                </button>
                            <?php elseif ($status === 'shipped'): ?>
                                <button class="btn btn-success btn-sm js-update-status" data-id="<?php echo htmlspecialchars($o['id']); ?>" data-status="delivered" title="Mark as Delivered">
                                    <i class="fa fa-check-circle"></i> Deliver
                                </button>
                            <?php else: ?>
                                <span class="text-muted small">No actions</span>
                            <?php endif; ?>
                            <button class="btn btn-primary btn-sm js-record-payment" data-id="<?php echo htmlspecialchars($o['id']); ?>" title="Record Payment">
                                <i class="fa fa-money-bill"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Record Payment Modal -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Record Payment</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="paymentForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="payment_order_id" name="order_id">
                    
                    <div class="form-group">
                        <label>Order ID</label>
                        <input type="text" id="payment_order_display" class="form-control" readonly>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <label>Total Amount</label>
                            <div id="payment_total" class="form-control-plaintext font-weight-bold">₱0.00</div>
                        </div>
                        <div class="col-md-6">
                            <label>Amount Paid</label>
                            <div id="payment_paid" class="form-control-plaintext font-weight-bold text-success">₱0.00</div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Remaining Balance</label>
                        <div id="payment_remaining" class="form-control-plaintext font-weight-bold text-danger">₱0.00</div>
                    </div>
                    
                    <div class="form-group">
                        <label>Amount to Record <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="payment_amount" class="form-control" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Payment Method</label>
                            <select name="method" class="form-control">
                                <option value="GCash">GCash</option>
                                <option value="COD">Cash on Delivery</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cash">Cash</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Reference Number</label>
                            <input type="text" name="reference" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Proof of Payment</label>
                        <input type="file" name="proof" class="form-control-file" accept="image/*">
                    </div>
                    
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php layout_footer(); ?>

<script>
$(document).ready(function() {
    // Update order status
    $(document).on('click', '.js-update-status', function() {
        var id = $(this).data('id');
        var status = $(this).data('status');
        var statusNames = {
            'confirmed': 'confirm',
            'cancelled': 'cancel',
            'shipped': 'mark as shipped',
            'delivered': 'mark as delivered'
        };
        
        if (!confirm('Are you sure you want to ' + statusNames[status] + ' this order?')) return;
        
        $.post('update_order_status.php', { 
            order_id: id, 
            status: status 
        }, function(res) {
            if (res.success) {
                showMsg(res.message, 'success');
                setTimeout(function() { location.reload(); }, 1000);
            } else {
                showMsg(res.message || 'Failed to update order', 'danger');
            }
        }, 'json').fail(function() {
            showMsg('Network error', 'danger');
        });
    });
    
    // Record payment modal
    $(document).on('click', '.js-record-payment', function() {
        var orderId = $(this).data('id');
        
        // Fetch order details
        $.post('get_order_balance.php', { order_id: orderId }, function(res) {
            if (res.success) {
                $('#payment_order_id').val(orderId);
                $('#payment_order_display').val(orderId);
                $('#payment_total').text('₱' + Number(res.total_amount).toLocaleString('en-PH', {minimumFractionDigits: 2}));
                $('#payment_paid').text('₱' + Number(res.amount_paid).toLocaleString('en-PH', {minimumFractionDigits: 2}));
                $('#payment_remaining').text('₱' + Number(res.balance).toLocaleString('en-PH', {minimumFractionDigits: 2}));
                $('#payment_amount').val(res.balance);
                $('#recordPaymentModal').modal('show');
            } else {
                showMsg(res.message || 'Failed to load order details', 'danger');
            }
        }, 'json').fail(function() {
            showMsg('Network error', 'danger');
        });
    });
    
    // Submit payment
    $('#paymentForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        
        $.ajax({
            url: 'add_payment.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    $('#recordPaymentModal').modal('hide');
                    showMsg(res.message, 'success');
                    setTimeout(function() { location.reload(); }, 1000);
                } else {
                    showMsg(res.message || 'Failed to record payment', 'danger');
                }
            },
            error: function() {
                showMsg('Network error', 'danger');
            }
        });
    });
    
    function showMsg(msg, type) {
        $('#msg').removeClass('alert-success alert-danger alert-warning')
               .addClass('alert-' + type)
               .text(msg)
               .show();
        $('html, body').animate({ scrollTop: 0 }, 'fast');
        setTimeout(function() { $('#msg').fadeOut(); }, 4000);
    }
});
</script>
