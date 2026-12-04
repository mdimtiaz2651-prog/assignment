<script setup>
import { useUiStore } from '../stores/ui'
import Icon from './Icon.vue'

const ui = useUiStore()
</script>

<template>
  <div class="toast-stack" aria-live="polite">
    <TransitionGroup name="toast">
      <div v-for="toast in ui.toasts" :key="toast.id" class="toast" :class="toast.type">
        <Icon :name="toast.type === 'error' ? 'alert' : toast.type === 'info' ? 'sparkles' : 'check'" :size="18" />
        <span>{{ toast.message }}</span>
        <button type="button" aria-label="Dismiss" @click="ui.removeToast(toast.id)">×</button>
      </div>
    </TransitionGroup>
  </div>
</template>
