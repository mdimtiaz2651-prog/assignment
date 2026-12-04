<script setup>
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import Icon from './Icon.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const menuOpen = ref(false)

const nav = [
  { to: '/', label: 'Dashboard', icon: 'dashboard' },
  { to: '/research-items', label: 'Research items', icon: 'items' },
  { to: '/papers', label: 'Papers', icon: 'papers' },
  { to: '/reading-list', label: 'Reading list', icon: 'reading' },
]

watch(() => route.fullPath, () => {
  menuOpen.value = false
})

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="shell">
    <div v-if="menuOpen" class="sidebar-scrim" @click="menuOpen = false" />

    <aside :class="['sidebar', { open: menuOpen }]">
      <div class="brand">
        <div class="brand-mark">F</div>
        <div>
          <div class="brand-name">Fieldnotes</div>
          <div class="brand-sub">PhD research tracker</div>
        </div>
      </div>

      <nav class="nav">
        <div class="nav-label">Workspace</div>
        <router-link
          v-for="item in nav"
          :key="item.to"
          :to="item.to"
          class="nav-link"
        >
          <Icon :name="item.icon" />
          <span>{{ item.label }}</span>
        </router-link>
      </nav>

      <div class="sidebar-foot">
        <div class="sidebar-user">
          <div class="avatar">{{ auth.initials }}</div>
          <div>
            <div class="sidebar-user-name">{{ auth.user?.name }}</div>
            <div class="sidebar-user-role">{{ auth.user?.role }}</div>
          </div>
        </div>
        <button type="button" class="btn btn-ghost sidebar-logout" @click="logout">
          <Icon name="logout" :size="15" />
          Sign out
        </button>
      </div>
    </aside>

    <div class="main">
      <button type="button" class="btn btn-ghost mobile-menu mobile-toggle" @click="menuOpen = !menuOpen">
        <Icon name="menu" :size="16" />
        Menu
      </button>
      <slot />
    </div>
  </div>
</template>
