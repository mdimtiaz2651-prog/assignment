import { defineStore } from 'pinia'
import api from '../api/client'

const TOKEN_KEY = 'phd_token'
const USER_KEY = 'phd_user'

function readUser() {
  try {
    return JSON.parse(localStorage.getItem(USER_KEY) || 'null')
  } catch {
    return null
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem(TOKEN_KEY),
    user: readUser(),
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    isSupervisor: (state) => state.user?.role === 'supervisor',
    isResearcher: (state) => state.user?.role === 'researcher',
    initials: (state) => (state.user?.name || '?')
      .split(' ')
      .map((part) => part[0])
      .slice(0, 2)
      .join('')
      .toUpperCase(),
  },
  actions: {
    setSession(token, user) {
      this.token = token
      this.user = user
      localStorage.setItem(TOKEN_KEY, token)
      localStorage.setItem(USER_KEY, JSON.stringify(user))
    },
    async requestLoginCode(email) {
      await api.post('/otp-request', { email })
    },
    async verifyLoginCode(email, code) {
      const { data } = await api.post('/otp-verify', { email, code })
      this.setSession(data.data.token, data.data.user)
      return data.data.user
    },
    async fetchMe() {
      const { data } = await api.get('/me')
      this.user = data.data
      localStorage.setItem(USER_KEY, JSON.stringify(data.data))
      return data.data
    },
    async logout() {
      try {
        await api.post('/logout')
      } catch {
        // Token may already be revoked; clear the local session regardless.
      }
      this.clear()
    },
    clear() {
      this.token = null
      this.user = null
      localStorage.removeItem(TOKEN_KEY)
      localStorage.removeItem(USER_KEY)
    },
  },
})
