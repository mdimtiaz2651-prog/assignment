<script setup>
import { titleCase } from '../utils/format'

defineProps({ status: { type: String, required: true } })
</script>

<template>
  <span class="status-badge" :class="status">{{ titleCase(status) }}</span>
</template>
