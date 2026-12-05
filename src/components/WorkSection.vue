<script setup>
import { labNote, projects } from '../data/content'
import ProjectCard from './ProjectCard.vue'

defineEmits(['open-case'])
</script>

<template>
  <section id="work" class="section section--tint work-section">
    <div class="container">
      <div class="section-head work-head" data-reveal>
        <p class="section-kicker"><span>01</span> Selected work</p>
        <div class="work-head-row">
          <h2 class="section-title">Proof, <em>not promises.</em></h2>
          <p class="section-intro">
            Two end-to-end products. One is commerce, one is research operations. Both were built API-first,
            tested properly, and shipped with the front end attached.
          </p>
        </div>
      </div>

      <div class="work-list">
        <ProjectCard
          v-for="project in projects"
          :key="project.id"
          :project="project"
          @open-case="$emit('open-case', $event)"
        />
      </div>

      <div class="lab-strip" data-reveal>
        <div class="lab-index">{{ labNote.index }}</div>
        <div class="lab-main">
          <span class="lab-label">Also in the lab</span>
          <h3>{{ labNote.title }}</h3>
          <p>{{ labNote.text }}</p>
        </div>
        <div class="lab-meta">{{ labNote.meta }}</div>
      </div>
    </div>
  </section>
</template>
