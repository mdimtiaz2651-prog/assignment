<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { profile } from '../data/content'

const time = ref('')

function updateTime() {
  time.value = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Dhaka',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  }).format(new Date())
}

let timer

onMounted(() => {
  updateTime()
  timer = window.setInterval(updateTime, 30000)
})

onBeforeUnmount(() => window.clearInterval(timer))
</script>

<template>
  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-brand">
        <span class="brand-mark">{{ profile.initials }}</span>
        <div>
          <strong>{{ profile.name }}</strong>
          <span>Full-stack developer · Laravel / Vue</span>
        </div>
      </div>

      <div class="footer-meta">
        <span>Dhaka, BD — {{ time }}</span>
        <span>© 2026 {{ profile.name }}</span>
      </div>

      <a class="footer-top" href="#top">Back to top <span aria-hidden="true">↑</span></a>
    </div>
    <div class="container footer-bottom">
      <span>Built with Vue 3, Vite and hand-written CSS.</span>
      <span>No templates. No page builders.</span>
    </div>
  </footer>
</template>
