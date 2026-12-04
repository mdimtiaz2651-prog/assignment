<script setup>
import Icon from './Icon.vue'

defineProps({
  icon: { type: String, default: 'bag' },
  title: { type: String, required: true },
  text: { type: String, default: '' },
})
</script>

<template>
  <div class="empty-state">
    <div class="empty-icon"><Icon :name="icon" :size="26" /></div>
    <h2>{{ title }}</h2>
    <p v-if="text">{{ text }}</p>
    <slot />
  </div>
</template>
