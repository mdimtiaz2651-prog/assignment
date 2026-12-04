<script setup>
import { computed } from 'vue'

const props = defineProps({
  value: { type: String, default: '' },
})

const label = computed(() => (props.value || '').replaceAll('_', ' '))
</script>

<template>
  <span :class="['badge', `badge-${value}`]">{{ label }}</span>
</template>
