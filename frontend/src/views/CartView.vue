<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useCartStore } from '../stores/cart'
import { useUiStore } from '../stores/ui'
import { apiMessage } from '../api/client'
import { money } from '../utils/format'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const router = useRouter()
const cart = useCartStore()
const ui = useUiStore()
const busyId = ref(null)

onMounted(() => cart.fetch().catch(() => {}))

async function changeQuantity(item, delta) {
  const next = item.quantity + delta
  if (next < 1) return
  busyId.value = item.id
  try {
    await cart.update(item.id, next)
  } catch (error) {
    ui.toast(apiMessage(error), 'error')
  } finally {
    busyId.value = null
  }
}

async function remove(item) {
  busyId.value = item.id
  try {
    await cart.remove(item.id)
    ui.toast('Removed from cart.', 'info')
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
        <div class="breadcrumbs"><RouterLink to="/">Home</RouterLink><span>/</span><strong>Cart</strong></div>
        <h1>Your cart.</h1>
        <p class="lede">A few good things, held for you.</p>
      </div>
      <span class="muted">{{ cart.count }} item{{ cart.count === 1 ? '' : 's' }}</span>
    </div>

    <div v-if="cart.loading" class="loading-grid" style="padding-top: 34px">
      <div v-for="n in 3" :key="n" class="skeleton" style="height: 150px; border-radius: 18px" />
    </div>

    <EmptyState
      v-else-if="cart.isEmpty"
      icon="bag"
      title="Your cart is quiet."
      text="Add a few considered pieces and they will wait for you here."
    >
      <RouterLink to="/shop" class="btn btn-primary">Browse the shop</RouterLink>
    </EmptyState>

    <div v-else class="cart-layout">
      <div>
        <div class="cart-lines">
          <article v-for="item in cart.items" :key="item.id" class="cart-line">
            <RouterLink :to="{ name: 'product', params: { slug: item.product.slug } }" class="cart-thumb">
              <img :src="item.product.image" :alt="item.product.name" />
            </RouterLink>
            <div>
              <div class="product-brand">{{ item.product.brand?.name }}</div>
              <h3><RouterLink :to="{ name: 'product', params: { slug: item.product.slug } }">{{ item.product.name }}</RouterLink></h3>
              <div class="muted">{{ money(item.unit_price) }} each</div>
              <div class="cart-line-actions">
                <div class="qty">
                  <button type="button" :disabled="busyId === item.id || item.quantity <= 1" aria-label="Decrease quantity" @click="changeQuantity(item, -1)"><Icon name="minus" :size="15" /></button>
                  <span>{{ item.quantity }}</span>
                  <button type="button" :disabled="busyId === item.id" aria-label="Increase quantity" @click="changeQuantity(item, 1)"><Icon name="plus" :size="15" /></button>
                </div>
                <button class="link-button" type="button" :disabled="busyId === item.id" @click="remove(item)">Remove</button>
              </div>
            </div>
            <div class="cart-line-total">{{ money(item.line_total) }}</div>
          </article>
        </div>
        <RouterLink to="/shop" class="btn btn-ghost" style="margin-top: 22px"><Icon name="arrowLeft" :size="17" /> Continue shopping</RouterLink>
      </div>

      <aside class="cart-summary">
        <h2>Order summary</h2>
        <div class="summary-row"><span>Subtotal</span><span>{{ money(cart.summary.subtotal) }}</span></div>
        <div class="summary-row"><span>Shipping</span><span>{{ cart.summary.shipping ? money(cart.summary.shipping) : 'Free' }}</span></div>
        <div class="summary-row summary-total"><span>Total</span><span>{{ money(cart.summary.total) }}</span></div>
        <button class="btn btn-primary btn-block" type="button" style="margin-top: 22px" @click="router.push('/checkout')">
          Checkout <Icon name="arrowRight" :size="17" />
        </button>
        <p class="summary-note">Demo checkout uses the SSLCommerz sandbox flow. No real payment is taken.</p>
      </aside>
    </div>
  </div>
</template>
