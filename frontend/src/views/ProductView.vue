<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import client, { apiMessage } from '../api/client'
import { useAuthStore } from '../stores/auth'
import { useCartStore } from '../stores/cart'
import { useWishlistStore } from '../stores/wishlist'
import { useUiStore } from '../stores/ui'
import { money } from '../utils/format'
import ProductCard from '../components/ProductCard.vue'
import Icon from '../components/Icon.vue'
import EmptyState from '../components/EmptyState.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const wishlist = useWishlistStore()
const ui = useUiStore()
const product = ref(null)
const related = ref([])
const loading = ref(true)
const adding = ref(false)
const quantity = ref(1)
const notFound = ref(false)

const wished = computed(() => (product.value ? wishlist.productIds.has(product.value.id) : false))
const maxQuantity = computed(() => Math.min(product.value?.stock || 1, 20))

function requireAuth() {
  if (auth.isAuthenticated) return true
  router.push({ name: 'login', query: { redirect: route.fullPath } })
  return false
}

async function load() {
  loading.value = true
  notFound.value = false
  try {
    const { data } = await client.get(`/products/${route.params.slug}`)
    product.value = data.data.product
    related.value = data.data.related
    quantity.value = 1
  } catch {
    product.value = null
    notFound.value = true
  } finally {
    loading.value = false
  }
}

function changeQuantity(delta) {
  quantity.value = Math.max(1, Math.min(quantity.value + delta, maxQuantity.value))
}

async function addToCart() {
  if (!requireAuth()) return
  adding.value = true
  try {
    await cart.add(product.value.id, quantity.value)
    ui.toast(`${quantity.value} × ${product.value.name} added to cart.`)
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
      await wishlist.removeByProduct(product.value.id)
      ui.toast('Removed from wishlist.', 'info')
    } else {
      await wishlist.add(product.value.id)
      ui.toast('Saved to wishlist.')
    }
  } catch (error) {
    ui.toast(apiMessage(error), 'error')
  }
}

watch(() => route.params.slug, load, { immediate: true })
</script>

<template>
  <div class="container page">
    <div v-if="loading">
      <div class="product-detail">
        <div class="skeleton" style="aspect-ratio: 1 / 1.05; border-radius: 28px" />
        <div style="display: grid; gap: 16px; align-content: start; padding-top: 20px">
          <div class="skeleton" style="height: 16px; width: 30%" />
          <div class="skeleton" style="height: 58px; width: 85%" />
          <div class="skeleton" style="height: 24px; width: 40%" />
          <div class="skeleton" style="height: 110px" />
        </div>
      </div>
    </div>

    <template v-else-if="product">
      <div class="breadcrumbs" style="padding-top: 8px">
        <RouterLink to="/">Home</RouterLink><span>/</span>
        <RouterLink to="/shop">Shop</RouterLink><span>/</span>
        <RouterLink :to="{ name: 'shop', query: { category: product.category?.slug } }">{{ product.category?.name }}</RouterLink>
        <span>/</span><strong>{{ product.name }}</strong>
      </div>

      <div class="product-detail">
        <div class="detail-gallery">
          <img :src="product.image" :alt="product.name" />
        </div>

        <div class="detail-panel">
          <span class="eyebrow">{{ product.brand?.name || 'Lumen edit' }}</span>
          <h1>{{ product.name }}</h1>
          <div class="detail-price">
            <span class="now">{{ money(product.effective_price) }}</span>
            <span v-if="product.sale_price" class="was">{{ money(product.price) }}</span>
            <span v-if="product.discount_percent" class="product-badge" style="position: static">−{{ product.discount_percent }}%</span>
          </div>
          <p class="detail-desc">{{ product.description }}</p>

          <div class="detail-meta">
            <div><span>Brand</span><strong>{{ product.brand?.name }}</strong></div>
            <div><span>Category</span><strong>{{ product.category?.name }}</strong></div>
            <div><span>SKU</span><strong>{{ product.sku }}</strong></div>
            <div><span>Availability</span><strong>{{ product.in_stock ? `${product.stock} in stock` : 'Out of stock' }}</strong></div>
          </div>

          <div v-if="product.in_stock" class="buy-row">
            <div class="qty">
              <button type="button" aria-label="Decrease quantity" @click="changeQuantity(-1)"><Icon name="minus" :size="16" /></button>
              <span>{{ quantity }}</span>
              <button type="button" aria-label="Increase quantity" @click="changeQuantity(1)"><Icon name="plus" :size="16" /></button>
            </div>
            <button class="btn btn-primary" type="button" :disabled="adding" @click="addToCart">
              <Icon name="bag" :size="18" />
              {{ adding ? 'Adding…' : 'Add to cart' }}
            </button>
            <button class="icon-button" :class="{ active: wished }" type="button" aria-label="Toggle wishlist" style="border: 1px solid var(--line-strong)" @click="toggleWishlist">
              <Icon name="heart" :class="{ 'text-danger': wished }" />
            </button>
          </div>
          <div v-else class="out-of-stock" style="margin-top: 20px">This piece is currently out of stock.</div>
          <p v-if="product.in_stock" class="stock-note">Ships in 2–4 working days · Free over $120</p>

          <div style="display: grid; gap: 10px; margin-top: 28px; border-top: 1px solid var(--line); padding-top: 20px">
            <div style="display: flex; gap: 10px; align-items: center; font-size: .84rem"><Icon name="truck" :size="18" /><span>Carbon-neutral delivery on every order.</span></div>
            <div style="display: flex; gap: 10px; align-items: center; font-size: .84rem"><Icon name="shield" :size="18" /><span>Demo SSLCommerz checkout for this assignment.</span></div>
          </div>
        </div>
      </div>

      <section v-if="related.length" class="section">
        <div class="section-head">
          <div>
            <span class="eyebrow">In the same room</span>
            <h2>You may also like.</h2>
          </div>
        </div>
        <div class="product-grid">
          <ProductCard v-for="item in related" :key="item.id" :product="item" />
        </div>
      </section>
    </template>

    <EmptyState v-else-if="notFound" icon="search" title="This piece has moved on." text="The product may no longer be available.">
      <RouterLink to="/shop" class="btn btn-primary">Back to the shop</RouterLink>
    </EmptyState>
  </div>
</template>
