<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import ProjectVisual from './ProjectVisual.vue'

const props = defineProps({
  project: { type: Object, default: null },
})

const emit = defineEmits(['close'])
const panel = ref(null)
const backdrop = ref(null)
let lastFocused = null

function close() {
  emit('close')
}

function onKeydown(event) {
  if (event.key === 'Escape' && props.project) close()
}

watch(
  () => props.project,
  (project) => {
    if (project) {
      lastFocused = document.activeElement
      document.body.classList.add('modal-open')
      nextTick(() => {
        if (backdrop.value) backdrop.value.scrollTop = 0
        panel.value?.focus({ preventScroll: true })
        requestAnimationFrame(() => {
          if (backdrop.value) backdrop.value.scrollTop = 0
        })
      })
    } else {
      document.body.classList.remove('modal-open')
      if (lastFocused instanceof HTMLElement) lastFocused.focus()
    }
  },
  { immediate: true },
)

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  document.body.classList.remove('modal-open')
})
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="project" ref="backdrop" class="modal-backdrop" @click.self="close">
        <div
          ref="panel"
          class="case-modal"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="`case-title-${project.id}`"
          tabindex="-1"
        >
          <div class="case-modal-top">
            <span>{{ project.index }} / {{ project.category }} / {{ project.year }}</span>
            <button type="button" class="modal-close" aria-label="Close case study" @click="close">
              Close <span aria-hidden="true">×</span>
            </button>
          </div>

          <div class="case-hero">
            <div class="case-hero-copy">
              <h2 :id="`case-title-${project.id}`">{{ project.title }}</h2>
              <p class="case-subtitle">{{ project.subtitle }}</p>
              <p class="case-description">{{ project.description }}</p>
              <div class="case-links">
                <a
                  v-for="link in project.links"
                  :key="link.label"
                  class="button button--ink button--small"
                  :href="link.href"
                  :target="link.external ? '_blank' : undefined"
                  :rel="link.external ? 'noreferrer' : undefined"
                >
                  {{ link.label }} <span aria-hidden="true">↗</span>
                </a>
              </div>
            </div>
            <div class="case-visual">
              <ProjectVisual :type="project.id" />
            </div>
          </div>

          <div class="case-body">
            <aside class="case-aside">
              <div>
                <span class="case-label">Role</span>
                <p>{{ project.role }}</p>
              </div>
              <div>
                <span class="case-label">Stack</span>
                <ul class="case-stack">
                  <li v-for="tech in project.stack" :key="tech">{{ tech }}</li>
                </ul>
              </div>
              <div class="case-metrics">
                <div v-for="metric in project.metrics" :key="metric.label">
                  <strong>{{ metric.value }}</strong>
                  <span>{{ metric.label }}</span>
                </div>
              </div>
            </aside>

            <div class="case-content">
              <section>
                <span class="case-label">The problem</span>
                <p class="case-lead">{{ project.problem }}</p>
              </section>

              <section>
                <span class="case-label">The build</span>
                <ol class="case-list">
                  <li v-for="(item, index) in project.approach" :key="item">
                    <span>{{ String(index + 1).padStart(2, '0') }}</span>
                    <p>{{ item }}</p>
                  </li>
                </ol>
              </section>

              <section>
                <span class="case-label">What I'd point to</span>
                <ul class="case-highlights">
                  <li v-for="item in project.highlights" :key="item">{{ item }}</li>
                </ul>
              </section>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
