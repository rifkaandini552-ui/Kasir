<template>
  <div class="flex h-screen bg-gray-100">
    <Sidebar :admin="admin" />
    <div class="flex-1 flex flex-col overflow-hidden">
      <slot />
    </div>
  </div>
</template>
<script setup>
import Sidebar from '~/components/Sidebar.vue'
const admin = ref(null)
onMounted(() => {
  const data =sessionStorage.getItem('admin')
  if (!data) return navigateTo('/login')
  admin.value = JSON.parse(data)
})
</script>
