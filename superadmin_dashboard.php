<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" x-data="superadminApp()">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Superadmin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">POS Superadmin</a>
            <div class="d-flex">
                <a class="btn btn-outline-light me-2" href="products.php">Products</a>
                <a class="btn btn-outline-light me-2" href="order_history.php">Order History</a>
                <form method="post" action="api.php" class="m-0">
                    <input type="hidden" name="action" value="logout">
                    <button class="btn btn-warning">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-4">

        <!-- Create Admin -->
        <h3>Create Admin</h3>

        <form @submit.prevent="createAdmin" class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" x-model="form.username" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" x-model="form.password" required>
            </div>
            <div class="col-md-4 align-self-end">
                <button class="btn btn-primary">Create</button>
            </div>
        </form>

        <!-- Admin List -->
        <h3>Admins</h3>

        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th><th>Username</th><th>Status</th><th>Date Added</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="a in admins" :key="a.id">
                    <tr>
                        <td x-text="a.id"></td>
                        <td x-text="a.username"></td>
                        <td x-text="a.status"></td>
                        <td x-text="a.date_added"></td>
                        <td>
                            <button 
                                class="btn btn-sm"
                                :class="a.status === 'active' ? 'btn-danger' : 'btn-success'"
                                @click="toggleAdmin(a.id, a.status === 'active' ? 'suspended' : 'active')"
                                x-text="a.status === 'active' ? 'Suspend' : 'Activate'">
                            </button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>

    </div>

    <script>
        function superadminApp() {
            return {
                admins: [],
                form: {
                    username: "",
                    password: ""
                },

                init() {
                    this.fetchAdmins();
                },

                fetchAdmins() {
                    fetch('api.php?action=list_admins')
                        .then(r => r.json())
                        .then(d => {
                            if (!d.success) return alert("Failed to load admins");
                            this.admins = d.data;
                        });
                },

                createAdmin() {
                    const fd = new FormData();
                    fd.append("action", "add_admin");
                    fd.append("username", this.form.username);
                    fd.append("password", this.form.password);

                    fetch("api.php", { method: "POST", body: fd })
                        .then(r => r.json())
                        .then(d => {
                            if (d.success) {
                                this.form.username = "";
                                this.form.password = "";
                                this.fetchAdmins();
                            } else {
                                alert(d.message || "Failed to create admin");
                            }
                        });
                },

                toggleAdmin(id, status) {
                    const fd = new FormData();
                    fd.append("action", "suspend_admin");
                    fd.append("admin_id", id);
                    fd.append("status", status);

                    fetch("api.php", { method: "POST", body: fd })
                        .then(r => r.json())
                        .then(d => {
                            if (!d.success) alert("Failed");
                            this.fetchAdmins();
                        });
                }
            }
        }
    </script>

</body>
</html>
