<template>
  <aside
    class="fixed top-0 left-0 w-64 h-screen bg-gradient-to-b from-gray-100 to-gray-50 border-r border-gray-200 flex flex-col z-30 shadow-sm"
  >
    <!-- Logo / Brand -->
    <div class="flex items-center h-16 px-5 border-b border-gray-200">
      <div class="relative w-10 h-10 mr-3 flex items-center justify-center">
        
        <!-- Silver Background -->
        <div class="absolute inset-0 bg-gradient-to-br from-gray-400 to-gray-500 rounded-xl shadow-sm"></div>

        <!-- Decorative Accent -->
        <div class="absolute -top-1 -right-1 w-3 h-3 bg-gray-300 rounded-full opacity-80"></div>

        <!-- Logo -->
        <div class="relative w-8 h-8 bg-white/30 backdrop-blur-[1px] rounded-lg flex items-center justify-center overflow-hidden border border-white/40">
          <img
            src="/assets/logoKasir71.png"
            alt="Logo Sistem Kasir 71"
            class="w-6 h-6 object-contain"
          />
        </div>
      </div>

      <div class="flex flex-col">
        <span class="font-bold text-[15px] tracking-tight text-gray-900 leading-tight">
          Kasir 71
        </span>
        <span class="text-[11px] text-gray-500 font-medium tracking-wide uppercase mt-[-2px]">
          Administrator
        </span>
      </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 px-3 pt-6 pb-4">
      <ul class="space-y-1">

        <!-- Dashboard -->
        <li>
          <NuxtLink
            to="/admin/dashboard"
            :class="navClass('/admin/dashboard')"
            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-[14px] font-medium transition-all duration-200 group"
          >
            <span
              class="w-1 h-6 rounded-r-full transition-all duration-300"
              :class="
                route.path === '/admin/dashboard'
                  ? 'bg-gradient-to-b from-gray-400 to-gray-500'
                  : 'bg-transparent group-hover:bg-gray-300'
              "
            ></span>

            <Icon
              :icon="
                route.path === '/admin/dashboard'
                  ? 'solar:home-2-bold'
                  : 'solar:home-2-linear'
              "
              class="w-5 h-5 transition-all duration-200"
              :class="
                route.path === '/admin/dashboard'
                  ? 'text-gray-800'
                  : 'text-gray-500 group-hover:text-gray-700'
              "
            />

            <span
              :class="
                route.path === '/admin/dashboard'
                  ? 'text-gray-900 font-semibold'
                  : 'text-gray-700 group-hover:text-gray-900'
              "
            >
              Dashboard
            </span>
          </NuxtLink>
        </li>

        <!-- Kelola Admin -->
        <li>
          <NuxtLink
            to="/admin/admin"
            :class="navClass('/admin/admin')"
            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-[14px] font-medium transition-all duration-200 group"
          >
            <span
              class="w-1 h-6 rounded-r-full transition-all duration-300"
              :class="
                route.path === '/admin/admin'
                  ? 'bg-gradient-to-b from-gray-400 to-gray-500'
                  : 'bg-transparent group-hover:bg-gray-300'
              "
            ></span>

            <Icon
              :icon="
                route.path === '/admin/admin'
                  ? 'solar:users-group-rounded-bold'
                  : 'solar:users-group-rounded-linear'
              "
              class="w-5 h-5 transition-all duration-200"
              :class="
                route.path === '/admin/admin'
                  ? 'text-gray-800'
                  : 'text-gray-500 group-hover:text-gray-700'
              "
            />

            <span
              :class="
                route.path === '/admin/admin'
                  ? 'text-gray-900 font-semibold'
                  : 'text-gray-700 group-hover:text-gray-900'
              "
            >
              Kelola Admin
            </span>
          </NuxtLink>
        </li>

        <!-- Laporan -->
        <li>
          <NuxtLink
            to="/admin/laporan"
            :class="navClass('/admin/laporan')"
            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-[14px] font-medium transition-all duration-200 group"
          >
            <span
              class="w-1 h-6 rounded-r-full transition-all duration-300"
              :class="
                route.path === '/admin/laporan'
                  ? 'bg-gradient-to-b from-gray-400 to-gray-500'
                  : 'bg-transparent group-hover:bg-gray-300'
              "
            ></span>

            <Icon
              :icon="
                route.path === '/admin/laporan'
                  ? 'solar:chart-square-bold'
                  : 'solar:chart-square-linear'
              "
              class="w-5 h-5 transition-all duration-200"
              :class="
                route.path === '/admin/laporan'
                  ? 'text-gray-800'
                  : 'text-gray-500 group-hover:text-gray-700'
              "
            />

            <span
              :class="
                route.path === '/admin/laporan'
                  ? 'text-gray-900 font-semibold'
                  : 'text-gray-700 group-hover:text-gray-900'
              "
            >
              Laporan
            </span>
          </NuxtLink>
        </li>

        <!-- Profile -->
        <li>
          <NuxtLink
            to="/admin/profile"
            :class="navClass('/admin/profile')"
            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-[14px] font-medium transition-all duration-200 group"
          >
            <span
              class="w-1 h-6 rounded-r-full transition-all duration-300"
              :class="
                route.path === '/admin/profile'
                  ? 'bg-gradient-to-b from-gray-400 to-gray-500'
                  : 'bg-transparent group-hover:bg-gray-300'
              "
            ></span>

            <Icon
              :icon="
                route.path === '/admin/profile'
                  ? 'solar:user-rounded-bold'
                  : 'solar:user-rounded-linear'
              "
              class="w-5 h-5 transition-all duration-200"
              :class="
                route.path === '/admin/profile'
                  ? 'text-gray-800'
                  : 'text-gray-500 group-hover:text-gray-700'
              "
            />

            <span
              :class="
                route.path === '/admin/profile'
                  ? 'text-gray-900 font-semibold'
                  : 'text-gray-700 group-hover:text-gray-900'
              "
            >
              Profile
            </span>
          </NuxtLink>
        </li>

      </ul>
    </nav>

    <!-- Logout -->
    <div class="px-5 pb-6 pt-2 mt-auto">
      <button
        @click="handleLogout"
        class="group flex items-center w-full px-4 py-2.5 bg-gradient-to-r from-gray-100 to-gray-200 hover:from-gray-200 hover:to-gray-300 rounded-lg font-semibold gap-3 text-gray-700 hover:text-gray-900 text-sm transition-all duration-200 border border-gray-300 hover:border-gray-400 shadow-sm hover:shadow"
      >
        <Icon
          icon="lucide:log-out"
          class="w-5 h-5 text-gray-600 group-hover:text-gray-800 transition-all duration-200"
        />
        <span>Logout</span>
      </button>
    </div>
  </aside>
</template>

<script setup>
import { Icon } from "@iconify/vue";

const route = useRoute();

const props = defineProps({
  admin: Object,
});

function navClass(path) {
  return route.path === path
    ? "bg-gradient-to-r from-gray-200 to-gray-100 border border-gray-300"
    : "hover:bg-gradient-to-r hover:from-gray-100 hover:to-gray-50 hover:border hover:border-gray-200";
}

function handleLogout() {
  sessionStorage.removeItem("admin");
  navigateTo("/login");
}
</script>