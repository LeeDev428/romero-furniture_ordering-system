<?php
// admin/dashboard.php - admin overview using the same header/sidebar layout as users
// Ensure only admins may access this page
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    // redirect non-admin users to the user dashboard
    header('Location: ../users/dashboard.php');
    exit;
}

// set page variables used by users/include/layout.php
$page_title = 'Admin Dashboard';
$page_subtitle = 'Overview and management';
$page_actions = '';

// include the user layout (it computes $basePath and renders header/sidebar)
require_once __DIR__ . '/../users/include/layout.php';

// Load product titles from users/data/products.json to use as chart labels
$productsFile = __DIR__ . '/../users/data/products.json';
$chartLabels = ['Item A','Item B','Item C','Item D','Item E'];
$chartData = [22,14,11,10,8];
if (file_exists($productsFile)) {
    $raw = file_get_contents($productsFile);
    $arr = json_decode($raw, true);
    if (is_array($arr) && count($arr)) {
        $titles = [];
        $data = [];
        foreach ($arr as $fn => $meta) {
            // skip non-product placeholder entries
            if (!empty($meta['title']) && (!isset($meta['price']) || $meta['price'] > 0)) {
                $titles[] = $meta['title'];
                // derive a simple count from price so values are deterministic
                $price = isset($meta['price']) ? (int)$meta['price'] : 0;
                $count = max(1, (int)round($price / 1000));
                $data[] = $count;
            }
        }
        if (count($titles)) {
            // limit to 6 labels for chart clarity
            $chartLabels = array_slice($titles, 0, 6);
            $chartData = array_slice($data, 0, 6);
        }
    }
}

?>

<div class="container-fluid">
    <style>
    /* Dashboard-specific styles to tighten spacing and make charts responsive */
    .kpi-card { padding:18px; border-radius:8px; color:#fff; height:100%; display:flex; flex-direction:column; justify-content:center }
    .kpi-label { font-size:12px; letter-spacing:1px; opacity:0.92 }
    .kpi-value { font-size:20px; font-weight:700; margin-top:8px }
    .chart-container { height:320px; position:relative; }
    @media (max-width: 768px) {
        .chart-container { height:220px; }
    }
    /* ensure canvas stretches to its container */
    .chart-container canvas { width:100% !important; height:100% !important; }
    /* adjust small-card padding for dashboard */
    .card-stub .small-card { padding:16px; }
    </style>

    <div class="card-stub">
       
        <!-- KPI cards -->
        <div class="row" style="margin-top:18px;">
            <div class="col-md-3">
                <div class="small-card kpi-card" style="background:#2ecc71;">
                    <div class="kpi-label">DAILY SALES</div>
                    <div class="kpi-value">₱0.00</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="small-card kpi-card" style="background:#ff8c00;">
                    <div class="kpi-label">QUANTITY SOLD TODAY</div>
                    <div class="kpi-value">0</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="small-card kpi-card" style="background:#6f42c1;">
                    <div class="kpi-label">TOTAL PRODUCT</div>
                    <div class="kpi-value">13</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="small-card kpi-card" style="background:#20c997;">
                    <div class="kpi-label">PENDING ORDERS</div>
                    <div class="kpi-value">1</div>
                </div>
            </div>
        </div>

        <!-- charts row -->
        <div class="row" style="margin-top:18px;">
            <div class="col-md-8">
                <div class="small-card">
                    <h5>Sales Overview</h5>
                    <div class="chart-container">
                        <canvas id="salesBar"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="small-card">
                    <h5>Product Performance</h5>
                    <div class="chart-container">
                        <canvas id="productDoughnut"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Chart.js CDN and inline scripts (frontend-only sample data) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    // Sales bar (uses product titles from server-side products.json)
    var ctx = document.getElementById('salesBar').getContext('2d');
    var salesChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                label: 'Units Sold',
                data: <?php echo json_encode($chartData); ?>,
                backgroundColor: ['#2e86de','#ff8c00','#27ae60','#e74c3c','#9b59b6','#20c997'],
                borderRadius: 8,
                barThickness: 'flex'
            }]
        },
        options: {
            responsive:true,
            maintainAspectRatio:false,
            layout: { padding: { top: 6, right: 6, left: 6, bottom: 6 } },
            scales:{
                x: { grid: { display:false }, ticks: { maxRotation:0, autoSkip:true } },
                y:{ beginAtZero:true, grid: { color: 'rgba(0,0,0,0.04)' } }
            },
            plugins:{
                legend:{ display:false },
                tooltip: { callbacks: { label: function(ctx){ return ctx.parsed.y + ' units'; } } }
            }
        }
    });
    // ensure proper sizing
    try { salesChart.resize(); } catch(e) {}

    // Product performance doughnut (mirror sales labels, or use first 4 product labels)
    var ctx2 = document.getElementById('productDoughnut').getContext('2d');
    var doughnutLabels = <?php echo json_encode(array_slice($chartLabels,0,4)); ?>;
    var doughnutData = <?php echo json_encode(array_slice($chartData,0,4)); ?>;
    var productChart = new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: doughnutLabels,
            datasets: [{ data: doughnutData, backgroundColor:['#2e86de','#ff8c00','#e74c3c','#20c997'], hoverOffset:8 }]
        },
        options: { responsive:true, maintainAspectRatio:false, cutout: '60%', plugins:{ legend:{ position:'bottom', labels:{ usePointStyle:true, padding:12 } } } }
    });
    try { productChart.resize(); } catch(e) {}
});
</script>

<?php
// call layout_footer from the included layout to render scripts/closing tags
layout_footer();

?>
