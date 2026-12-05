<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { profile } from '../data/content'

const open = ref(false)
const scrolled = ref(false)

const links = [
  { href: '#work', index: '01', label: 'Work' },
  { href: '#stack', index: '02', label: 'Stack' },
  { href: '#notes', index: '03', label: 'Notes' },
  { href: '#about', index: '04', label: 'About' },
  { href: '#contact', index: '05', label: 'Contact' },
]

function onScroll() {
  scrolled.value = window.scrollY > 24
}

function onKeydown(event) {
  if (event.key === 'Escape') open.value = false
}

function closeMenu() {
  open.value = false
}

watch(open, (value) => {
  document.body.classList.toggle('nav-open', value)
})

onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true })
  window.addEventListener('keydown', onKeydown)
  onScroll()
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
  window.removeEventListener('keydown', onKeydown)
  document.body.classList.remove('nav-open')
})
</script>

<template>
  <header class="site-header" :class="{ 'is-scrolled': scrolled, 'is-open': open }">
    <div class="header-inner">
      <a class="brand" href="#top" aria-label="Back to top" @click="closeMenu">
        <span class="brand-mark">{{ profile.initials }}</span>
        <span class="brand-text">
          <strong>{{ profile.name }}</strong>
          <small>Laravel / Vue</small>
        </span>
      </a>

      <nav class="desktop-nav" aria-label="Primary navigation">
        <a v-for="link in links" :key="link.href" :href="link.href">
          <span>{{ link.index }}</span>{{ link.label }}
        </a>
      </nav>

      <a class="header-cta" href="#contact">
        Let's talk <span aria-hidden="true">↗</span>
      </a>

      <button
        class="menu-toggle"
        type="button"
        :aria-expanded="open"
        aria-controls="mobile-menu"
        aria-label="Toggle navigation"
        @click="open = !open"
      >
        <span></span>
        <span></span>
      </button>
    </div>

    <Transition name="menu">
      <div v-if="open" id="mobile-menu" class="mobile-menu">
        <nav aria-label="Mobile navigation">
          <a v-for="link in links" :key="link.href" :href="link.href" @click="closeMenu">
            <span>{{ link.index }}</span>{{ link.label }}
          </a>
        </nav>
        <div class="mobile-menu-foot">
          <a :href="`mailto:${profile.email}`">{{ profile.email }}</a>
          <a :href="profile.github" target="_blank" rel="noreferrer">GitHub ↗</a>
        </div>
      </div>
    </Transition>
  </header>
</template>
