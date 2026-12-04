<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import client, { apiMessage } from '../api/client'
import { useCartStore } from '../stores/cart'
import { useUiStore } from '../stores/ui'
import { money, shortDate } from '../utils/format'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const ui = useUiStore()
const order = ref(null)
const loading = ref(true)
const processing = ref(null)
const error = ref('')

async function load() {
  loading.value = true
  try {
    const { data } = await client.get(`/orders/${route.params.orderNumber}`)
    order.value = data.data
  } catch (e) {
    error.value = apiMessage(e, 'This order could not be found.')
  } finally {
    loading.value = false
  }
}

async function complete(result) {
  processing.value = result
  try {
    const { data } = await client.post(`/payments/${order.value.order_number}/complete`, { result })
    order.value = data.data
    if (result === 'success') {
      await cart.fetch().catch(() => {})
      ui.toast('Demo payment completed. Your order is confirmed.')
      router.push({ name: 'order', params: { orderNumber: order.value.order_number } })
    } else {
      ui.toast('Payment cancelled. Your cart is still waiting.', 'info')
      router.push('/cart')
    }
  } catch (e) {
    ui.toast(apiMessage(e), 'error')
  } finally {
    processing.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="container page">
    <div v-if="loading" class="payment-shell">
      <div class="skeleton" style="height: 440px; border-radius: 28px" />
    </div>

    <EmptyState v-else-if="error" icon="alert" title="We could not open this payment." :text="error">
      <RouterLink to="/orders" class="btn btn-primary">Back to orders</RouterLink>
    </EmptyState>

    <div v-else-if="order" class="payment-shell">
      <div class="gateway-card">
        <div class="gateway-head">
          <div class="gateway-brand">ssl<span>commerz</span> <span style="font-family: var(--body); font-size: .7rem; color: rgba(255,255,255,.5); margin-left: 8px">DEMO</span></div>
          <span class="gateway-secure"><Icon name="lock" :size="15" /> Secure sandbox</span>
        </div>

        <div class="gateway-body">
          <div class="gateway-order">
            <span class="eyebrow">Order {{ order.order_number }}</span>
            <h2 style="margin: 12px 0 8px">Complete your payment.</h2>
            <p>This is a demo gateway for the assignment. Choose an outcome below; no real card is charged.</p>
            <div class="gateway-total">{{ money(order.total) }}</div>
            <div class="summary-row"><span>Placed</span><span>{{ shortDate(order.created_at) }}</span></div>
            <div class="summary-row"><span>Items</span><span>{{ order.items?.length || 0 }}</span></div>
            <div class="summary-row"><span>Status</span><span><span class="status-badge" :class="order.status">{{ order.status }}</span></span></div>
          </div>

          <div>
            <div class="fake-card">
              <div style="display: flex; justify-content: space-between; align-items: center">
                <span class="chip" />
                <span style="font-size: .72rem; color: rgba(255,255,255,.6)">LUMEN / SSL</span>
              </div>
              <div class="number">4242 4242 4242 4242</div>
              <div style="display: flex; justify-content: space-between; font-size: .72rem; color: rgba(255,255,255,.6)">
                <span>DEMO CARDHOLDER</span><span>12 / 30</span>
              </div>
            </div>

            <div v-if="order.payment_status === 'paid'" style="margin-top: 22px">
              <div class="payment-option" style="border-color: var(--success)">
                <Icon name="check" />
                <div><strong>Already paid</strong><span>This order is confirmed.</span></div>
              </div>
              <RouterLink :to="{ name: 'order', params: { orderNumber: order.order_number } }" class="btn btn-primary btn-block" style="margin-top: 14px">
                View order
              </RouterLink>
            </div>

            <div v-else-if="order.payment_status === 'cancelled' || order.payment_status === 'failed'" style="margin-top: 22px">
              <div class="payment-option" style="border-color: var(--danger)">
                <Icon name="alert" />
                <div><strong>Payment {{ order.payment_status }}</strong><span>Your cart is still available.</span></div>
              </div>
              <RouterLink to="/cart" class="btn btn-primary btn-block" style="margin-top: 14px">Return to cart</RouterLink>
            </div>

            <div v-else class="gateway-actions">
              <button class="btn btn-primary btn-block" type="button" :disabled="processing" @click="complete('success')">
                <Icon name="lock" :size="17" />
                {{ processing === 'success' ? 'Processing…' : `Pay ${money(order.total)}` }}
              </button>
              <button class="btn btn-secondary btn-block" type="button" :disabled="processing" @click="complete('cancel')">
                Cancel payment
              </button>
              <button class="btn btn-danger btn-block" type="button" :disabled="processing" @click="complete('failure')">
                Simulate failure
              </button>
            </div>
            <p class="gateway-note">Demo only. The payment result is recorded on the order and the cart is cleared on success.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
