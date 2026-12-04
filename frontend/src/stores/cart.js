import { defineStore } from 'pinia'
import client from '../api/client'

export const useCartStore = defineStore('cart', {
  state: () => ({ items: [], summary: { item_count: 0, subtotal: 0, shipping: 0, total: 0 }, loading: false }),
  getters: {
    count: (state) => state.summary.item_count || 0,
    isEmpty: (state) => state.items.length === 0,
  },
  actions: {
    async fetch() {
      if (!localStorage.getItem('lumen_token')) return
      this.loading = true
      try {
        const { data } = await client.get('/cart')
        this.items = data.data.items
        this.summary = data.data.summary
      } finally {
        this.loading = false
      }
    },
    async add(productId, quantity = 1) {
      const { data } = await client.post('/cart', { product_id: productId, quantity })
      await this.fetch()
      return data
    },
    async update(itemId, quantity) {
      const { data } = await client.put(`/cart/${itemId}`, { quantity })
      await this.fetch()
      return data
    },
    async remove(itemId) {
      await client.delete(`/cart/${itemId}`)
      await this.fetch()
    },
    reset() {
      this.items = []
      this.summary = { item_count: 0, subtotal: 0, shipping: 0, total: 0 }
    },
  },
})
