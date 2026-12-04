import { defineStore } from 'pinia'
import client from '../api/client'

export const useWishlistStore = defineStore('wishlist', {
  state: () => ({ items: [], loading: false }),
  getters: {
    count: (state) => state.items.length,
    productIds: (state) => new Set(state.items.map((item) => item.product?.id).filter(Boolean)),
  },
  actions: {
    async fetch() {
      if (!localStorage.getItem('lumen_token')) return
      this.loading = true
      try {
        const { data } = await client.get('/wishlist')
        this.items = data.data
      } finally {
        this.loading = false
      }
    },
    async add(productId) {
      const { data } = await client.post('/wishlist', { product_id: productId })
      await this.fetch()
      return data
    },
    async remove(wishlistId) {
      await client.delete(`/wishlist/${wishlistId}`)
      await this.fetch()
    },
    async removeByProduct(productId) {
      const item = this.items.find((entry) => entry.product?.id === productId)
      if (item) await this.remove(item.id)
    },
    reset() {
      this.items = []
    },
  },
})
