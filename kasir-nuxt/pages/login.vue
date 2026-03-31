<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50">
    <div class="bg-white shadow-md rounded-2xl px-10 py-12 w-full max-w-md border border-gray-200">
      
      <div class="flex items-center justify-center mb-8">
        <div class="flex items-center">
          <span class="font-extrabold text-2xl text-gray-900 tracking-wider">
            Kasir Rivora 
          </span>
        </div>
      </div>

      <div v-if="error" class="mb-6 bg-red-50 border border-red-100 text-red-700 px-4 py-2 rounded-lg text-sm flex items-center">
        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
        {{ error }}
      </div>
      <div v-if="success" class="mb-6 bg-green-50 border border-green-100 text-green-700 px-4 py-2 rounded-lg text-sm flex items-center">
        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        {{ success }}
      </div>

      <form v-if="!showForgot && !showRegister" @submit.prevent="handleLogin" class="space-y-5 mt-4">
        <div>
          <label class="block text-xs font-semibold mb-1 text-gray-700">Email</label>
          <input v-model="form.email" type="email" placeholder="Email" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" autocomplete="username" required />
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1 text-gray-700">Password</label>
          <div class="relative">
            <input v-model="form.password" :type="showPassword ? 'text' : 'password'" placeholder="Password" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" autocomplete="current-password" required />
            <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-600" tabindex="-1">
              <svg v-if="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.94 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
              </svg>
              <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M3 3l3.59 3.59" />
              </svg>
            </button>
          </div>
        </div>
        <div class="flex items-center justify-between">
          <label class="flex items-center text-xs text-gray-500">
            <input type="checkbox" class="rounded text-blue-500 border-gray-300 focus:ring-blue-500" />
            <span class="ml-1">Ingat saya</span>
          </label>
          <button type="button" @click="showForgot = true; showRegister = false" class="text-xs text-blue-600 hover:underline font-semibold">
            Lupa password?
          </button>
        </div>
        <button type="submit" :disabled="loading" class="w-full bg-blue-600 hover:bg-blue-700 transition text-white font-bold py-3 rounded-lg shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
          <span v-if="!loading">Masuk</span>
          <span v-else>Memproses...</span>
        </button>
        <div class="pt-2 text-center text-xs text-gray-500">
          Belum punya akun?
          <button type="button" @click="showRegister = true; showForgot = false" class="text-blue-600 font-semibold hover:underline ml-1">
            Daftar sebagai Kasir
          </button>
        </div>
      </form>

      <div v-else-if="showForgot" class="mt-2 space-y-5">
        
        <form v-if="!showOtp && !showReset" @submit.prevent="handleForgot" class="space-y-5">
          <div class="text-center">
            <h2 class="text-xl font-bold text-gray-800 mb-1">Lupa Password</h2>
            <p class="text-gray-500 text-sm">
              Masukkan email akun kasir Anda untuk menerima kode OTP via WhatsApp.
            </p>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1 text-gray-700">Email</label>
            <input v-model="forgotEmail" type="email" placeholder="Email" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" required />
          </div>
          <div>
            <button type="submit" :disabled="loading" class="w-full bg-blue-600 hover:bg-blue-700 transition text-white font-bold py-3 rounded-lg shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
              <span v-if="!loading">Kirim Kode OTP</span>
              <span v-else>Memproses...</span>
            </button>
            <button type="button" @click="() => { showForgot = false; showOtp = false; showReset = false; }" class="block mx-auto mt-3 text-xs text-gray-500 hover:underline">
              Kembali ke Login
            </button>
          </div>
        </form>

        <form v-if="showOtp" @submit.prevent="handleVerifyOtp" class="space-y-5">
          <div class="text-center">
            <h2 class="text-xl font-bold text-gray-800 mb-1">Verifikasi OTP</h2>
            <p class="text-gray-500 text-xs">
              Masukkan 6 digit kode OTP yang telah dikirim ke WhatsApp Anda.
            </p>
          </div>
          <div>
            <input v-model="otpCode" type="text" maxlength="6" placeholder="______" class="w-full text-center tracking-widest text-2xl font-bold px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" required />
          </div>
          <div>
            <button type="submit" :disabled="loading" class="w-full bg-blue-600 hover:bg-blue-700 transition text-white font-bold py-3 rounded-lg shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
              <span v-if="!loading">Verifikasi Kode</span>
              <span v-else>Memproses...</span>
            </button>
            <button type="button" @click="() => { showOtp = false; }" class="block mx-auto mt-3 text-xs text-gray-500 hover:underline">
              Ganti Email
            </button>
          </div>
        </form>

        <div v-if="showReset" class="mt-4 border-t pt-4">
          <p class="text-xs text-gray-500 mb-2">
            Ganti password untuk:
            <span class="font-semibold">{{ resetEmail }}</span>
          </p>
          <form @submit.prevent="handleResetPassword" class="space-y-4">
            <div>
              <label class="block text-xs font-semibold mb-1 text-gray-700">Password Baru</label>
              <input v-model="newPassword" type="password" minlength="6" required placeholder="Minimal 6 karakter" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1 text-gray-700">Konfirmasi Password</label>
              <input v-model="newPasswordConfirmation" type="password" minlength="6" required placeholder="Ulangi password baru" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" />
            </div>
            <button type="submit" :disabled="loading" class="w-full bg-blue-600 hover:bg-blue-700 transition text-white font-bold py-3 rounded-lg shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
              <span v-if="!loading">Kirim Permintaan Ganti Password</span>
              <span v-else>Memproses...</span>
            </button>
            <p class="mt-2 text-[11px] text-gray-500 text-center">
              Setelah dikirim, permintaan menunggu persetujuan Super Admin.
            </p>
          </form>
        </div>
      </div>

      <form v-else-if="showRegister" @submit.prevent="handleRegisterKasir" class="space-y-5 mt-2">
        <div class="text-center">
          <h2 class="text-xl font-bold text-gray-800 mb-1">Daftar Kasir</h2>
          <p class="text-gray-500 text-sm">Buat akun kasir baru untuk dapat menggunakan sistem kasir.</p>
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1 text-gray-700">Username</label>
          <input v-model="registerForm.username" type="text" placeholder="Username" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" required />
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1 text-gray-700">Email</label>
          <input v-model="registerForm.email" type="email" placeholder="Email" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" required />
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1 text-gray-700">Password</label>
          <input v-model="registerForm.password" type="password" placeholder="Minimal 6 karakter" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 bg-gray-50 transition" required minlength="6" />
        </div>
        <button type="submit" :disabled="loading" class="w-full bg-blue-600 hover:bg-blue-700 transition text-white font-bold py-3 rounded-lg shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
          <span v-if="!loading">Daftar</span>
          <span v-else>Memproses...</span>
        </button>
        <button type="button" @click="showRegister = false" class="block mx-auto mt-3 text-xs text-gray-500 hover:underline">
          Kembali ke Login
        </button>
      </form>

      <p class="text-center text-xs text-gray-400 mt-8">
        ©2024 Kasir Rivora. Hak cipta dilindungi.
      </p>
    </div>
  </div>
</template>

<script setup>
import axios from "axios";
import { ref } from "vue";
// Jika menggunakan Nuxt 3, useRuntimeConfig() dan navigateTo() sudah auto-imported

const config = useRuntimeConfig();
const form = ref({ email: "", password: "" });
const registerForm = ref({ username: "", email: "", password: "" });

// State UI Navigasi
const showPassword = ref(false);
const showForgot = ref(false);
const showRegister = ref(false);
const loading = ref(false);
const error = ref("");
const success = ref("");

// State Reset Password & OTP
const forgotEmail = ref("");
const showOtp = ref(false); // State baru untuk menampilkan form OTP
const otpCode = ref("");    // Menyimpan input OTP dari user
const showReset = ref(false);
const resetAdminId = ref(null);
const resetEmail = ref("");
const newPassword = ref("");
const newPasswordConfirmation = ref("");

// --- METHODS ---

const handleLogin = async () => {
  loading.value = true;
  error.value = "";
  success.value = "";
  try {
    const { data } = await axios.post(`${config.public.apiBase}/login`, form.value);
    sessionStorage.setItem("admin", JSON.stringify(data.admin));

    if (data.admin.level === "super_admin") {
      navigateTo("/admin/dashboard");
    } else {
      navigateTo("/kasir/kategori");
    }
  } catch (err) {
    error.value = err.response?.data?.message || "Email atau password salah. Coba lagi.";
  } finally {
    loading.value = false;
  }
};

// Tahap 1: Kirim Email ke Backend agar Backend menembak API Fonnte
const handleForgot = async () => {
  loading.value = true;
  error.value = "";
  success.value = "";
  showReset.value = false;
  showOtp.value = false;

  try {
    // Backend HANYA mengecek email dan mengirim OTP ke WA user via Fonnte.
    const { data } = await axios.post(`${config.public.apiBase}/forgot-password`, {
      email: forgotEmail.value,
    });

    // Pindah ke tampilan OTP
    showOtp.value = true;
    success.value = data.message || "Kode OTP telah dikirim ke WhatsApp Anda. Silakan cek.";
  } catch (err) {
    error.value = err.response?.data?.message || "Email tidak ditemukan di sistem.";
  } finally {
    loading.value = false;
  }
};

// Tahap 2: Verifikasi OTP ke Backend
const handleVerifyOtp = async () => {
  loading.value = true;
  error.value = "";
  success.value = "";

  try {
    // Cek kecocokan OTP di backend. Jika cocok, backend akan mengembalikan admin_id
    const { data } = await axios.post(`${config.public.apiBase}/verify-otp`, {
      email: forgotEmail.value,
      otp: otpCode.value
    });

    // Pindah ke tampilan Reset Password
    resetAdminId.value = data.admin_id;
    resetEmail.value = data.email || forgotEmail.value;
    
    showOtp.value = false;
    showReset.value = true;
    success.value = "Kode OTP Valid. Silakan masukkan password baru Anda di bawah.";
  } catch (err) {
    error.value = err.response?.data?.message || "Kode OTP salah atau sudah kedaluwarsa.";
  } finally {
    loading.value = false;
  }
};

// Tahap 3: Kirim Password Baru
const handleResetPassword = async () => {
  if (!resetAdminId.value) {
    error.value = "Data admin tidak valid. Ulangi proses lupa password.";
    return;
  }

  loading.value = true;
  error.value = "";
  success.value = "";
  try {
    await axios.post(`${config.public.apiBase}/reset-password-request`, {
      admin_id: resetAdminId.value,
      new_password: newPassword.value,
      new_password_confirmation: newPasswordConfirmation.value,
    });

    success.value = "Permintaan ganti password berhasil dikirim. Menunggu persetujuan Super Admin.";
    
    // Reset semua state
    newPassword.value = "";
    newPasswordConfirmation.value = "";
    forgotEmail.value = "";
    otpCode.value = "";
    showReset.value = false;
    showOtp.value = false;
    showForgot.value = false;
  } catch (err) {
    error.value = err.response?.data?.message || "Gagal mengirim permintaan ganti password. Coba lagi.";
  } finally {
    loading.value = false;
  }
};

const handleRegisterKasir = async () => {
  loading.value = true;
  error.value = "";
  success.value = "";
  try {
    await axios.post(`${config.public.apiBase}/register-kasir`, {
      username: registerForm.value.username,
      email: registerForm.value.email,
      password: registerForm.value.password,
      level: "kasir",
    });
    success.value = "Pendaftaran kasir berhasil. Menunggu persetujuan super admin sebelum bisa login.";
    registerForm.value = { username: "", email: "", password: "" };
    showRegister.value = false;
  } catch (err) {
    error.value = err.response?.data?.message || "Gagal mendaftar. Pastikan email dan username belum digunakan.";
  } finally {
    loading.value = false;
  }
};
</script>