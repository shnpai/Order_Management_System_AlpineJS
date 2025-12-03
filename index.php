<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Order Management System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body { background:#f4f6f9; min-height:100vh; display:flex; align-items:center; justify-content:center; }
        .card-login{ width:360px; }
    </style>
</head>
<body>

<div class="card card-login shadow-sm" 
     x-data="loginForm()">
    <div class="card-body">
        <h4 class="card-title mb-3 text-center">Order Management System MOONLIGHT BARCADE</h4>

        <form x-on:submit.prevent="login">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input x-model="username" class="form-control">
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input x-model="password" type="password" class="form-control">
            </div>

            <div class="d-grid">
                <button type="submit"
                        class="btn btn-primary"
                        x-bind:disabled="loading"
                        x-text="loading ? 'Signing in…' : 'Login'"></button>
            </div>
        </form>
    </div>
</div>


<script>
function loginForm() {
    return {
        username: "",
        password: "",
        loading: false,

        async login() {
            if (this.username.trim() === "" || this.password.trim() === "") {
                Swal.fire({ icon:'error', title:'Missing fields', text:'Please enter both username and password.' });
                return;
            }

            this.loading = true;

            try {
                const res = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'login',
                        username: this.username,
                        password: this.password
                    })
                });

                if (!res.ok) {
                    throw new Error(await res.text());
                }

                const ct = res.headers.get("content-type") || "";
                if (!ct.includes("application/json")) {
                    throw new Error("Invalid server response");
                }

                const data = await res.json();

                if (data.success) {
                    await Swal.fire({ icon:'success', title:'Login successful', showConfirmButton:false, timer:900 });

                    if (data.role === 'admin') window.location.href = "admin_dashboard.php";
                    else if (data.role === 'superadmin') window.location.href = "superadmin_dashboard.php";
                    else window.location.href = "products.php";

                } else {
                    Swal.fire({ icon:'error', title:'Login failed', text:data.message });
                }

            } catch (err) {
                Swal.fire({ icon:'error', title:'Server error', text: err.message });
            } finally {
                this.loading = false;
            }
        }
    }
}
</script>

</body>
</html>
