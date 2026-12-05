<script setup>
import ProjectVisual from './ProjectVisual.vue'

defineProps({
  project: { type: Object, required: true },
})

defineEmits(['open-case'])
</script>

<template>
  <article class="project-card" :class="`project-card--${project.id}`">
    <div class="project-visual-wrap">
      <ProjectVisual :type="project.id" />
    </div>

    <div class="project-copy">
      <div class="project-topline">
        <span class="project-index">{{ project.index }}</span>
        <span class="project-category">{{ project.category }}</span>
        <span class="project-year">{{ project.year }}</span>
      </div>

      <h3 class="project-title">{{ project.title }}</h3>
      <p class="project-subtitle">{{ project.subtitle }}</p>
      <p class="project-summary">{{ project.summary }}</p>

      <div class="project-metrics">
        <div v-for="metric in project.metrics" :key="metric.label" class="project-metric">
          <strong>{{ metric.value }}</strong>
          <span>{{ metric.label }}</span>
        </div>
      </div>

      <div class="project-stack" aria-label="Technology stack">
        <span v-for="tech in project.stack" :key="tech">{{ tech }}</span>
      </div>

      <div class="project-actions">
        <button type="button" class="text-link" @click="$emit('open-case', project)">
          Read case study <span aria-hidden="true">↗</span>
        </button>
        <a
          v-for="link in project.links"
          :key="link.label"
          class="text-link text-link--muted"
          :href="link.href"
          :target="link.external ? '_blank' : undefined"
          :rel="link.external ? 'noreferrer' : undefined"
        >
          {{ link.label }} <span aria-hidden="true">↗</span>
        </a>
      </div>
    </div>
  </article>
</template>
