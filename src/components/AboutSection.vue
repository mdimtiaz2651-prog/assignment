<script setup>
import { principles, profile, timeline } from '../data/content'
</script>

<template>
  <section id="about" class="section about-section">
    <div class="container">
      <div class="section-head about-head" data-reveal>
        <p class="section-kicker"><span>04</span> About</p>
        <h2 class="section-title">A developer’s mind. <em>A designer’s eye.</em></h2>
      </div>

      <div class="about-grid">
        <div class="about-copy" data-reveal>
          <p class="about-lead">{{ profile.shortBio }}</p>
          <p>
            My favourite projects are the ones where the data model is the hard part. A reading list shared
            between research items. A supervisor who can see three researchers and not five. A cart total
            that cannot be edited from the browser. Those are the problems I enjoy.
          </p>
          <p>
            I work in the Laravel and Vue ecosystem because it lets me move from schema to interface without
            changing mental models. I write tests because they are the only honest proof that a rule still
            holds after the next feature lands.
          </p>

          <div class="principles">
            <span class="principles-label">How I work</span>
            <ul>
              <li v-for="principle in principles" :key="principle">{{ principle }}</li>
            </ul>
          </div>
        </div>

        <aside class="about-aside" data-reveal>
          <div class="profile-card">
            <div class="profile-photo">
              <img :src="profile.photo" alt="Md. Imtiaz" width="220" height="220" loading="lazy" />
            </div>
            <div class="profile-meta">
              <strong>{{ profile.name }}</strong>
              <span>{{ profile.role }}</span>
              <span>{{ profile.location }}</span>
            </div>
            <div class="profile-status">
              <i></i>
              {{ profile.availability }}
            </div>
            <div class="profile-links">
              <a :href="profile.github" target="_blank" rel="noreferrer">GitHub ↗</a>
              <a :href="profile.linkedin" target="_blank" rel="noreferrer">LinkedIn ↗</a>
              <a :href="`mailto:${profile.email}`">Email ↗</a>
            </div>
          </div>

          <div class="timeline">
            <span class="principles-label">A short timeline</span>
            <div v-for="item in timeline" :key="`${item.year}-${item.title}`" class="timeline-row">
              <span class="timeline-year">{{ item.year }}</span>
              <div>
                <h3>{{ item.title }}</h3>
                <p>{{ item.text }}</p>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </section>
</template>
