import { defineStore } from 'pinia'

let nextId = 1

export const useUiStore = defineStore('ui', {
  state: () => ({ toasts: [], mobileMenuOpen: false }),
  actions: {
    toast(message, type = 'success', timeout = 3200) {
      const id = nextId++
      this.toasts.push({ id, message, type })
      window.setTimeout(() => this.removeToast(id), timeout)
    },
    removeToast(id) {
      this.toasts = this.toasts.filter((toast) => toast.id !== id)
    },
    toggleMenu(value) {
      this.mobileMenuOpen = value ?? !this.mobileMenuOpen
    },
  },
})
