<?php
// admin/inventory.php - simple product management view for admin
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../users/dashboard.php');
    exit;
}

$page_title = 'Inventory Management';
$page_subtitle = 'Manage your product catalog and inventory';
$page_actions = '<button id="addProductBtn" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add New Product</button>';
$current = 'inventory.php';
require_once __DIR__ . '/../users/include/layout.php';
require_once __DIR__ . '/../config/database.php';

// Load products from database
$products = [];
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get distinct categories
    $stmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    error_log("Error loading products: " . $e->getMessage());
    $products = [];
    $categories = [];
}
?>

<div class="container-fluid">
    <div class="card-stub">
        <!-- Success/Error Messages -->
        <div id="messageArea" style="display:none" class="alert" role="alert"></div>

        <div class="mb-3 p-3" style="background:#f8fafb;border-radius:6px">
            <div class="form-row" style="display:flex;gap:8px;align-items:center">
                <div style="flex:1">
                    <input id="searchInput" class="form-control" placeholder="Search products...">
                </div>
                <div>
                    <select id="categoryFilter" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <select id="stockFilter" class="form-control">
                        <option value="">All Stock Levels</option>
                        <option value="low">Low Stock (&lt;= min)</option>
                        <option value="out">Out of Stock</option>
                    </select>
                </div>
            </div>
        </div>

        <div style="overflow:auto">
            <table class="table table-striped table-hover table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th style="width:64px">Image</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Barcode</th>
                        <th>Price</th>
                        <th style="width:90px">Stock</th>
                        <th style="width:90px">Min Stock</th>
                        <th>Status</th>
                        <th style="width:150px">Actions</th>
                    </tr>
                </thead>
                <tbody id="productsTableBody">
                    <?php foreach ($products as $p):
                        $stock = (int)($p['stock'] ?? 0);
                        $min = (int)($p['min_stock'] ?? 5);
                        $stockClass = $stock <= 0 ? 'OUT' : ($stock <= $min ? 'LOW' : 'NORMAL');
                    ?>
                    <tr data-product-id="<?php echo $p['id']; ?>" 
                        data-category="<?php echo htmlspecialchars($p['category']); ?>"
                        data-stock="<?php echo $stock; ?>"
                        data-min-stock="<?php echo $min; ?>">
                        <td>
                            <?php if (!empty($p['filename'])): ?>
                                <img src="<?php echo htmlspecialchars($basePath . '/../assets/images/' . $p['filename']); ?>" 
                                     style="width:56px;height:56px;object-fit:cover;border-radius:4px"
                                     onerror="this.src='<?php echo htmlspecialchars($basePath . '/../assets/images/hero-placeholder.jpg'); ?>'">
                            <?php else: ?>
                                <div style="width:56px;height:56px;background:#f1f1f1;border-radius:4px;display:flex;align-items:center;justify-content:center">
                                    <i class="fa fa-image text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:700"><?php echo htmlspecialchars($p['title']); ?></div>
                            <?php if (!empty($p['description'])): ?>
                                <div class="text-muted small"><?php echo htmlspecialchars(substr($p['description'], 0, 50)) . (strlen($p['description']) > 50 ? '...' : ''); ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($p['category']); ?></span></td>
                        <td><?php echo htmlspecialchars($p['barcode'] ?? '-'); ?></td>
                        <td style="font-weight:700">₱<?php echo number_format((float)$p['price'], 2); ?></td>
                        <td style="font-weight:700;<?php echo $stock <= $min ? 'color:#dc3545' : ''; ?>"><?php echo $stock; ?></td>
                        <td><?php echo $min; ?></td>
                        <td>
                            <?php if ($stockClass === 'OUT'): ?>
                                <span class="badge badge-danger">OUT OF STOCK</span>
                            <?php elseif ($stockClass === 'LOW'): ?>
                                <span class="badge badge-warning">LOW STOCK</span>
                            <?php else: ?>
                                <span class="badge badge-success">IN STOCK</span>
                            <?php endif; ?>
                            <br>
                            <small class="badge badge-<?php echo $p['status'] === 'active' ? 'primary' : 'secondary'; ?>">
                                <?php echo strtoupper($p['status']); ?>
                            </small>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info edit-btn" data-id="<?php echo $p['id']; ?>" title="Edit">
                                <i class="fa fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delete-btn" data-id="<?php echo $p['id']; ?>" title="Delete">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">No products found. Click "Add New Product" to get started.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- Add/Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productModalTitle">Add New Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="productForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="product_id" name="product_id">
                    
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="title">Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="category">Category <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="category" name="category" list="categoryList" required>
                            <datalist id="categoryList">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="price">Price (₱) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="stock">Stock Quantity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="stock" name="stock" min="0" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="min_stock">Min Stock Level</label>
                            <input type="number" class="form-control" id="min_stock" name="min_stock" min="0" value="5">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="barcode">Barcode</label>
                            <input type="text" class="form-control" id="barcode" name="barcode">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="status">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="out">Out of Stock</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="product_image">Product Image</label>
                        <input type="file" class="form-control-file" id="product_image" name="product_image" accept="image/*">
                        <small class="form-text text-muted">Current image: <span id="current_filename">None</span></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveProductBtn">Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Search functionality
    $('#searchInput').on('keyup', function() {
        filterTable();
    });

    // Category filter
    $('#categoryFilter').on('change', function() {
        filterTable();
    });

    // Stock filter
    $('#stockFilter').on('change', function() {
        filterTable();
    });

    function filterTable() {
        var searchTerm = $('#searchInput').val().toLowerCase();
        var categoryFilter = $('#categoryFilter').val().toLowerCase();
        var stockFilter = $('#stockFilter').val();

        $('#productsTableBody tr').each(function() {
            var $row = $(this);
            if ($row.find('td').length <= 1) return; // Skip empty message row
            
            var text = $row.text().toLowerCase();
            var category = $row.data('category') ? $row.data('category').toString().toLowerCase() : '';
            var stock = parseInt($row.data('stock')) || 0;
            var minStock = parseInt($row.data('min-stock')) || 5;
            
            var matchesSearch = text.includes(searchTerm);
            var matchesCategory = !categoryFilter || category === categoryFilter;
            var matchesStock = true;
            
            if (stockFilter === 'low') {
                matchesStock = stock > 0 && stock <= minStock;
            } else if (stockFilter === 'out') {
                matchesStock = stock <= 0;
            }
            
            if (matchesSearch && matchesCategory && matchesStock) {
                $row.show();
            } else {
                $row.hide();
            }
        });
    }

    // Add Product Button
    $('#addProductBtn').on('click', function() {
        $('#productForm')[0].reset();
        $('#product_id').val('');
        $('#productModalTitle').text('Add New Product');
        $('#current_filename').text('None');
        $('#productModal').modal('show');
    });

    // Edit Product Button
    $(document).on('click', '.edit-btn', function() {
        var productId = $(this).data('id');
        
        // Fetch product details via AJAX
        $.ajax({
            url: 'save_product.php',
            type: 'POST',
            data: { action: 'get', id: productId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    var product = response.product;
                    $('#product_id').val(product.id);
                    $('#title').val(product.title);
                    $('#category').val(product.category);
                    $('#description').val(product.description || '');
                    $('#price').val(product.price);
                    $('#stock').val(product.stock);
                    $('#min_stock').val(product.min_stock);
                    $('#barcode').val(product.barcode || '');
                    $('#status').val(product.status);
                    $('#current_filename').text(product.filename || 'None');
                    $('#productModalTitle').text('Edit Product');
                    $('#productModal').modal('show');
                } else {
                    showMessage('Error loading product: ' + response.message, 'danger');
                }
            },
            error: function() {
                showMessage('Error loading product details', 'danger');
            }
        });
    });

    // Delete Product Button
    $(document).on('click', '.delete-btn', function() {
        var productId = $(this).data('id');
        
        if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
            $.ajax({
                url: 'save_product.php',
                type: 'POST',
                data: { action: 'delete', id: productId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage(response.message, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showMessage('Error: ' + response.message, 'danger');
                    }
                },
                error: function() {
                    showMessage('Error deleting product', 'danger');
                }
            });
        }
    });

    // Save Product Form
    $('#productForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        var productId = $('#product_id').val();
        formData.append('action', productId ? 'update' : 'create');
        
        $('#saveProductBtn').prop('disabled', true).text('Saving...');
        
        $.ajax({
            url: 'save_product.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#productModal').modal('hide');
                    showMessage(response.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showMessage('Error: ' + response.message, 'danger');
                    $('#saveProductBtn').prop('disabled', false).text('Save Product');
                }
            },
            error: function() {
                showMessage('Error saving product', 'danger');
                $('#saveProductBtn').prop('disabled', false).text('Save Product');
            }
        });
    });

    function showMessage(message, type) {
        var $messageArea = $('#messageArea');
        $messageArea.removeClass('alert-success alert-danger alert-warning alert-info')
                    .addClass('alert-' + type)
                    .text(message)
                    .show();
        
        $('html, body').animate({ scrollTop: 0 }, 'fast');
        
        setTimeout(function() {
            $messageArea.fadeOut();
        }, 5000);
    }
});
</script>

<!-- Add/Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editProductForm">
                    <input type="hidden" name="filename" id="ep_filename">
                    <div class="form-row" style="display:flex;gap:12px;flex-wrap:wrap">
                        <div style="flex:1;min-width:260px">
                            <label>Product Name</label>
                            <input class="form-control" name="title" id="ep_title">
                        </div>
                        <div style="width:180px">
                            <label>Category</label>
                            <select class="form-control" name="category" id="ep_category">
                                <option value="">Uncategorized</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                                <?php endforeach; ?>
                                <option value="__other__">Other...</option>
                            </select>
                            <input type="text" id="ep_category_custom" class="form-control mt-2" placeholder="Custom category" style="display:none" />
                        </div>
                        <div style="width:160px">
                            <label>Price</label>
                            <input class="form-control" name="price" id="ep_price" type="number" step="0.01">
                        </div>
                        
                        <div style="width:120px">
                            <label>Stock</label>
                            <input class="form-control" name="stock" id="ep_stock" type="number">
                        </div>
                        <div style="width:120px">
                            <label>Min Stock</label>
                            <input class="form-control" name="min_stock" id="ep_min_stock" type="number">
                        </div>
                    </div>
                                <div class="form-row" style="display:flex;gap:12px;margin-top:12px">
                        <div style="flex:1">
                            <label>Barcode</label>
                            <input class="form-control" name="barcode" id="ep_barcode">
                        </div>
                                </div>
                                <div style="margin-top:12px;display:flex;gap:12px;align-items:flex-start">
                                    <div style="width:140px;flex:0 0 140px">
                                        <label class="d-block">Image Preview</label>
                                        <div style="width:140px;height:100px;border:1px solid #eee;border-radius:6px;overflow:hidden;display:flex;align-items:center;justify-content:center;background:#fff">
                                            <img id="ep_preview" src="" alt="preview" style="max-width:100%;max-height:100%;display:none">
                                            <div id="ep_preview_placeholder" class="text-muted small" style="padding:6px">No image</div>
                                        </div>
                                    </div>
                                    <div style="flex:1">
                                        <label>Image (optional)</label>
                                        <input type="file" name="image" id="ep_image" accept="image/*" class="form-control">
                                    </div>
                                </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="ep_save">Update</button>
            </div>
        </div>
    </div>
</div>

<script>
(function(){
        // open modal and populate fields
        document.addEventListener('click', function(e){
                var btn = e.target.closest('.btn-edit'); if (!btn) return;
                var file = btn.getAttribute('data-file');
                document.getElementById('ep_filename').value = file;
                document.getElementById('ep_title').value = btn.getAttribute('data-title') || '';
                document.getElementById('ep_category').value = btn.getAttribute('data-category') || '';
                document.getElementById('ep_barcode').value = btn.getAttribute('data-barcode') || '';
                document.getElementById('ep_price').value = btn.getAttribute('data-price') || 0;
                document.getElementById('ep_stock').value = btn.getAttribute('data-stock') || 0;
                document.getElementById('ep_min_stock').value = btn.getAttribute('data-min_stock') || 5;
                // set preview if image exists on the row
                var rowImg = btn.closest('tr').querySelector('td:nth-child(1) img');
                var preview = document.getElementById('ep_preview');
                var placeholder = document.getElementById('ep_preview_placeholder');
                if (rowImg && rowImg.src) {
                    preview.src = rowImg.src; preview.style.display = ''; placeholder.style.display = 'none';
                } else { preview.style.display = 'none'; placeholder.style.display = ''; }
                // show modal when Bootstrap is available (jQuery or Bootstrap 5)
                (function showModalWithRetry(){
                    function tryShow(attempt){
                        if (window.jQuery && typeof jQuery === 'function' && jQuery('#editProductModal').modal) {
                            jQuery('#editProductModal').modal('show');
                            return;
                        }
                        if (window.bootstrap && typeof bootstrap.Modal === 'function'){
                            try { new bootstrap.Modal(document.getElementById('editProductModal')).show(); return; } catch(e){}
                        }
                        if (attempt < 10) setTimeout(function(){ tryShow(attempt+1); }, 200);
                    }
                    tryShow(0);
                })();
        });

        // save handler
        document.getElementById('ep_save').addEventListener('click', function(){
            var form = document.getElementById('editProductForm');
            // if custom category selected, ensure form contains it (create a tmp hidden input so FormData(form) picks it up)
            var epSelectLocal = document.getElementById('ep_category');
            var epCustomLocal = document.getElementById('ep_category_custom');
            if (epSelectLocal && epSelectLocal.value === '__other__' && epCustomLocal) {
                var tmp = document.getElementById('ep_category_tmp');
                if (!tmp) { tmp = document.createElement('input'); tmp.type='hidden'; tmp.id='ep_category_tmp'; tmp.name='category'; form.appendChild(tmp); }
                tmp.value = epCustomLocal.value || 'Uncategorized';
            } else {
                var tmp = document.getElementById('ep_category_tmp'); if (tmp) tmp.parentNode.removeChild(tmp);
            }
            var data = new FormData(form);
            var fileInput = document.getElementById('ep_image');
            if (fileInput && fileInput.files && fileInput.files[0]) {
                data.append('image', fileInput.files[0]);
            }
            // simple fetch to server endpoint
            fetch('<?php echo htmlspecialchars($basePath . '/../admin/save_product.php'); ?>', {
                method: 'POST', body: data, credentials: 'same-origin'
            }).then(function(r){ return r.json(); }).then(function(resp){
                        if (resp && resp.success){
                                // update the row in the table to reflect changes
                                var file = data.get('filename');
                    var row = document.querySelector('#productsTableBody tr [data-file="'+file+'"]');
                                if (row) {
                                        var tr = row.closest('tr');
                                        tr.querySelector('td:nth-child(2) div').textContent = data.get('title');
                                        // subtitle removed - no update
                                        tr.querySelector('td:nth-child(3)').textContent = data.get('category');
                                        tr.querySelector('td:nth-child(4)').textContent = data.get('barcode');
                                        tr.querySelector('td:nth-child(5)').textContent = '₱' + Number(data.get('price')||0).toLocaleString('en-PH',{minimumFractionDigits:2});
                                        tr.querySelector('td:nth-child(6)').textContent = Number(data.get('stock')||0);
                                        tr.querySelector('td:nth-child(7)').textContent = Number(data.get('min_stock')||0);
                                // replace image if server returned a filename
                            if (resp.filename) {
                                var imgTd = tr.querySelector('td:nth-child(1)');
                                imgTd.innerHTML = '<img src="' + <?php echo json_encode($basePath . '/../assets/images/'); ?> + resp.filename + '" style="width:56px;height:56px;object-fit:cover;border-radius:4px">';
                                // also update the data-file attribute on delete/edit buttons
                                var deleteBtn = tr.querySelector('.btn-delete'); if (deleteBtn) deleteBtn.setAttribute('data-file', resp.filename);
                                var editBtn = tr.querySelector('.btn-edit'); if (editBtn) editBtn.setAttribute('data-file', resp.filename);
                            }
                                        // update badge
                                        var stock = parseInt(data.get('stock')||0,10);
                                        var min = parseInt(data.get('min_stock')||0,10);
                                        var badge = tr.querySelector('td:nth-child(8) .badge');
                                        if (stock <= 0) { badge.className = 'badge badge-danger'; badge.textContent = 'OUT'; }
                                        else if (stock <= min) { badge.className = 'badge badge-warning'; badge.textContent = 'LOW'; }
                                        else { badge.className = 'badge badge-success'; badge.textContent = 'NORMAL'; }
                                }
                                $('#editProductModal').modal('hide');
                        } else {
                                alert('Update failed: ' + (resp && resp.error ? resp.error : 'Unknown'));
                        }
                }).catch(function(err){ alert('Request failed'); console.error(err); });
        });
        // preview selected image
        var fileInputEl = document.getElementById('ep_image');
        if (fileInputEl) {
            fileInputEl.addEventListener('change', function(){
                var f = this.files && this.files[0];
                var preview = document.getElementById('ep_preview');
                var placeholder = document.getElementById('ep_preview_placeholder');
                if (f) {
                    var reader = new FileReader();
                    reader.onload = function(e){ preview.src = e.target.result; preview.style.display=''; placeholder.style.display='none'; };
                    reader.readAsDataURL(f);
                } else { preview.style.display='none'; placeholder.style.display=''; }
            });
        }
        // clear preview when modal hidden
        if (window.jQuery) jQuery('#editProductModal').on('hidden.bs.modal', function(){ document.getElementById('ep_preview').style.display='none'; document.getElementById('ep_preview_placeholder').style.display=''; document.getElementById('ep_image').value=''; });
})();
</script>

        <script>
        // category select -> show/hide custom input for Add/Edit modals
        (function(){
            var apSelect = document.getElementById('ap_category');
            var apCustom = document.getElementById('ap_category_custom');
            var epSelect = document.getElementById('ep_category');
            var epCustom = document.getElementById('ep_category_custom');

            function toggle(select, custom){ if (!select || !custom) return; if (select.value === '__other__') custom.style.display = ''; else custom.style.display = 'none'; }
            if (apSelect) apSelect.addEventListener('change', function(){ toggle(apSelect, apCustom); });
            if (epSelect) epSelect.addEventListener('change', function(){ toggle(epSelect, epCustom); });

            // Add submit handling will read the select/custom input directly when creating FormData (no extra handler needed)

            // Edit handler is implemented inline with the main save logic; no duplicate listener needed here

            // When opening edit modal, populate the select and custom input appropriately
            document.addEventListener('click', function(e){
                var btn = e.target.closest('.btn-edit'); if (!btn) return;
                var cat = btn.getAttribute('data-category') || '';
                if (epSelect) {
                    var found = false;
                    for (var i=0;i<epSelect.options.length;i++){
                        if (epSelect.options[i].value === cat){ epSelect.selectedIndex = i; found=true; break; }
                    }
                    if (!found){ epSelect.value = '__other__'; epCustom.value = cat; epCustom.style.display=''; }
                    else epCustom.style.display='none';
                }
            });

        })();
        </script>

<?php layout_footer();

// mark todo completed
?>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="addProductForm">
                    <div style="display:flex;gap:12px;flex-wrap:wrap">
                        <div style="flex:1;min-width:260px">
                            <label>Product Name</label>
                            <input class="form-control" name="title" id="ap_title">
                        </div>
                        <div style="width:180px">
                            <label>Category</label>
                            <select class="form-control" name="category" id="ap_category">
                                <option value="">Uncategorized</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                                <?php endforeach; ?>
                                <option value="__other__">Other...</option>
                            </select>
                            <input type="text" id="ap_category_custom" class="form-control mt-2" placeholder="Custom category" style="display:none" />
                        </div>
                        <div style="width:160px">
                            <label>Price</label>
                            <input class="form-control" name="price" id="ap_price" type="number" step="0.01">
                        </div>
                        <div style="width:120px">
                            <label>Stock</label>
                            <input class="form-control" name="stock" id="ap_stock" type="number" value="0">
                        </div>
                        <div style="width:120px">
                            <label>Min Stock</label>
                            <input class="form-control" name="min_stock" id="ap_min_stock" type="number" value="5">
                        </div>
                    </div>
                    <div style="display:flex;gap:12px;margin-top:12px;align-items:flex-start">
                        <div style="flex:1">
                            <label>Barcode</label>
                            <input class="form-control" name="barcode" id="ap_barcode">
                        </div>
                        <div style="width:160px;flex:0 0 160px">
                            <label class="d-block">Image Preview</label>
                            <div style="width:140px;height:100px;border:1px solid #eee;border-radius:6px;overflow:hidden;display:flex;align-items:center;justify-content:center;background:#fff">
                                <img id="ap_preview" src="" alt="preview" style="max-width:100%;max-height:100%;display:none">
                                <div id="ap_preview_placeholder" class="text-muted small" style="padding:6px">No image</div>
                            </div>
                        </div>
                        <div style="flex:1">
                            <label>Image (optional)</label>
                            <input type="file" name="image" id="ap_image" accept="image/*" class="form-control">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="ap_save">Add Product</button>
            </div>
        </div>
    </div>
 </div>

<script>
// wire Add New Product button
document.getElementById('addProductBtn').addEventListener('click', function(){
        (function tryOpen(){
                if (window.jQuery && jQuery('#addProductModal').modal) { jQuery('#addProductModal').modal('show'); return; }
                if (window.bootstrap && bootstrap.Modal) { new bootstrap.Modal(document.getElementById('addProductModal')).show(); return; }
                setTimeout(tryOpen, 200);
        })();
});

document.getElementById('ap_save').addEventListener('click', function(){
        var form = document.getElementById('addProductForm');
        // if custom category selected, insert a temporary hidden input so FormData(form) picks it up
        var apSel = document.getElementById('ap_category');
        var apCustom = document.getElementById('ap_category_custom');
        if (apSel && apSel.value === '__other__' && apCustom) {
            var tmp = document.getElementById('ap_category_tmp');
            if (!tmp) { tmp = document.createElement('input'); tmp.type='hidden'; tmp.id='ap_category_tmp'; tmp.name='category'; form.appendChild(tmp); }
            tmp.value = apCustom.value || 'Uncategorized';
        } else {
            var tmp = document.getElementById('ap_category_tmp'); if (tmp) tmp.parentNode.removeChild(tmp);
        }
        var data = new FormData(form);
        var fileInput = document.getElementById('ap_image');
        if (fileInput && fileInput.files && fileInput.files[0]) data.append('image', fileInput.files[0]);
        fetch('<?php echo htmlspecialchars($basePath . '/../admin/add_product.php'); ?>', { method:'POST', body: data, credentials:'same-origin' }).then(function(r){ return r.json(); }).then(function(resp){
                if (resp && resp.success) {
                        // insert new row at top
                        var tbody = document.getElementById('productsTableBody');
                        var tr = document.createElement('tr');
                        tr.setAttribute('data-category', resp.product.category || 'Uncategorized');
                        tr.innerHTML = '<td>' + (resp.product.filename ? '<img src="'+ <?php echo json_encode($basePath . '/../assets/images/'); ?> + resp.product.filename +'" style="width:56px;height:56px;object-fit:cover;border-radius:4px">' : '<div style="width:56px;height:56px;background:#f1f1f1;border-radius:4px"></div>') + '</td>'
                                + '<td><div style="font-weight:700">'+ (resp.product.title||'Untitled') +'</div><div class="text-muted small"></div></td>'
                                + '<td>'+ (resp.product.category||'') +'</td>'
                                + '<td>'+ (resp.product.barcode||'') +'</td>'
                                + '<td>₱'+ (Number(resp.product.price||0).toLocaleString('en-PH',{minimumFractionDigits:2})) +'</td>'
                                + '<td style="font-weight:700">'+ (resp.product.stock||0) +'</td>'
                                + '<td>'+(resp.product.min_stock||5) +'</td>'
                                + '<td>'+( (resp.product.stock||0) <=0 ? '<span class="badge badge-danger">OUT</span>' : ((resp.product.stock||0) <= (resp.product.min_stock||5) ? '<span class="badge badge-warning">LOW</span>' : '<span class="badge badge-success">NORMAL</span>')) +'</td>'
                                + '<td><button type="button" class="btn btn-sm btn-warning btn-edit" data-file="'+ (resp.product.filename||'') +'" data-title="'+ (resp.product.title||'') +'" data-category="'+ (resp.product.category||'') +'" data-barcode="'+ (resp.product.barcode||'') +'" data-price="'+ (resp.product.price||0) +'" data-stock="'+ (resp.product.stock||0) +'" data-min_stock="'+ (resp.product.min_stock||5) +'">Edit</button> '
                                + '<a href="#" data-file="'+ (resp.product.filename||'') +'" class="btn btn-sm btn-danger btn-delete">Delete</a></td>';
                        tbody.insertBefore(tr, tbody.firstChild);
                        // close modal
                        if (window.jQuery) jQuery('#addProductModal').modal('hide');
                        else if (window.bootstrap && bootstrap.Modal) new bootstrap.Modal(document.getElementById('addProductModal')).hide();
                } else alert('Failed to add product: ' + (resp && resp.error ? resp.error : 'Unknown'));
        }).catch(function(e){ console.error(e); alert('Request failed'); });
});
</script>
<script>
// preview for Add Product image and clear on modal hide
(function(){
    var apImage = document.getElementById('ap_image');
    var apPreview = document.getElementById('ap_preview');
    var apPlaceholder = document.getElementById('ap_preview_placeholder');
    if (apImage) {
        apImage.addEventListener('change', function(){
            var f = this.files && this.files[0];
            if (f) {
                var reader = new FileReader();
                reader.onload = function(e){ apPreview.src = e.target.result; apPreview.style.display=''; apPlaceholder.style.display='none'; };
                reader.readAsDataURL(f);
            } else { apPreview.style.display='none'; apPlaceholder.style.display=''; }
        });
    }
    // clear on modal hide
    if (window.jQuery) jQuery('#addProductModal').on('hidden.bs.modal', function(){ if (apPreview) { apPreview.style.display='none'; apPreview.src=''; } if (apPlaceholder) apPlaceholder.style.display=''; if (apImage) apImage.value=''; document.getElementById('addProductForm').reset(); });
    else if (window.bootstrap && bootstrap.Modal) {
        // attempt to attach a mutation observer to detect hide by bootstrap 5 (class change)
        var node = document.getElementById('addProductModal');
        if (node) node.addEventListener('hidden.bs.modal', function(){ if (apPreview) { apPreview.style.display='none'; apPreview.src=''; } if (apPlaceholder) apPlaceholder.style.display=''; if (apImage) apImage.value=''; document.getElementById('addProductForm').reset(); });
    }
})();
</script>
