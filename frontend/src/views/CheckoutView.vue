<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import client, { apiErrors, apiMessage } from '../api/client'
import { useAuthStore } from '../stores/auth'
import { useCartStore } from '../stores/cart'
import { useUiStore } from '../stores/ui'
import { firstError, money } from '../utils/format'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const ui = useUiStore()
const submitting = ref(false)
const errors = ref({})
const serverError = ref('')

const form = reactive({
  shipping_name: auth.user?.name || '',
  shipping_phone: auth.user?.phone || '',
  shipping_address: '',
  shipping_city: '',
  notes: '',
  payment_method: 'sslcommerz',
})

const canSubmit = computed(() => cart.items.length > 0 && !submitting.value)

onMounted(async () => {
  await cart.fetch().catch(() => {})
  if (!auth.user) await auth.fetchProfile().catch(() => {})
  if (auth.user) {
    form.shipping_name = form.shipping_name || auth.user.name || ''
    form.shipping_phone = form.shipping_phone || auth.user.phone || ''
  }
})

async function submit() {
  submitting.value = true
  errors.value = {}
  serverError.value = ''
  try {
    const { data } = await client.post('/checkout', form)
    const orderNumber = data.data.order.order_number
    ui.toast('Order created. Continue to the demo gateway.')
    router.push({ name: 'payment', params: { orderNumber } })
  } catch (error) {
    errors.value = apiErrors(error)
    serverError.value = apiMessage(error, 'Checkout could not be started.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="container page">
    <div class="page-head">
      <div>
        <div class="breadcrumbs"><RouterLink to="/">Home</RouterLink><span>/</span><RouterLink to="/cart">Cart</RouterLink><span>/</span><strong>Checkout</strong></div>
        <h1>Checkout.</h1>
        <p class="lede">A last look before the demo payment.</p>
      </div>
      <span class="muted">Secure demo flow</span>
    </div>

    <EmptyState
      v-if="!cart.loading && cart.isEmpty"
      icon="bag"
      title="There is nothing to check out."
      text="Add something to the cart first."
    >
      <RouterLink to="/shop" class="btn btn-primary">Browse the shop</RouterLink>
    </EmptyState>

    <form v-else class="checkout-layout" @submit.prevent="submit">
      <div>
        <section class="checkout-card">
          <h2>Delivery details</h2>
          <div class="form-grid">
            <div class="field full">
              <label class="label" for="shipping_name">Full name</label>
              <input id="shipping_name" v-model="form.shipping_name" class="input" autocomplete="name" />
              <span v-if="errors.shipping_name" class="error-text">{{ firstError(errors, 'shipping_name') }}</span>
            </div>
            <div class="field">
              <label class="label" for="shipping_phone">Phone</label>
              <input id="shipping_phone" v-model="form.shipping_phone" class="input" autocomplete="tel" />
              <span v-if="errors.shipping_phone" class="error-text">{{ firstError(errors, 'shipping_phone') }}</span>
            </div>
            <div class="field">
              <label class="label" for="shipping_city">City</label>
              <input id="shipping_city" v-model="form.shipping_city" class="input" autocomplete="address-level2" />
              <span v-if="errors.shipping_city" class="error-text">{{ firstError(errors, 'shipping_city') }}</span>
            </div>
            <div class="field full">
              <label class="label" for="shipping_address">Address</label>
              <textarea id="shipping_address" v-model="form.shipping_address" class="textarea" autocomplete="street-address" />
              <span v-if="errors.shipping_address" class="error-text">{{ firstError(errors, 'shipping_address') }}</span>
            </div>
            <div class="field full">
              <label class="label" for="notes">Order note (optional)</label>
              <textarea id="notes" v-model="form.notes" class="textarea" placeholder="A gate code, a gift note, anything useful…" />
              <span v-if="errors.notes" class="error-text">{{ firstError(errors, 'notes') }}</span>
            </div>
          </div>
        </section>

        <section class="checkout-card">
          <h2>Payment</h2>
          <label class="payment-option">
            <input v-model="form.payment_method" type="radio" value="sslcommerz" />
            <span class="icon" style="display: grid; place-items: center"><Icon name="creditCard" /></span>
            <span>
              <strong>SSLCommerz (demo)</strong>
              <span>Complete a sandbox payment on the next screen. No real money moves.</span>
            </span>
          </label>
          <span v-if="errors.payment_method" class="error-text">{{ firstError(errors, 'payment_method') }}</span>
        </section>
      </div>

      <aside class="checkout-summary">
        <div class="checkout-card">
          <h2>Your order</h2>
          <div class="checkout-items">
            <div v-for="item in cart.items" :key="item.id" class="checkout-item">
              <img :src="item.product.image" :alt="item.product.name" />
              <div>
                <strong>{{ item.product.name }}</strong>
                <span>{{ item.quantity }} × {{ money(item.unit_price) }}</span>
              </div>
              <strong>{{ money(item.line_total) }}</strong>
            </div>
          </div>
          <div class="summary-row"><span>Subtotal</span><span>{{ money(cart.summary.subtotal) }}</span></div>
          <div class="summary-row"><span>Shipping</span><span>Free</span></div>
          <div class="summary-row summary-total"><span>Total</span><span>{{ money(cart.summary.total) }}</span></div>
          <p v-if="serverError" class="error-text" style="margin-top: 14px">{{ serverError }}</p>
          <button class="btn btn-primary btn-block" type="submit" :disabled="!canSubmit" style="margin-top: 20px">
            <Icon name="lock" :size="17" />
            {{ submitting ? 'Creating order…' : 'Continue to demo payment' }}
          </button>
          <p class="summary-note">By continuing you agree to this being a demo checkout for the assignment.</p>
        </div>
      </aside>
    </form>
  </div>
</template>
