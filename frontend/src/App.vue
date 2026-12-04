<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from './stores/auth'
import ToastHost from './components/ToastHost.vue'

const router = useRouter()
const auth = useAuthStore()

function handleExpired() {
  if (!auth.isAuthenticated) return
  auth.clear()
  router.push({ name: 'login', query: { expired: '1' } })
}

onMounted(() => window.addEventListener('auth:expired', handleExpired))
onUnmounted(() => window.removeEventListener('auth:expired', handleExpired))
</script>

<template>
  <router-view />
  <ToastHost />
</template>
