<script setup>
import { onMounted, ref } from 'vue'
import { useWishlistStore } from '../stores/wishlist'
import { useCartStore } from '../stores/cart'
import { useUiStore } from '../stores/ui'
import { apiMessage } from '../api/client'
import ProductCard from '../components/ProductCard.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const wishlist = useWishlistStore()
const cart = useCartStore()
const ui = useUiStore()
const busyId = ref(null)

onMounted(() => wishlist.fetch().catch(() => {}))

async function remove(item) {
  busyId.value = item.id
  try {
    await wishlist.remove(item.id)
    ui.toast('Removed from wishlist.', 'info')
  } catch (error) {
    ui.toast(apiMessage(error), 'error')
  } finally {
    busyId.value = null
  }
}

async function moveToCart(item) {
  busyId.value = item.id
  try {
    await cart.add(item.product.id)
    await wishlist.remove(item.id)
    ui.toast(`${item.product.name} moved to cart.`)
  } catch (error) {
    ui.toast(apiMessage(error), 'error')
  } finally {
    busyId.value = null
  }
}
</script>

<template>
  <div class="container page">
    <div class="page-head">
      <div>
        <div class="breadcrumbs"><RouterLink to="/">Home</RouterLink><span>/</span><strong>Wishlist</strong></div>
        <h1>Saved for later.</h1>
        <p class="lede">The pieces you wanted to keep an eye on.</p>
      </div>
      <span class="muted">{{ wishlist.count }} saved</span>
    </div>

    <div v-if="wishlist.loading" class="loading-grid" style="padding-top: 34px">
      <div v-for="n in 4" :key="n" class="skeleton loading-card" />
    </div>

    <EmptyState
      v-else-if="!wishlist.items.length"
      icon="heart"
      title="Nothing saved yet."
      text="Tap the heart on a product to keep it here for later."
    >
      <RouterLink to="/shop" class="btn btn-primary">Find something good</RouterLink>
    </EmptyState>

    <div v-else class="product-grid" style="padding-top: 34px">
      <div v-for="item in wishlist.items" :key="item.id" style="display: grid; gap: 10px">
        <ProductCard :product="item.product" />
        <div style="display: flex; gap: 10px">
          <button class="btn btn-primary btn-sm" type="button" :disabled="busyId === item.id" @click="moveToCart(item)">
            <Icon name="bag" :size="15" /> Move to cart
          </button>
          <button class="btn btn-danger btn-sm" type="button" :disabled="busyId === item.id" @click="remove(item)">
            <Icon name="trash" :size="15" /> Remove
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
