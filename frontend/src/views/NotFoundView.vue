<script setup>
import EmptyState from '../components/EmptyState.vue'
</script>

<template>
  <div class="container page">
    <EmptyState icon="search" title="This page is not in the edit." text="The link may be old, or the page may have moved.">
      <RouterLink to="/" class="btn btn-primary">Back to Lumen</RouterLink>
    </EmptyState>
  </div>
</template>
