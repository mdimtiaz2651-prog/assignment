<script setup>
import { profile, stats } from '../data/content'
</script>

<template>
  <section id="top" class="hero">
    <div class="container hero-grid">
      <div class="hero-copy">
        <p class="eyebrow hero-eyebrow">
          <span class="eyebrow-dot"></span>
          {{ profile.availability }} · {{ profile.location }}
        </p>

        <h1 class="hero-title" aria-label="Md. Imtiaz">
          <span class="hero-line"><span>Md.</span></span>
          <span class="hero-line"><span><em>Imtiaz</em></span></span>
        </h1>

        <p class="hero-role">Full-stack developer <span>Laravel &amp; Vue</span></p>

        <p class="hero-lede">{{ profile.intro }}</p>

        <div class="hero-actions">
          <a class="button button--ink" href="#work">
            Explore selected work <span aria-hidden="true">↘</span>
          </a>
          <a class="button button--ghost" :href="`mailto:${profile.email}`">
            Start a conversation <span aria-hidden="true">↗</span>
          </a>
        </div>

        <div class="hero-meta">
          <div>
            <span class="meta-label">Based in</span>
            <span>{{ profile.location }}</span>
          </div>
          <div>
            <span class="meta-label">Focus</span>
            <span>Laravel APIs · Vue interfaces</span>
          </div>
        </div>
      </div>

      <aside class="hero-aside" aria-label="Portrait of Md. Imtiaz">
        <div class="portrait-shell">
          <div class="portrait-halo" aria-hidden="true"></div>
          <div class="portrait-frame">
            <img
              :src="profile.photo"
              alt="Portrait of Md. Imtiaz"
              width="1100"
              height="1100"
              fetchpriority="high"
            />
          </div>

          <span class="portrait-chip portrait-chip--top">Laravel 12</span>
          <span class="portrait-chip portrait-chip--bottom">Vue 3</span>

          <div class="portrait-badge">
            <span class="portrait-badge-dot" aria-hidden="true"></span>
            <span>
              <strong>Open to work</strong>
              <small>Full-time &amp; freelance</small>
            </span>
          </div>
        </div>
      </aside>
    </div>

    <div class="container hero-footer">
      <a class="scroll-cue" href="#work">
        Scroll to explore <span aria-hidden="true">↓</span>
      </a>
      <div class="hero-stats">
        <div v-for="stat in stats" :key="stat.label" class="hero-stat">
          <strong>{{ stat.value }}</strong>
          <span>{{ stat.label }}</span>
        </div>
      </div>
    </div>
  </section>
</template>
