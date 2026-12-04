import { defineStore } from 'pinia'
import client from '../api/client'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('lumen_token') || '',
    user: JSON.parse(localStorage.getItem('lumen_user') || 'null'),
    loading: false,
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    firstName: (state) => state.user?.name?.split(' ')[0] || 'there',
  },
  actions: {
    persist() {
      if (this.token) localStorage.setItem('lumen_token', this.token)
      else localStorage.removeItem('lumen_token')
      if (this.user) localStorage.setItem('lumen_user', JSON.stringify(this.user))
      else localStorage.removeItem('lumen_user')
    },
    async requestOtp(email) {
      const { data } = await client.post('/otp-request', { email })
      return data
    },
    async verifyOtp(email, code) {
      this.loading = true
      try {
        const { data } = await client.post('/otp-verify', { email, code })
        this.token = data.data.token
        this.user = data.data.user
        this.persist()
        return data
      } finally {
        this.loading = false
      }
    },
    async fetchProfile() {
      if (!this.token) return null
      const { data } = await client.get('/profile')
      this.user = data.data
      this.persist()
      return this.user
    },
    async logout() {
      try {
        if (this.token) await client.post('/logout')
      } catch {
        // The local session should still end if the token has already expired.
      } finally {
        this.token = ''
        this.user = null
        this.persist()
      }
    },
    clear() {
      this.token = ''
      this.user = null
      this.persist()
    },
  },
})
