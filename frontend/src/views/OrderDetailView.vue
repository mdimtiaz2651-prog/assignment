<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import client from '../api/client'
import { money, shortDate } from '../utils/format'
import EmptyState from '../components/EmptyState.vue'
import StatusBadge from '../components/StatusBadge.vue'
import Icon from '../components/Icon.vue'

const route = useRoute()
const order = ref(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  try {
    const { data } = await client.get(`/orders/${route.params.orderNumber}`)
    order.value = data.data
  } catch (e) {
    error.value = e?.response?.data?.message || 'This order could not be found.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="container page">
    <div v-if="loading">
      <div class="skeleton" style="height: 300px; border-radius: 24px" />
    </div>

    <EmptyState v-else-if="error" icon="package" title="Order not found." :text="error">
      <RouterLink to="/orders" class="btn btn-primary">Back to orders</RouterLink>
    </EmptyState>

    <template v-else-if="order">
      <div class="page-head">
        <div>
          <div class="breadcrumbs"><RouterLink to="/">Home</RouterLink><span>/</span><RouterLink to="/orders">Orders</RouterLink><span>/</span><strong>{{ order.order_number }}</strong></div>
          <h1>{{ order.order_number }}</h1>
          <div class="order-meta">
            <span>Placed {{ shortDate(order.created_at) }}</span>
            <span>Order</span><StatusBadge :status="order.status" />
            <span>Payment</span><StatusBadge :status="order.payment_status" />
          </div>
        </div>
        <RouterLink v-if="order.payment_status === 'pending'" :to="{ name: 'payment', params: { orderNumber: order.order_number } }" class="btn btn-primary">
          Complete demo payment <Icon name="arrowRight" :size="17" />
        </RouterLink>
      </div>

      <div class="order-detail-grid">
        <div>
          <section class="order-detail-card">
            <h2 style="font-size: 1.4rem; margin-bottom: 16px">Items</h2>
            <div v-for="item in order.items" :key="item.id" class="order-line">
              <img :src="item.product?.image || 'https://picsum.photos/seed/lumen-order/200/200'" :alt="item.product_name" />
              <div>
                <strong>{{ item.product_name }}</strong>
                <span>{{ item.quantity }} × {{ money(item.unit_price) }}</span>
              </div>
              <strong>{{ money(item.line_total) }}</strong>
            </div>
          </section>

          <section class="order-detail-card">
            <h2 style="font-size: 1.4rem; margin-bottom: 16px">Delivery</h2>
            <p class="muted" style="margin: 0 0 4px"><strong style="color: var(--ink)">{{ order.shipping_name }}</strong></p>
            <p class="muted" style="margin: 0 0 4px">{{ order.shipping_address }}</p>
            <p class="muted" style="margin: 0">{{ order.shipping_city }} · {{ order.shipping_phone }}</p>
            <p v-if="order.notes" class="muted" style="margin: 14px 0 0">Note: {{ order.notes }}</p>
          </section>
        </div>

        <aside class="order-detail-card">
          <h2 style="font-size: 1.4rem; margin-bottom: 16px">Summary</h2>
          <div class="summary-row"><span>Subtotal</span><span>{{ money(order.subtotal) }}</span></div>
          <div class="summary-row"><span>Shipping</span><span>{{ order.shipping_cost ? money(order.shipping_cost) : 'Free' }}</span></div>
          <div class="summary-row summary-total"><span>Total</span><span>{{ money(order.total) }}</span></div>
          <div style="display: grid; gap: 10px; margin-top: 22px">
            <div class="summary-row"><span>Payment</span><span>{{ order.payment_method }}</span></div>
            <div class="summary-row"><span>Transaction</span><span style="font-size: .76rem">{{ order.transaction_id || '—' }}</span></div>
          </div>
          <RouterLink to="/orders" class="btn btn-secondary btn-block" style="margin-top: 22px">All orders</RouterLink>
        </aside>
      </div>
    </template>
  </div>
</template>
