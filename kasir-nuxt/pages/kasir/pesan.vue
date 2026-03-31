<template>
  <div class="ml-64 min-h-screen bg-gray-50 flex">
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- HEADER NAVBAR -->
      <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8">
        <div>
          <h1 class="text-xl font-semibold text-gray-900">Pesan Produk</h1>
          <p class="text-xs text-gray-500 mt-0.5">
            Kasir: {{ admin?.username || "Admin" }}
          </p>
        </div>
        <div class="flex items-center gap-4">
          <div class="hidden md:block text-right">
            <p class="text-xs font-medium text-gray-900">{{ currentDate }}</p>
            <p class="text-[11px] text-gray-500">{{ currentTime }}</p>
          </div>
          <div class="h-9 w-9 rounded-full bg-blue-600 flex items-center justify-center text-white text-sm font-semibold shadow-sm">
            {{ admin?.username?.charAt(0).toUpperCase() }}
          </div>
        </div>
      </header>

      <!-- CONTENT -->
      <main class="flex-1 overflow-hidden flex flex-col lg:flex-row gap-8 px-8 py-6">
        <!-- List Produk -->
        <div class="flex-1 overflow-y-auto pr-2 custom-scrollbar" style="max-height: 100%">
          <!-- Search & Filter -->
          <section class="mb-6 flex gap-4">
            <div class="relative flex-1 max-w-md">
              <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <input
                type="text"
                v-model="searchQuery"
                placeholder="Cari produk..."
                class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-200 focus:border-blue-400 shadow-sm bg-white text-gray-900 outline-none text-sm placeholder-gray-400"
              />
            </div>
            <select
              v-model="filterKategori"
              class="px-4 py-2.5 border border-gray-200 rounded-lg bg-white shadow-sm text-sm text-gray-900 focus:ring-2 focus:ring-blue-200 focus:border-blue-400"
            >
              <option value="">Semua Kategori</option>
              <option v-for="kat in kategoris" :key="kat.id" :value="kat.id">
                {{ kat.kategori }}
              </option>
            </select>
          </section>

          <!-- Loading -->
          <div v-if="loading" class="flex justify-center items-center py-20">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-50 rounded-2xl">
              <svg class="animate-spin w-8 h-8 text-blue-500" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
            </div>
          </div>

          <!-- Grid Produk -->
          <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <div
              v-for="produk in filteredProduk"
              :key="produk.id"
              class="group bg-white rounded-lg border border-gray-200 shadow-sm hover:shadow-lg hover:border-blue-300 transition-all duration-300 overflow-hidden"
            >
              <div class="relative w-24 h-24 mx-auto mt-6 mb-4">
                <img
                  v-if="produk.gambar"
                  :src="produk.gambar"
                  alt=""
                  class="w-full h-full object-cover rounded-lg group-hover:scale-105 transition-transform duration-300"
                />
                <div v-else class="w-full h-full rounded-lg bg-gradient-to-br from-blue-50 to-blue-100 flex items-center justify-center">
                  <svg class="w-10 h-10 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                  </svg>
                </div>
                <span class="absolute -top-3 -right-3 bg-blue-500 text-white text-xs font-bold px-2 py-1 rounded-full shadow-sm">
                  {{ produk.stok }}
                </span>
              </div>
              <div class="p-6 pb-4">
                <h3 class="font-semibold text-base text-gray-900 mb-2 text-center line-clamp-2 leading-tight">
                  {{ produk.nama_produk }}
                </h3>
                <p class="text-xs text-gray-500 mb-3 text-center">
                  {{ produk.kategori_nama }}
                </p>
                <div class="text-sm font-bold text-blue-700 mb-3 text-center">
                  {{ formatRupiah(produk.harga) }}
                </div>
                <!-- STATUS -->
                <div class="text-[11px] mb-4 text-center">
                  <span
                    v-if="!produk.stok || parseInt(produk.stok) <= 0"
                    class="inline-block px-2 py-0.5 rounded-full bg-red-50 text-red-700 font-medium"
                  >
                    Stok Habis
                  </span>
                  <span
                    v-else-if="produk.estimasi === '7_hari_kerja'"
                    class="inline-block px-2 py-0.5 rounded-full bg-yellow-50 text-yellow-700"
                  >
                    Pre Order
                  </span>
                  <span v-else class="inline-block px-2 py-0.5 rounded-full bg-green-50 text-green-700">
                    Tersedia
                  </span>
                </div>
                <button
                  @click="addToCart(produk)"
                  :disabled="!produk.stok || parseInt(produk.stok) <= 0"
                  class="w-full px-4 py-2.5 bg-blue-600 text-white rounded-lg font-semibold text-sm hover:bg-blue-700 transition-all shadow-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-gray-100"
                >
                  {{ produk.stok <= 0 ? "Stok Habis" : "Tambah" }}
                </button>
              </div>
            </div>
          </div>

          <!-- Empty -->
          <div v-if="!loading && filteredProduk.length === 0" class="text-center py-20">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-blue-50 rounded-2xl mb-6 mx-auto">
              <svg class="w-10 h-10 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
            </div>
            <p class="text-sm text-gray-600 font-medium">
              Tidak ada produk ditemukan
            </p>
          </div>
        </div>

        <!-- Keranjang -->
        <div class="w-full lg:w-96 bg-white rounded-lg shadow-xl border border-gray-200 flex flex-col overflow-hidden" style="max-height: 100%">
          <div class="px-4 py-3 border-b border-gray-100">
            <h4 class="text-base font-semibold text-gray-900 mb-1">Pesanan</h4>
            <p class="text-[11px] text-gray-500">
              Jumlah item: {{ cart.length }}
            </p>
          </div>
          <!-- Input Barcode -->
          <div class="px-4 py-3 border-b border-gray-100 space-y-1.5">
            <label class="text-[11px] font-semibold text-gray-700">
              Scan / ketik Barcode
            </label>
            <div class="flex gap-2">
              <input
                v-model="barcodeInput"
                type="text"
                placeholder="Contoh: DKV850263349"
                class="flex-1 px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-400"
                @keyup.enter="addToCartByBarcode"
              />
              <button
                @click="addToCartByBarcode"
                class="px-3 py-2 bg-emerald-600 text-white text-xs font-semibold rounded-lg hover:bg-emerald-700"
              >
                Tambah
              </button>
            </div>
          </div>
          <div v-if="cart.length === 0" class="flex-1 flex items-center justify-center text-gray-400 p-8">
            <div class="text-center">
              <div class="inline-flex items-center justify-center w-16 h-16 bg-gray-50 rounded-2xl mb-4 mx-auto">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
              </div>
              <p class="text-sm font-medium">Pesanan kosong</p>
            </div>
          </div>
          <div v-else class="flex-1 space-y-3 overflow-y-auto px-3 pb-4 pt-3 custom-scrollbar">
            <div
              v-for="item in cart"
              :key="item.id"
              class="flex items-start gap-3 px-3 py-3 bg-gradient-to-r from-gray-50 to-gray-100 rounded-lg border border-gray-200 hover:shadow-sm transition-all"
            >
              <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center overflow-hidden flex-shrink-0 mt-0.5">
                <img v-if="item.gambar" :src="item.gambar" class="w-full h-full object-cover" />
                <svg v-else class="w-6 h-6 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
              </div>
              <div class="flex-1 min-w-0">
                <div class="font-medium truncate text-[13px] text-gray-900 mb-0.5">
                  {{ item.nama_produk }}
                </div>
                <div class="text-[11px] text-gray-500 mb-1.5">
                  {{ formatRupiah(item.harga) }}
                  <span
                    v-if="item.estimasi === '7_hari_kerja'"
                    class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-yellow-100 text-yellow-700 font-medium"
                  >
                    PO 7 hari
                  </span>
                </div>
                <div class="flex items-center gap-2">
                  <button
                    @click="decreaseQty(item)"
                    class="w-8 h-8 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 flex items-center justify-center shadow-sm transition-all"
                  >
                    <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                    </svg>
                  </button>
                  <span class="text-sm font-semibold min-w-[20px] text-center text-gray-900">
                    {{ item.qty }}
                  </span>
                  <button
                    @click="increaseQty(item)"
                    class="w-8 h-8 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-sm transition-all"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                  </button>
                </div>
              </div>
              <div class="text-right flex-shrink-0">
                <div class="font-semibold text-[13px] text-gray-900">
                  {{ formatRupiah(item.qty * item.harga) }}
                </div>
                <button
                  @click="removeFromCart(item)"
                  class="text-gray-500 hover:text-red-500 p-1.5 mt-1 rounded-lg hover:bg-red-50 transition-all"
                >
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
          <!-- Ringkasan -->
          <div class="p-6 pt-4 border-t border-gray-100 space-y-3 bg-gradient-to-b from-white to-gray-50">
            <div class="flex justify-between text-sm">
              <span class="text-gray-600 font-medium">Subtotal</span>
              <span class="font-semibold text-gray-900">
                {{ formatRupiah(totalHarga) }}
              </span>
            </div>
            <div class="flex justify-between font-bold text-xl">
              <span class="text-gray-900">Total</span>
              <span class="text-blue-600">
                {{ formatRupiah(totalHarga) }}
              </span>
            </div>
            <!-- Uang bayar & kembalian -->
            <div class="space-y-2 mb-1">
              <div class="flex justify-between items-center text-xs">
                <span class="text-gray-600 font-medium">Uang bayar</span>
                <input
                  v-model="uangBayar"
                  type="number"
                  min="0"
                  class="w-32 px-2 py-1 border border-gray-200 rounded-lg text-right text-xs focus:ring-1 focus:ring-blue-200 focus:border-blue-400"
                  placeholder="0"
                />
              </div>
              <div class="flex justify-between text-xs">
                <span class="text-gray-600 font-medium">Kembalian</span>
                <span class="font-semibold text-emerald-600">
                  {{ formatRupiah(kembalian) }}
                </span>
              </div>
            </div>
            <button
              @click="handleCheckoutClick"
              :disabled="cart.length === 0 || checkoutLoading"
              class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg font-semibold text-sm hover:bg-blue-700 transition-all shadow-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              <svg v-if="checkoutLoading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <span>{{ checkoutLoading ? "Memproses..." : "Checkout" }}</span>
            </button>
          </div>
        </div>
      </main>

      <!-- Success Modal with Print Option -->
      <div v-if="showSuccessModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-md p-8 text-center">
          <div class="inline-flex items-center justify-center w-16 h-16 bg-green-50 rounded-2xl mb-6 mx-auto">
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <h3 class="text-2xl font-bold text-gray-900 mb-3">
            Transaksi Berhasil!
          </h3>
          <p class="text-sm text-gray-600 mb-2">Nomor Transaksi</p>
          <p class="text-lg font-semibold text-gray-900 mb-6">
            #{{ lastTransaksiId }}
          </p>
          <p class="text-sm text-gray-600 mb-2">Total Pembayaran</p>
          <p class="text-3xl font-bold text-blue-600 mb-8">
            {{ formatRupiah(lastTotal) }}
          </p>
          <div class="flex gap-3">
            <button
              @click="printBill"
              class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-all shadow-sm text-sm flex items-center justify-center gap-2"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
              </svg>
              Cetak Bill
            </button>
            <button
              @click="closeSuccessModal"
              class="flex-1 px-6 py-3 bg-gray-100 text-gray-700 rounded-lg font-semibold hover:bg-gray-200 transition-all text-sm shadow-sm"
            >
              Tutup
            </button>
          </div>
        </div>
      </div>

      <!-- Modal Konfirmasi Sebelum Checkout (non-PO) -->
      <div v-if="showConfirmModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden">
          <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-900">
              Konfirmasi Pesanan
            </h3>
            <p class="text-xs text-gray-500 mt-1">
              Cek lagi daftar produk sebelum transaksi diproses.
            </p>
          </div>
          <div class="flex-1 overflow-y-auto px-6 py-4 space-y-2 custom-scrollbar">
            <div v-for="item in cart" :key="item.id" class="flex justify-between text-xs text-gray-700">
              <div class="pr-2">
                <p class="font-medium truncate">{{ item.nama_produk }}</p>
                <p class="text-[11px] text-gray-500">
                  Qty: {{ item.qty }} × {{ formatRupiah(item.harga) }}
                </p>
              </div>
              <div class="text-right font-semibold">
                {{ formatRupiah(item.qty * item.harga) }}
              </div>
            </div>
          </div>
          <div class="px-6 pb-2">
            <div class="flex justify-between text-sm border-t border-gray-100 pt-3">
              <span class="font-medium text-gray-600">Total</span>
              <span class="font-bold text-blue-600">
                {{ formatRupiah(totalHarga) }}
              </span>
            </div>
          </div>
          <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex gap-3">
            <button
              @click="showConfirmModal = false"
              class="flex-1 px-4 py-2.5 border border-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-all text-sm shadow-sm"
            >
              Cek Lagi
            </button>
            <button
              @click="proceedCheckoutAfterConfirm"
              :disabled="checkoutLoading"
              class="flex-1 px-4 py-2.5 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-all shadow-sm text-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              <svg v-if="checkoutLoading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <span>{{ checkoutLoading ? "Memproses..." : "Lanjut Checkout" }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Modal Data Customer (untuk PO) -->
      <div v-if="showCustomerModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden">
          <!-- MODAL HEADER -->
          <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-5 flex-shrink-0">
            <h3 class="text-lg font-semibold text-white">Data Customer</h3>
          </div>
          <!-- MODAL BODY -->
          <div class="flex-1 overflow-y-auto p-6 space-y-4">
            <p class="text-sm text-gray-600">
              Isi data customer sebelum checkout. Wajib untuk pesanan PO (7 hari).
            </p>
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-semibold text-gray-900 mb-2">Nama Customer *</label>
                <input
                  v-model="customerNama"
                  type="text"
                  class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:border-blue-400 focus:ring-2 focus:ring-blue-100/50 transition-all text-gray-900 bg-white text-sm shadow-sm"
                  required
                />
              </div>
              <div>
                <label class="block text-sm font-semibold text-gray-900 mb-2">No. Telepon / WA *</label>
                <input
                  v-model="customerPhone"
                  type="text"
                  class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:border-blue-400 focus:ring-2 focus:ring-blue-100/50 transition-all text-gray-900 bg-white text-sm shadow-sm"
                />
              </div>
              <div>
                <label class="block text-sm font-semibold text-gray-900 mb-2">Email (opsional)</label>
                <input
                  v-model="customerEmail"
                  type="email"
                  class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:border-blue-400 focus:ring-2 focus:ring-blue-100/50 transition-all text-gray-900 bg-white text-sm shadow-sm"
                />
              </div>
            </div>
          </div>
          <!-- MODAL FOOTER -->
          <div class="px-6 py-5 bg-gray-50 border-t border-gray-100 flex gap-3">
            <button
              @click="showCustomerModal = false"
              class="flex-1 px-4 py-3 border border-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-all text-sm shadow-sm"
            >
              Batal
            </button>
            <button
              @click="handleCheckoutWithCustomer"
              :disabled="checkoutLoading"
              class="flex-1 px-4 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-all shadow-sm text-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              <svg v-if="checkoutLoading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <span>{{ checkoutLoading ? "Memproses..." : "Simpan & Checkout" }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Print Bill Template (Hidden) -->
      <div id="printBill" class="hidden">
        <div class="p-8 max-w-md mx-auto">
          <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Kasir Rivora</h1>
            <p class="text-sm text-gray-600">Jl. Jangan Rindu No. 23, Kota Lonly</p>
            <p class="text-sm text-gray-600">Telp: 08123456789</p>
          </div>
          <div class="border-t border-b border-gray-300 py-3 mb-4">
            <div class="flex justify-between text-sm">
              <span>No. Transaksi:</span>
              <span class="font-bold">#{{ lastTransaksiId }}</span>
            </div>
            <div class="flex justify-between text-sm">
              <span>Tanggal:</span>
              <span>{{ lastTransaksiDate }}</span>
            </div>
            <div class="flex justify-between text-sm">
              <span>Kasir:</span>
              <span>{{ admin?.username }}</span>
            </div>
          </div>
          <table class="w-full mb-4">
            <thead>
              <tr class="border-b border-gray-300">
                <th class="text-left text-sm py-2">Item</th>
                <th class="text-center text-sm py-2">Qty</th>
                <th class="text-right text-sm py-2">Harga</th>
                <th class="text-right text-sm py-2">Total</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in lastCartItems" :key="item.produk_id" class="border-b border-gray-200">
                <td class="text-sm py-2">
                  {{ item.nama_produk }}
                  <div v-if="item.estimasi === '7_hari_kerja'" class="text-[10px] text-yellow-700">
                    PO (estimasi selesai maks. 7 hari kerja)
                  </div>
                  <div v-else class="text-[10px] text-green-700">
                    Ready stock (langsung ambil)
                  </div>
                </td>
                <td class="text-center text-sm py-2">{{ item.qty }}</td>
                <td class="text-right text-sm py-2">
                  {{ formatRupiah(item.harga) }}
                </td>
                <td class="text-right text-sm py-2">
                  {{ formatRupiah(item.subtotal) }}
                </td>
              </tr>
            </tbody>
          </table>
          <div class="border-t border-gray-300 pt-3 mb-3">
            <div class="flex justify-between text-lg font-bold">
              <span>TOTAL:</span>
              <span>{{ formatRupiah(lastTotal) }}</span>
            </div>
          </div>
          <div class="border-t border-gray-300 pt-2 mb-3 text-sm space-y-1">
            <div class="flex justify-between">
              <span>Uang bayar:</span>
              <span>{{ formatRupiah(lastUangBayar) }}</span>
            </div>
            <div class="flex justify-between">
              <span>Kembalian:</span>
              <span>{{ formatRupiah(lastKembalian) }}</span>
            </div>
          </div>
          <p v-if="lastCartItems.some((i) => i.estimasi === '7_hari_kerja')" class="text-xs text-gray-600 mb-4">
            Transaksi ini mengandung item PO. Item bertanda "PO" adalah pesanan pre-order dengan estimasi selesai maks. 7 hari kerja. Kami akan menghubungi Anda saat pesanan siap diambil.
          </p>
          <p v-else class="text-xs text-gray-600 mb-4">
            Semua item pada transaksi ini adalah ready stock dan dapat langsung diambil.
          </p>
          <div class="text-center text-sm text-gray-600">
            <p>Terima kasih atas kunjungan Anda!</p>
            <p>Barang yang sudah dibeli tidak dapat ditukar/dikembalikan</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>


<script setup>
definePageMeta({ layout: "kasir" });
import axios from "axios";
import { ref, computed, onMounted } from "vue";
import { useRouter } from "vue-router";

const config = useRuntimeConfig();
const router = useRouter();

const admin = ref(null);
const produkList = ref([]);
const kategoris = ref([]);
const searchQuery = ref("");
const filterKategori = ref("");
const cart = ref([]);
const loading = ref(true);
const checkoutLoading = ref(false);
const showSuccessModal = ref(false);
const lastTotal = ref(0);
const lastTransaksiId = ref("");
const lastTransaksiDate = ref("");
const lastCartItems = ref([]);
const currentDate = ref("");
const currentTime = ref("");

// data customer
const customerNama = ref("");
const customerPhone = ref("");
const customerEmail = ref("");
const showCustomerModal = ref(false);

// modal konfirmasi sebelum checkout (non-PO)
const showConfirmModal = ref(false);

// BARCODE input
const barcodeInput = ref("");

// uang bayar & kembalian
const uangBayar = ref("");
const kembalian = computed(() => {
  const bayar = parseFloat(uangBayar.value || 0);
  const total = totalHarga.value || 0;
  const hasil = bayar - total;
  return hasil > 0 ? hasil : 0;
});
const lastUangBayar = ref(0);
const lastKembalian = ref(0);

const filteredProduk = computed(() => {
  let filtered = produkList.value;

  if (searchQuery.value) {
    filtered = filtered.filter((p) =>
      p.nama_produk.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
  }

  if (filterKategori.value) {
    filtered = filtered.filter((p) => p.kategori_id == filterKategori.value);
  }

  return filtered;
});

const totalHarga = computed(() =>
  cart.value.reduce((sum, item) => sum + item.qty * item.harga, 0)
);

const updateDateTime = () => {
  const now = new Date();
  currentDate.value = now.toLocaleDateString("id-ID", {
    weekday: "long",
    year: "numeric",
    month: "long",
    day: "numeric",
  });
  currentTime.value = now.toLocaleTimeString("id-ID");
};

onMounted(() => {
  const adminData = sessionStorage.getItem("admin");
  if (!adminData) {
    router.push("/login");
    return;
  }
  admin.value = JSON.parse(adminData);
  fetchKategoris();
  fetchProduks();
  updateDateTime();
  setInterval(updateDateTime, 1000);
});

const fetchKategoris = async () => {
  try {
    const { data } = await axios.get(`${config.public.apiBase}/kategori`);
    kategoris.value = data;
  } catch (error) {
    console.error("Error fetching kategoris:", error);
  }
};

const fetchProduks = async () => {
  loading.value = true;
  try {
    const { data } = await axios.get(`${config.public.apiBase}/produk`);
    produkList.value = data;
  } catch (error) {
    console.error("Error fetching produks:", error);
    alert("Gagal memuat data produk");
  } finally {
    loading.value = false;
  }
};

// SEMUA produk dibatasi stok
function addToCart(produk) {
  if (produk.stok <= 0) {
    alert("Stok produk habis!");
    return;
  }

  const found = cart.value.find((item) => item.id === produk.id);
  if (found) {
    if (found.qty >= produk.stok) {
      alert("Stok tidak mencukupi!");
      return;
    }
    found.qty++;
  } else {
    cart.value.push({
      ...produk,
      qty: 1,
      ketersediaan: produk.ketersediaan,
      estimasi: produk.estimasi,
    });
  }
}

// tambah ke keranjang berdasarkan barcode
async function addToCartByBarcode() {
  const kode = barcodeInput.value.trim();
  if (!kode) return;

  try {
    const { data } = await axios.get(
      `${config.public.apiBase}/produk/barcode/${kode}`
    );

    const produk = {
      id: data.id_produk || data.id,
      nama_produk: data.nama_produk,
      harga: parseFloat(data.harga_jual || data.harga),
      stok: data.stok,
      gambar: data.gambar,
      kategori_nama: data.kategori_nama,
      ketersediaan: data.ketersediaan || "tersedia",
      estimasi: data.estimasi || "langsung_ambil",
      barcode: data.barcode,
    };

    addToCart(produk);
    barcodeInput.value = "";
  } catch (error) {
    if (error.response?.status === 404) {
      alert("Produk dengan barcode tersebut tidak ditemukan.");
    } else {
      alert("Gagal mengambil data produk dari barcode.");
    }
  }
}

function increaseQty(item) {
  if (item.qty >= item.stok) {
    alert("Stok tidak mencukupi!");
    return;
  }
  item.qty++;
}

function decreaseQty(item) {
  if (item.qty > 1) {
    item.qty--;
  } else {
    removeFromCart(item);
  }
}

function removeFromCart(item) {
  const idx = cart.value.findIndex((i) => i.id === item.id);
  if (idx !== -1) cart.value.splice(idx, 1);
}

// klik tombol checkout di UI
function handleCheckoutClick() {
  if (cart.value.length === 0) return;

  const hasPO = cart.value.some((i) => i.estimasi === "7_hari_kerja");
  if (hasPO) {
    // kalau ada PO, minta data customer dulu
    showCustomerModal.value = true;
  } else {
    // non-PO, tampilkan konfirmasi daftar item
    showConfirmModal.value = true;
  }
}

// lanjut checkout setelah user isi data customer (PO)
async function handleCheckoutWithCustomer() {
  const hasPO = cart.value.some((i) => i.estimasi === "7_hari_kerja");

  if (hasPO && (!customerNama.value.trim() || !customerPhone.value.trim())) {
    alert("Nama dan no telepon customer wajib diisi untuk pesanan PO.");
    return;
  }

  showCustomerModal.value = false;
  await checkout();
}

// lanjut checkout setelah user konfirmasi (non-PO)
async function proceedCheckoutAfterConfirm() {
  showConfirmModal.value = false;
  await checkout();
}

// fungsi utama proses checkout
async function checkout() {
  if (cart.value.length === 0) return;

  // SAFEGUARD: validasi lagi untuk PO
  const hasPO = cart.value.some((i) => i.estimasi === "7_hari_kerja");
  if (hasPO && (!customerNama.value.trim() || !customerPhone.value.trim())) {
    alert("Nama dan no telepon customer wajib diisi untuk pesanan PO.");
    checkoutLoading.value = false;
    return;
  }

  checkoutLoading.value = true;

  try {
    // validasi stok untuk SEMUA item
    for (const item of cart.value) {
      if (item.stok < item.qty) {
        alert(`Stok ${item.nama_produk} tidak cukup. Sisa: ${item.stok}`);
        checkoutLoading.value = false;
        return;
      }
    }

    // validasi uang bayar
    const bayar = parseFloat(uangBayar.value || 0);
    if (bayar < totalHarga.value) {
      alert("Uang bayar kurang dari total. Mohon cek lagi.");
      checkoutLoading.value = false;
      return;
    }

    const transaksiData = {
      admin_id: admin.value.id,
      total_harga: totalHarga.value,
      uang_bayar: bayar,
      kembalian: kembalian.value,
      customer_nama: customerNama.value || null,
      customer_phone: customerPhone.value || null,
      customer_email: customerEmail.value || null,
      items: cart.value.map((item) => ({
        produk_id: item.id,
        nama_produk: item.nama_produk,
        qty: item.qty,
        harga: item.harga,
        subtotal: item.qty * item.harga,
        ketersediaan: item.ketersediaan,
        estimasi: item.estimasi,
      })),
    };

    const { data } = await axios.post(
      `${config.public.apiBase}/transaksi`,
      transaksiData
    );

    lastTotal.value = totalHarga.value;
    lastTransaksiId.value = data.transaksi?.id || "N/A";
    lastTransaksiDate.value =
      data.transaksi?.created_at || new Date().toISOString();
    lastCartItems.value = transaksiData.items;
    lastUangBayar.value = bayar;
    lastKembalian.value = kembalian.value;

    // reset cart & input
    cart.value = [];
    uangBayar.value = "";
    customerNama.value = "";
    customerPhone.value = "";
    customerEmail.value = "";

    // refresh produk biar stok otomatis turun di UI
    await fetchProduks();

    showSuccessModal.value = true;
  } catch (error) {
    console.error("Error saat checkout:", error);
    alert("Terjadi kesalahan saat memproses transaksi.");
  } finally {
    checkoutLoading.value = false;
  }
}

function printBill() {
  const printContent = document.getElementById("printBill").innerHTML;
  const originalContent = document.body.innerHTML;

  document.body.innerHTML = printContent;
  window.print();
  document.body.innerHTML = originalContent;

  window.location.reload();
}

function closeSuccessModal() {
  showSuccessModal.value = false;
}

function formatRupiah(angka) {
  if (typeof angka !== "number") {
    angka = parseFloat(angka) || 0;
  }
  return "Rp " + angka.toLocaleString("id-ID");
}
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
  height: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
.custom-scrollbar {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
}

@media print {
  body * {
    visibility: hidden;
  }
  #printBill,
  #printBill * {
    visibility: visible;
  }
  #printBill {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
  }
}
</style>
