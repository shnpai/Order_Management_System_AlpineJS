<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin','superadmin'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>

<body class="bg-light" x-data="productPage()">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Products</a>
            <div class="d-flex">
                <a class="btn btn-outline-light me-2" href="admin_dashboard.php">POS</a>
                <a class="btn btn-outline-light me-2" href="order_history.php">Order History</a>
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
        <div class="row">
            <!-- ADD PRODUCT -->
            <div class="col-lg-4">
                <h5 x-text="editId ? 'Edit Product' : 'Add Product'"></h5>
                <form @submit.prevent="submitProduct" enctype="multipart/form-data">
                    <div class="mb-2">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" x-model="form.name" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" x-model="form.price" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Category</label>
                        <select class="form-select" x-model="form.category">
                            <option value="foods">Foods</option>
                            <option value="drinks">Drinks</option>
                            <option value="others">Others</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Image</label>
                        <input type="file" class="form-control" @change="handleImage" :required="!editId" accept="image/*">
                    </div>

                    <button class="btn btn-primary w-100" x-text="editId ? 'Update' : 'Save'"></button>
                </form>
            </div>

            <!-- PRODUCT LIST -->
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5>Product List</h5>
                    <input type="text" class="form-control w-50"
                        placeholder="Search..."
                        x-model="search">
                </div>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Image</th><th>Name</th><th>Category</th><th>Price</th>
                                <th>Added By</th><th>Date Added</th><th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <template x-for="p in filteredProducts" :key="p.id">
                                <tr>
                                    <td><img :src="p.image_path" style="width:64px;height:48px;object-fit:cover;border-radius:4px"></td>
                                    <td x-text="p.name"></td>
                                    <td x-text="p.category || 'others'"></td>
                                    <td>₱<span x-text="Number(p.price).toFixed(2)"></span></td>
                                    <td x-text="p.added_by_username"></td>
                                    <td x-text="p.date_added"></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary me-1" @click="setEdit(p)">Edit</button>
                                        <button class="btn btn-sm btn-danger" @click="deleteProduct(p.id)">Delete</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>

                    </table>
                </div>
            </div>
        </div>
    </div>

<script>
function productPage(){
    return {
        products: [],
        search: "",
        editId: null,
        imageFile: null,

        form: {
            name: "",
            price: "",
            category: "others"
        },

        filteredProducts(){
            const q = this.search.toLowerCase();
            return this.products.filter(p => p.name.toLowerCase().includes(q));
        },

        handleImage(e){
            this.imageFile = e.target.files[0];
        },

        resetForm(){
            this.form = { name: "", price: "", category: "others" };
            this.imageFile = null;
            this.editId = null;
            document.querySelector('input[type=file]').value = "";
        },

        load(){
            fetch('api.php?action=list_products')
                .then(r => r.json())
                .then(d => { 
                    if(d.success){ this.products = d.data; }
                    else alert("Failed to load");
                });
        },

        submitProduct(){
            const fd = new FormData();
            fd.append('name', this.form.name);
            fd.append('price', this.form.price);
            fd.append('category', this.form.category);

            if (this.imageFile) fd.append('image', this.imageFile);

            if (this.editId){
                fd.append('action','edit_product');
                fd.append('id', this.editId);
            } else {
                fd.append('action','add_product');
            }

            fetch('api.php', { method:'POST', body: fd })
                .then(r => r.json())
                .then(d => {
                    if(d.success){
                        this.resetForm();
                        this.load();
                    } else {
                        alert(d.message || 'Failed');
                    }
                });
        },

        setEdit(p){
            this.editId = p.id;
            this.form.name = p.name;
            this.form.price = p.price;
            this.form.category = p.category || "others";
            this.imageFile = null;
        },

        deleteProduct(id){
            if (!confirm("Are you sure you want to delete this product?")) return;

            const fd = new FormData();
            fd.append('action','delete_product');
            fd.append('id',id);

            fetch('api.php',{ method:'POST', body: fd })
                .then(r=>r.json())
                .then(d => {
                    if(d.success){ this.load(); }
                    else alert(d.message || 'Failed to delete');
                });
        },

        init(){
            this.load();
        }
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
