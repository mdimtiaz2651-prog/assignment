<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useCartStore } from '../stores/cart'
import { useWishlistStore } from '../stores/wishlist'
import { useUiStore } from '../stores/ui'
import { apiMessage } from '../api/client'
import { money } from '../utils/format'
import Icon from './Icon.vue'

const props = defineProps({
  product: { type: Object, required: true },
})

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const wishlist = useWishlistStore()
const ui = useUiStore()
const adding = ref(false)
const wished = computed(() => wishlist.productIds.has(props.product.id))

function requireAuth() {
  if (auth.isAuthenticated) return true
  router.push({ name: 'login', query: { redirect: route.fullPath } })
  return false
}

async function addToCart() {
  if (!requireAuth() || !props.product.in_stock) return
  adding.value = true
  try {
    await cart.add(props.product.id)
    ui.toast(`${props.product.name} added to cart.`)
  } catch (error) {
    ui.toast(apiMessage(error), 'error')
  } finally {
    adding.value = false
  }
}

async function toggleWishlist() {
  if (!requireAuth()) return
  try {
    if (wished.value) {
      await wishlist.removeByProduct(props.product.id)
      ui.toast('Removed from wishlist.', 'info')
    } else {
      await wishlist.add(props.product.id)
      ui.toast('Saved to wishlist.')
    }
  } catch (error) {
    ui.toast(apiMessage(error), 'error')
  }
}
</script>

<template>
  <article class="product-card">
    <div class="product-media">
      <RouterLink :to="{ name: 'product', params: { slug: product.slug } }">
        <img :src="product.image" :alt="product.name" loading="lazy" />
      </RouterLink>
      <span v-if="product.discount_percent" class="product-badge">−{{ product.discount_percent }}%</span>
      <button
        class="wish-button"
        :class="{ active: wished }"
        type="button"
        :aria-label="wished ? 'Remove from wishlist' : 'Save to wishlist'"
        @click="toggleWishlist"
      >
        <Icon name="heart" :size="17" />
      </button>
    </div>
    <div class="product-body">
      <div class="product-brand">{{ product.brand?.name || 'Lumen edit' }}</div>
      <h3 class="product-name">
        <RouterLink :to="{ name: 'product', params: { slug: product.slug } }">{{ product.name }}</RouterLink>
      </h3>
      <div class="price-row">
        <span class="price">{{ money(product.effective_price) }}</span>
        <span v-if="product.sale_price" class="price-was">{{ money(product.price) }}</span>
      </div>
      <div class="product-actions">
        <span v-if="!product.in_stock" class="out-of-stock">Out of stock</span>
        <button v-else class="add-button" type="button" :disabled="adding" @click="addToCart">
          {{ adding ? 'Adding…' : 'Add to cart' }}
        </button>
        <RouterLink :to="{ name: 'product', params: { slug: product.slug } }" class="muted" style="font-size: .76rem">
          Details
        </RouterLink>
      </div>
    </div>
  </article>
</template>
