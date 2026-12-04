<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useCartStore } from '../stores/cart'
import { useWishlistStore } from '../stores/wishlist'
import { useUiStore } from '../stores/ui'
import Icon from './Icon.vue'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const cart = useCartStore()
const wishlist = useWishlistStore()
const ui = useUiStore()
const search = ref('')

const initial = computed(() => (auth.user?.name || 'U').charAt(0).toUpperCase())

function submitSearch() {
  const term = search.value.trim()
  router.push({ name: 'shop', query: term ? { search: term } : {} })
  ui.toggleMenu(false)
}

async function signOut() {
  await auth.logout()
  cart.reset()
  wishlist.reset()
  ui.toast('You have been signed out.', 'info')
  router.push('/')
}

function handleUnauthorized() {
  auth.clear()
  cart.reset()
  wishlist.reset()
  if (route.meta.requiresAuth) {
    router.push({ name: 'login', query: { redirect: route.fullPath } })
  }
}

watch(
  () => ui.mobileMenuOpen,
  (open) => document.body.classList.toggle('menu-open', open),
)

onMounted(() => {
  window.addEventListener('lumen:unauthorized', handleUnauthorized)
  if (auth.isAuthenticated) {
    auth.fetchProfile().catch(() => {})
    cart.fetch().catch(() => {})
    wishlist.fetch().catch(() => {})
  }
})

onUnmounted(() => {
  window.removeEventListener('lumen:unauthorized', handleUnauthorized)
  document.body.classList.remove('menu-open')
})
</script>

<template>
  <div class="announcement">Free shipping on orders over $120 · Demo SSLCommerz checkout</div>
  <header class="site-header">
    <div class="container header-inner">
      <RouterLink to="/" class="logo" aria-label="Lumen Store home">
        <span class="logo-mark"><Icon name="spark" :size="17" /></span>
        <span>Lumen</span>
      </RouterLink>

      <nav class="nav-links" aria-label="Main navigation">
        <RouterLink to="/" class="nav-link">Home</RouterLink>
        <RouterLink to="/shop" class="nav-link">Shop</RouterLink>
        <RouterLink to="/shop?featured=1" class="nav-link">Featured</RouterLink>
        <RouterLink v-if="auth.isAuthenticated" to="/orders" class="nav-link">Orders</RouterLink>
      </nav>

      <div class="header-spacer" />

      <form class="search-form" role="search" @submit.prevent="submitSearch">
        <input v-model="search" type="search" placeholder="Search the edit…" aria-label="Search products" />
        <button type="submit" aria-label="Search"><Icon name="search" :size="18" /></button>
      </form>

      <div class="header-actions">
        <RouterLink to="/wishlist" class="icon-button" aria-label="Wishlist">
          <Icon name="heart" />
          <span v-if="wishlist.count" class="count-badge">{{ wishlist.count }}</span>
        </RouterLink>
        <RouterLink to="/cart" class="icon-button" aria-label="Shopping cart">
          <Icon name="bag" />
          <span v-if="cart.count" class="count-badge">{{ cart.count }}</span>
        </RouterLink>
        <RouterLink v-if="auth.isAuthenticated" to="/profile" class="icon-button" aria-label="Profile">
          <span class="avatar" style="width: 28px; height: 28px; font-size: 0.8rem; margin: 0">{{ initial }}</span>
        </RouterLink>
        <RouterLink v-else to="/login" class="icon-button" aria-label="Sign in"><Icon name="user" /></RouterLink>
        <button class="icon-button menu-button" type="button" aria-label="Open menu" @click="ui.toggleMenu(true)">
          <Icon name="menu" />
        </button>
      </div>
    </div>
  </header>

  <aside class="mobile-menu" :class="{ open: ui.mobileMenuOpen }" aria-label="Mobile menu">
    <div class="mobile-menu-head">
      <span class="logo"><span class="logo-mark"><Icon name="spark" :size="17" /></span>Lumen</span>
      <button class="icon-button" type="button" aria-label="Close menu" @click="ui.toggleMenu(false)">
        <Icon name="close" />
      </button>
    </div>
    <form class="search-form" role="search" style="display: flex; width: 100%; margin-bottom: 26px" @submit.prevent="submitSearch">
      <input v-model="search" type="search" placeholder="Search the edit…" aria-label="Search products" />
      <button type="submit" aria-label="Search"><Icon name="search" :size="18" /></button>
    </form>
    <nav class="mobile-nav">
      <RouterLink to="/" @click="ui.toggleMenu(false)">Home</RouterLink>
      <RouterLink to="/shop" @click="ui.toggleMenu(false)">Shop</RouterLink>
      <RouterLink to="/shop?featured=1" @click="ui.toggleMenu(false)">Featured</RouterLink>
      <RouterLink to="/wishlist" @click="ui.toggleMenu(false)">Wishlist</RouterLink>
      <RouterLink to="/cart" @click="ui.toggleMenu(false)">Cart</RouterLink>
      <RouterLink v-if="auth.isAuthenticated" to="/orders" @click="ui.toggleMenu(false)">Orders</RouterLink>
      <RouterLink v-if="auth.isAuthenticated" to="/profile" @click="ui.toggleMenu(false)">Profile</RouterLink>
      <RouterLink v-else to="/login" @click="ui.toggleMenu(false)">Sign in</RouterLink>
    </nav>
    <div v-if="auth.isAuthenticated" class="mobile-menu-foot">
      <button class="btn btn-secondary btn-block" type="button" @click="signOut">Sign out</button>
    </div>
  </aside>
</template>
