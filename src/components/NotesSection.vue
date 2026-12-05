<script setup>
import { ref } from 'vue'
import { notes } from '../data/content'

const openIndex = ref(0)

function toggle(index) {
  openIndex.value = openIndex.value === index ? -1 : index
}
</script>

<template>
  <section id="notes" class="section notes-section">
    <div class="container">
      <div class="section-head notes-head" data-reveal>
        <p class="section-kicker"><span>03</span> Field notes</p>
        <div class="notes-head-row">
          <h2 class="section-title">Things I learned <em>the hard way.</em></h2>
          <p class="section-intro">
            Short notes from building the two products above. Mostly about the decisions that do not show
            up in a screenshot.
          </p>
        </div>
      </div>

      <div class="notes-list">
        <article
          v-for="(note, index) in notes"
          :key="note.index"
          class="note"
          :class="{ 'is-open': openIndex === index }"
          data-reveal
        >
          <button
            type="button"
            class="note-trigger"
            :aria-expanded="openIndex === index"
            :aria-controls="`note-body-${note.index}`"
            @click="toggle(index)"
          >
            <span class="note-index">{{ note.index }}</span>
            <span class="note-main">
              <span class="note-meta">
                <span class="note-tag">{{ note.tag }}</span>
                <span class="note-title">{{ note.title }}</span>
              </span>
              <span class="note-excerpt">{{ note.excerpt }}</span>
            </span>
            <span class="note-toggle" aria-hidden="true">{{ openIndex === index ? '−' : '+' }}</span>
          </button>

          <Transition name="accordion">
            <div v-if="openIndex === index" :id="`note-body-${note.index}`" class="note-body">
              <p v-for="paragraph in note.body" :key="paragraph">{{ paragraph }}</p>
            </div>
          </Transition>
        </article>
      </div>
    </div>
  </section>
</template>
