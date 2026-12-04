<script setup>
import { dismiss, toasts } from '../lib/toast'
</script>

<template>
  <div class="toast-host" aria-live="polite">
    <div
      v-for="toast in toasts"
      :key="toast.id"
      :class="['toast', toast.type]"
    >
      <span>{{ toast.message }}</span>
      <button type="button" aria-label="Dismiss" @click="dismiss(toast.id)">×</button>
    </div>
  </div>
</template>
