<script setup>
import { reactive, ref } from 'vue'
import { profile } from '../data/content'

const form = reactive({
  name: '',
  email: '',
  type: 'Full-stack build',
  message: '',
})

const status = ref('')

function send() {
  const subject = encodeURIComponent(`Project enquiry — ${form.type}`)
  const body = encodeURIComponent(
    `Name: ${form.name}\nEmail: ${form.email}\nProject type: ${form.type}\n\n${form.message}`,
  )
  status.value = 'Opening your email client…'
  window.location.href = `mailto:${profile.email}?subject=${subject}&body=${body}`
}
</script>

<template>
  <section id="contact" class="section contact-section">
    <div class="container">
      <div class="contact-head" data-reveal>
        <p class="section-kicker"><span>05</span> Contact</p>
        <h2 class="contact-title">Have a product <em>that needs to hold up?</em></h2>
        <p class="contact-lede">
          I am available for full-time roles and focused freelance builds. Tell me what you are making,
          what is getting in the way, and what “done” looks like.
        </p>
      </div>

      <div class="contact-grid" data-reveal>
        <div class="contact-direct">
          <span class="contact-label">Direct</span>
          <a class="contact-email" :href="`mailto:${profile.email}`">{{ profile.email }}</a>
          <div class="contact-socials">
            <a :href="profile.github" target="_blank" rel="noreferrer">GitHub <span>↗</span></a>
            <a :href="profile.linkedin" target="_blank" rel="noreferrer">LinkedIn <span>↗</span></a>
          </div>
          <div class="contact-note">
            <span class="contact-note-dot"></span>
            Usually replies within 24–48 hours.
          </div>
        </div>

        <form class="contact-form" @submit.prevent="send">
          <div class="field-row">
            <label class="field">
              <span>Your name</span>
              <input v-model="form.name" type="text" name="name" autocomplete="name" required placeholder="Jane Doe" />
            </label>
            <label class="field">
              <span>Email</span>
              <input v-model="form.email" type="email" name="email" autocomplete="email" required placeholder="jane@company.com" />
            </label>
          </div>

          <label class="field">
            <span>What are you building?</span>
            <select v-model="form.type" name="type">
              <option>Full-stack build</option>
              <option>Laravel API</option>
              <option>Vue front end</option>
              <option>Technical audit</option>
              <option>Something else</option>
            </select>
          </label>

          <label class="field">
            <span>A little context</span>
            <textarea v-model="form.message" name="message" rows="4" required placeholder="The product, the constraint, the deadline…"></textarea>
          </label>

          <button class="button button--light contact-submit" type="submit">
            Send the brief <span aria-hidden="true">↗</span>
          </button>
          <p class="form-status" aria-live="polite">{{ status }}</p>
        </form>
      </div>
    </div>
  </section>
</template>
