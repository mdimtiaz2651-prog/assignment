<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import AboutSection from './components/AboutSection.vue'
import CaseStudyModal from './components/CaseStudyModal.vue'
import ContactSection from './components/ContactSection.vue'
import HeroSection from './components/HeroSection.vue'
import MarqueeStrip from './components/MarqueeStrip.vue'
import NotesSection from './components/NotesSection.vue'
import SiteFooter from './components/SiteFooter.vue'
import SiteHeader from './components/SiteHeader.vue'
import StackSection from './components/StackSection.vue'
import WorkSection from './components/WorkSection.vue'

const activeProject = ref(null)
let observer

function openCase(project) {
  activeProject.value = project
}

function closeCase() {
  activeProject.value = null
}

onMounted(() => {
  const reveals = document.querySelectorAll('[data-reveal]')

  if (!('IntersectionObserver' in window)) {
    reveals.forEach((element) => element.classList.add('is-visible'))
    return
  }

  observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible')
          observer.unobserve(entry.target)
        }
      })
    },
    { threshold: 0.12, rootMargin: '0px 0px -8% 0px' },
  )

  reveals.forEach((element) => observer.observe(element))
})

onBeforeUnmount(() => observer?.disconnect())
</script>

<template>
  <a class="skip-link" href="#main">Skip to content</a>
  <SiteHeader />
  <main id="main">
    <HeroSection />
    <MarqueeStrip />
    <WorkSection @open-case="openCase" />
    <StackSection />
    <NotesSection />
    <AboutSection />
    <ContactSection />
  </main>
  <SiteFooter />
  <CaseStudyModal :project="activeProject" @close="closeCase" />
</template>
