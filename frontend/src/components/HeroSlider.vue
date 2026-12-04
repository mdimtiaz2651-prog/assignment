<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import Icon from './Icon.vue'

const props = defineProps({
  slides: { type: Array, default: () => [] },
})

const active = ref(0)
let timer

function go(index) {
  active.value = index
  restart()
}

function restart() {
  window.clearInterval(timer)
  if (props.slides.length > 1) {
    timer = window.setInterval(() => {
      active.value = (active.value + 1) % props.slides.length
    }, 6500)
  }
}

onMounted(restart)
onUnmounted(() => window.clearInterval(timer))
</script>

<template>
  <section class="hero">
    <div class="container">
      <div class="hero-shell">
        <div
          v-for="(slide, index) in slides"
          :key="slide.id"
          class="hero-slide"
          :class="{ active: index === active }"
        >
          <img :src="slide.image" :alt="slide.title" :loading="index === 0 ? 'eager' : 'lazy'" />
          <div class="hero-content">
            <span class="eyebrow">The Lumen edit · 0{{ index + 1 }}</span>
            <h1>{{ slide.title }}</h1>
            <p>{{ slide.subtitle }}</p>
            <div class="hero-actions">
              <RouterLink :to="slide.link || '/shop'" class="btn btn-primary">Explore the edit <Icon name="arrowRight" :size="18" /></RouterLink>
              <RouterLink to="/shop?featured=1" class="btn btn-secondary" style="background: transparent; color: #fff; border-color: rgba(255,255,255,.35)">Featured pieces</RouterLink>
            </div>
          </div>
        </div>
        <div v-if="slides.length > 1" class="hero-dots">
          <button
            v-for="(slide, index) in slides"
            :key="`dot-${slide.id}`"
            class="hero-dot"
            :class="{ active: index === active }"
            type="button"
            :aria-label="`Go to slide ${index + 1}`"
            @click="go(index)"
          />
        </div>
      </div>
    </div>
  </section>
</template>

