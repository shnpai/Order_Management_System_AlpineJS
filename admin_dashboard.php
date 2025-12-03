<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin','superadmin'])) {
	header('Location: index.php');
	exit;
}
?>
<!DOCTYPE html>
<html lang="en" x-data="posApp()">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>POS - Admin</title>
	<script src="https://cdn.tailwindcss.com"></script>
	<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="bg-[#0f0f0f] text-white font-sans min-h-screen" x-init="loadProducts()">

	<div class="max-w-7xl mx-auto p-6">

		<div class="flex justify-between items-center mb-4">
			<h1 class="text-2xl font-bold">Moonlight Barcade - POS</h1>

			<div class="flex gap-2">
				<a href="products.php" class="px-3 py-1 rounded bg-[#262626] hover:bg-[#333]">Products</a>
				<a href="order_history.php" class="px-3 py-1 rounded bg-[#262626] hover:bg-[#333]">Order History</a>

				<form method="post" action="api.php">
					<input type="hidden" name="action" value="logout">
					<button class="px-3 py-1 rounded bg-yellow-500 text-black">Logout</button>
				</form>
			</div>
		</div>

		<div class="bg-[#1a1a1a] rounded-2xl shadow-2xl p-6 flex flex-col lg:flex-row gap-6">

			<!-- Menu -->
			<div class="w-full lg:w-4/6">
				<h2 class="text-3xl font-bold mb-4 text-yellow-300">Menu</h2>

				<div class="flex flex-col sm:flex-row justify-between items-center gap-4">
					<!-- Search -->
					<input type="text"
						   placeholder="Search item..."
						   class="w-full sm:w-1/2 px-4 py-2 rounded bg-[#262626] border border-[#333] text-white placeholder:text-gray-400"
						   x-model="search"
						   @input="renderMenu()">

					<!-- Categories -->
					<div class="flex gap-2 flex-wrap text-sm">
						<button @click="activeCategory='all'; renderMenu()"
							class="px-3 py-1 rounded bg-[#262626] hover:bg-[#333] hover:text-yellow-400">
							All
						</button>
						<button @click="activeCategory='foods'; renderMenu()"
							class="px-3 py-1 rounded bg-[#262626] hover:bg-[#333] hover:text-yellow-400">
							Foods
						</button>
						<button @click="activeCategory='drinks'; renderMenu()"
							class="px-3 py-1 rounded bg-[#262626] hover:bg-[#333] hover:text-yellow-400">
							Drinks
						</button>
						<button @click="activeCategory='others'; renderMenu()"
							class="px-3 py-1 rounded bg-[#262626] hover:bg-[#333] hover:text-yellow-400">
							Others
						</button>
					</div>
				</div>

				<!-- Items Grid -->
				<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mt-6">
					<template x-for="item in filtered" :key="item.id">
						<div class="bg-[#262626] rounded-xl p-4 shadow-lg flex flex-col">

							<img :src="item.image || placeholder"
								class="w-full h-40 object-cover rounded-lg mb-3">

							<h3 class="font-semibold text-lg" x-text="item.name"></h3>
							<p class="text-gray-400 mb-2">₱<span x-text="item.price"></span></p>

							<input type="number"
								   class="w-20 mt-auto px-2 py-1 bg-[#333] rounded"
								   min="1"
								   x-model.number="item.tempQty">

							<button @click="addToOrder(item)"
								class="mt-3 bg-[#00ffcc] text-black font-bold py-2 px-4 rounded hover:bg-[#00e6b8]">
								Add
							</button>

						</div>
					</template>
				</div>
			</div>

			<!-- Order Summary -->
			<div class="w-full lg:w-2/6 bg-[#141414] rounded-xl p-5 shadow-inner">

				<h2 class="text-2xl font-semibold mb-4 text-[#00ffcc]">Order Summary</h2>

				<div class="space-y-2 mb-4 max-h-72 overflow-y-auto">
					<template x-for="item in currentOrder" :key="item.id">
						<div class="flex justify-between bg-[#262626] px-3 py-2 rounded-lg">
							<div>
								<p x-text="item.name"></p>
								<p class="text-sm text-gray-400">₱<span x-text="item.price"></span> × <span x-text="item.qty"></span></p>
							</div>
							<p class="font-semibold">₱<span x-text="(item.qty * item.price).toFixed(2)"></span></p>
						</div>
					</template>
				</div>

				<p class="text-lg font-semibold">
					Total: ₱<span x-text="total"></span>
				</p>

				<label class="block mt-4 text-sm font-medium">Cash Received:</label>
				<input type="number"
					   class="w-full mt-1 px-3 py-2 bg-[#262626] border border-[#333] rounded text-white"
					   x-model.number="cash"
					   placeholder="Enter cash">

				<button @click="checkout()"
					class="mt-4 w-full bg-[#00ffcc] text-black font-bold py-2 px-4 rounded hover:bg-[#00e6b8]">
					Place Order
				</button>

			</div>
		</div>
	</div>

	<!-- Alpine Component -->
	<script>
	function posApp(){
	return {
		products: [],
		filtered: [],
		currentOrder: [],
		search: "",
		activeCategory: "all",
		cash: 0,
		placeholder: "https://via.placeholder.com/300x200?text=No+Image",

		loadProducts(){
			fetch('api.php?action=list_products')
				.then(r=>r.json())
				.then(d=>{
					if(d.success){
						this.products = d.data.map(p => ({ ...p, tempQty: 1 }));
						this.renderMenu();
					}
				});
		},

		renderMenu(){
			let q = this.search.toLowerCase();
			let items = this.products.filter(p => p.name.toLowerCase().includes(q));

			if(this.activeCategory !== 'all'){
				items = items.filter(p => p.category === this.activeCategory);
			}

			this.filtered = items;
		},

		addToOrder(item){
			let ex = this.currentOrder.find(i => i.id === item.id);

			if(ex) ex.qty += item.tempQty;
			else this.currentOrder.push({
				id: item.id,
				name: item.name,
				price: item.price,
				qty: item.tempQty
			});
		},

		get total(){
			return this.currentOrder
				.reduce((t,i)=>t+(i.qty*i.price),0)
				.toFixed(2);
		},

		checkout(){
			if(this.currentOrder.length === 0){
				alert("No items.");
				return;
			}
			if(this.cash < this.total){
				alert("Insufficient cash");
				return;
			}

			fetch('api.php',{
				method:'POST',
				headers:{'Content-Type':'application/json'},
				body: JSON.stringify({
					action:'place_order',
					items: this.currentOrder.map(i => ({
						product_id: i.id,
						quantity: i.qty
					}))
				})
			})
			.then(r=>r.json())
			.then(d=>{
				if(d.success){
					alert("Order placed. Change: ₱" + (this.cash - this.total).toFixed(2));
					this.currentOrder = [];
					this.cash = 0;
				}
			});
		}
	}}
	</script>
</body>
</html>
