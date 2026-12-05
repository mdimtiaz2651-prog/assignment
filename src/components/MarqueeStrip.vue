<script setup>
const words = ['Laravel 12', 'Vue 3', 'MySQL 8', 'Sanctum', 'REST APIs', 'Vite', 'PHPUnit', 'Pint', 'Postman']
</script>

<template>
  <div class="marquee" aria-hidden="true">
    <div class="marquee-track">
      <span v-for="(word, index) in [...words, ...words]" :key="`${word}-${index}`">
        {{ word }} <i>✦</i>
      </span>
    </div>
  </div>
</template>
