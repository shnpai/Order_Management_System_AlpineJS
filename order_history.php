<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin','superadmin'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" x-data="orderHistory()">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History</title>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Order History</a>
            <div class="d-flex">
                <a class="btn btn-outline-light me-2" href="admin_dashboard.php">POS</a>
                <a class="btn btn-outline-light me-2" href="products.php">Products</a>
                <?php if (($_SESSION['role'] ?? '') === 'superadmin'): ?>
                <a class="btn btn-outline-warning me-2" href="superadmin_dashboard.php">Superadmin</a>
                <?php endif; ?>
                <form method="post" action="api.php" class="m-0">
                    <input type="hidden" name="action" value="logout">
                    <button class="btn btn-warning">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row g-3 align-items-end mb-3">
            <div class="col-auto">
                <label class="form-label">Date start</label>
                <input type="date" class="form-control" x-model="date_start">
            </div>
            <div class="col-auto">
                <label class="form-label">Date end</label>
                <input type="date" class="form-control" x-model="date_end">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" @click="load()">Filter</button>
                <button class="btn btn-outline-secondary" @click="clearFilters()">Clear</button>
                <button class="btn btn-success" @click="printReport()">Print</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>ID</th><th>Cashier</th><th>Total (PHP)</th><th>Date Added</th></tr></thead>
                <tbody>
                    <template x-for="o in orders" :key="o.id">
                        <tr>
                            <td x-text="o.id"></td>
                            <td x-text="o.username"></td>
                            <td>₱<span x-text="Number(o.total_amount).toFixed(2)"></span></td>
                            <td x-text="o.date_added"></td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="fw-bold">TOTAL</td>
                        <td colspan="2" class="fw-bold">₱<span x-text="Number(total).toFixed(2)"></span></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <script>
    function orderHistory() {
        return {
            date_start: '',
            date_end: '',
            orders: [],
            total: 0,

            // Build query string
            qs() {
                const params = new URLSearchParams();
                if (this.date_start) params.append('date_start', this.date_start);
                if (this.date_end) params.append('date_end', this.date_end);
                return params.toString();
            },

            // Load orders
            load() {
                const query = this.qs();
                fetch('api.php?action=list_orders' + (query ? '&' + query : ''))
                    .then(res => res.json())
                    .then(data => {
                        if (!data.success) { alert('Failed'); return; }
                        this.orders = data.data || [];
                        this.total = data.total || 0;
                    });
            },

            // Clear filter fields
            clearFilters() {
                this.date_start = '';
                this.date_end = '';
                this.load();
            },

            // Print report
            printReport() {
                const query = this.qs();
                const url = 'api.php?action=export_orders_print' + (query ? '&' + query : '');
                window.open(url, '_blank');
            },

            init() {
                this.load();
            }
        }
    }
    </script>
</body>
</html>
