<script setup>
defineProps({
  title: { type: String, default: 'Nothing here yet' },
  text: { type: String, default: '' },
  mark: { type: String, default: '·' },
})
</script>

<template>
  <div class="empty">
    <div class="empty-mark">{{ mark }}</div>
    <h4 class="panel-title">{{ title }}</h4>
    <p class="tiny">{{ text }}</p>
    <slot />
  </div>
</template>
