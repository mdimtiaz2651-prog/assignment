<script setup>
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useCartStore } from '../stores/cart'
import { useWishlistStore } from '../stores/wishlist'
import { useUiStore } from '../stores/ui'
import Icon from '../components/Icon.vue'

const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const wishlist = useWishlistStore()
const ui = useUiStore()
const initial = computed(() => (auth.user?.name || 'U').charAt(0).toUpperCase())

onMounted(() => auth.fetchProfile().catch(() => {}))

async function signOut() {
  await auth.logout()
  cart.reset()
  wishlist.reset()
  ui.toast('Signed out.', 'info')
  router.push('/')
}
</script>

<template>
  <div class="container page">
    <div class="page-head">
      <div>
        <div class="breadcrumbs"><RouterLink to="/">Home</RouterLink><span>/</span><strong>Profile</strong></div>
        <h1>Your account.</h1>
        <p class="lede">The small details behind your Lumen orders.</p>
      </div>
    </div>

    <div class="profile-grid">
      <aside class="profile-card">
        <div class="avatar">{{ initial }}</div>
        <h2>{{ auth.user?.name || 'Lumen customer' }}</h2>
        <p>{{ auth.user?.email }}</p>
        <p>{{ auth.user?.phone || 'No phone on file' }}</p>
        <div class="profile-stats">
          <div class="profile-stat"><strong>{{ auth.user?.orders_count ?? 0 }}</strong><span>Orders</span></div>
          <div class="profile-stat"><strong>{{ auth.user?.wishlists_count ?? wishlist.count }}</strong><span>Saved</span></div>
          <div class="profile-stat"><strong>{{ auth.user?.cart_items_count ?? cart.count }}</strong><span>In cart</span></div>
        </div>
        <button class="btn btn-secondary btn-block" type="button" style="margin-top: 26px" @click="signOut">Sign out</button>
      </aside>

      <section class="profile-actions">
        <RouterLink to="/orders" class="order-card">
          <div><h3>Order history</h3><div class="order-meta"><span>View previous orders and their demo payment status.</span></div></div>
          <Icon name="arrowRight" />
        </RouterLink>
        <RouterLink to="/wishlist" class="order-card">
          <div><h3>Wishlist</h3><div class="order-meta"><span>{{ wishlist.count }} saved piece{{ wishlist.count === 1 ? '' : 's' }}.</span></div></div>
          <Icon name="arrowRight" />
        </RouterLink>
        <RouterLink to="/cart" class="order-card">
          <div><h3>Cart</h3><div class="order-meta"><span>{{ cart.count }} item{{ cart.count === 1 ? '' : 's' }} waiting.</span></div></div>
          <Icon name="arrowRight" />
        </RouterLink>
        <div class="checkout-card">
          <h2>Account details</h2>
          <div class="summary-row"><span>Name</span><span>{{ auth.user?.name }}</span></div>
          <div class="summary-row"><span>Email</span><span>{{ auth.user?.email }}</span></div>
          <div class="summary-row"><span>Phone</span><span>{{ auth.user?.phone || '—' }}</span></div>
          <div class="summary-row"><span>Member since</span><span>{{ auth.user?.created_at ? new Date(auth.user.created_at).toLocaleDateString() : '—' }}</span></div>
        </div>
      </section>
    </div>
  </div>
</template>
