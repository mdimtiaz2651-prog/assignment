<script setup>
import { onMounted, ref } from 'vue'
import client from '../api/client'
import { money, shortDate } from '../utils/format'
import EmptyState from '../components/EmptyState.vue'
import StatusBadge from '../components/StatusBadge.vue'
import Icon from '../components/Icon.vue'

const orders = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)

async function load(page = 1) {
  loading.value = true
  try {
    const { data } = await client.get('/orders', { params: { page, per_page: 8 } })
    orders.value = data.data
    meta.value = data.meta?.pagination || { current_page: 1, last_page: 1, total: data.data.length }
  } catch {
    orders.value = []
  } finally {
    loading.value = false
  }
}

onMounted(() => load())
</script>

<template>
  <div class="container page">
    <div class="page-head">
      <div>
        <div class="breadcrumbs"><RouterLink to="/">Home</RouterLink><span>/</span><strong>Orders</strong></div>
        <h1>Order history.</h1>
        <p class="lede">Everything you have ordered, from the first demo payment onward.</p>
      </div>
      <span class="muted">{{ meta.total }} order{{ meta.total === 1 ? '' : 's' }}</span>
    </div>

    <div v-if="loading" class="orders-list">
      <div v-for="n in 3" :key="n" class="skeleton" style="height: 120px; border-radius: 18px" />
    </div>

    <EmptyState
      v-else-if="!orders.length"
      icon="package"
      title="No orders yet."
      text="When you complete a demo checkout, the order will appear here."
    >
      <RouterLink to="/shop" class="btn btn-primary">Start shopping</RouterLink>
    </EmptyState>

    <div v-else class="orders-list">
      <RouterLink
        v-for="order in orders"
        :key="order.id"
        :to="{ name: 'order', params: { orderNumber: order.order_number } }"
        class="order-card"
      >
        <div>
          <h3>{{ order.order_number }}</h3>
          <div class="order-meta">
            <span>{{ shortDate(order.created_at) }}</span>
            <span>{{ order.items_count }} item{{ order.items_count === 1 ? '' : 's' }}</span>
            <StatusBadge :status="order.status" />
          </div>
        </div>
        <div class="order-right">
          <div class="order-total">{{ money(order.total) }}</div>
          <span class="muted" style="font-size: .78rem">View details <Icon name="arrowRight" :size="14" style="display: inline; vertical-align: -2px" /></span>
        </div>
      </RouterLink>
    </div>

    <div v-if="meta.last_page > 1" class="pagination">
      <button type="button" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)"><Icon name="arrowLeft" :size="16" /></button>
      <button v-for="page in meta.last_page" :key="page" type="button" :class="{ active: page === meta.current_page }" @click="load(page)">{{ page }}</button>
      <button type="button" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)"><Icon name="arrowRight" :size="16" /></button>
    </div>
  </div>
</template>
