<script setup>
import { computed, onUnmounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiMessage } from '../api/client'
import Icon from '../components/Icon.vue'
import { notify } from '../lib/toast'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const step = ref('email')
const email = ref('')
const code = ref('')
const error = ref('')
const loading = ref(false)
const cooldown = ref(0)
const sentTo = ref('')
let timer = null

const expiredMessage = computed(() => (
  route.query.expired ? 'Your session expired. Sign in again to continue.' : ''
))

const canRequest = computed(() => email.value.includes('@') && !loading.value && cooldown.value === 0)

function startCooldown() {
  cooldown.value = 60
  window.clearInterval(timer)
  timer = window.setInterval(() => {
    cooldown.value -= 1
    if (cooldown.value <= 0) window.clearInterval(timer)
  }, 1000)
}

onUnmounted(() => window.clearInterval(timer))

async function requestCode() {
  error.value = ''
  loading.value = true
  try {
    await auth.requestLoginCode(email.value.trim())
    sentTo.value = email.value.trim()
    step.value = 'code'
    code.value = ''
    startCooldown()
    notify('If the address belongs to an account, a login code has been sent.')
  } catch (exception) {
    error.value = apiMessage(exception, 'Could not request a login code.')
    if (exception.response?.status === 429) startCooldown()
  } finally {
    loading.value = false
  }
}

async function verifyCode() {
  error.value = ''
  loading.value = true
  try {
    await auth.verifyLoginCode(sentTo.value, code.value.trim())
    router.push(route.query.redirect || { name: 'dashboard' })
  } catch (exception) {
    error.value = apiMessage(exception, 'The code is invalid or has expired.')
  } finally {
    loading.value = false
  }
}

function changeEmail() {
  step.value = 'email'
  code.value = ''
  error.value = ''
}

function onCodeInput(event) {
  code.value = event.target.value.replace(/\D/g, '').slice(0, 6)
  if (code.value.length === 6) verifyCode()
}
</script>

<template>
  <div class="auth-shell">
    <section class="auth-hero">
      <div class="brand">
        <div class="brand-mark">F</div>
        <div>
          <div class="brand-name">Fieldnotes</div>
          <div class="brand-sub">PhD research tracker</div>
        </div>
      </div>

      <div class="auth-hero-copy">
        <div class="eyebrow" style="color: rgba(232,226,212,.5)">Read · Run · Write</div>
        <h1 style="margin-top: 18px">
          A quiet place<br />
          for <em>loud ideas.</em>
        </h1>
        <p>
          Track the papers you read, the experiments you run and the chapters you write —
          one shared reading list, one honest record of the hours.
        </p>
      </div>

      <div class="auth-hero-foot">
        <span>Supervisor oversight</span>
        <span>One-time codes</span>
        <span>Scoped by design</span>
      </div>
    </section>

    <main class="auth-main">
      <div class="auth-card">
        <div class="eyebrow">Sign in</div>
        <h2 style="margin-top: 8px">
          {{ step === 'email' ? 'Open your notebook.' : 'Check your inbox.' }}
        </h2>
        <p>
          {{
            step === 'email'
              ? 'No password needed. We will email you a six-digit code.'
              : `Enter the six-digit code sent to ${sentTo}.`
          }}
        </p>

        <div v-if="expiredMessage" class="form-error" style="margin-top: 18px">
          {{ expiredMessage }}
        </div>

        <form v-if="step === 'email'" class="auth-form" @submit.prevent="requestCode">
          <div class="field">
            <label for="email">Email address</label>
            <input
              id="email"
              v-model="email"
              class="input"
              type="email"
              autocomplete="email"
              placeholder="you@university.edu"
              required
            />
          </div>

          <div v-if="error" class="form-error">{{ error }}</div>

          <button class="btn btn-primary btn-block" type="submit" :disabled="!canRequest">
            <span v-if="loading" class="spinner" />
            <span>{{ loading ? 'Sending…' : 'Email me a code' }}</span>
            <Icon v-if="!loading" name="arrow-right" :size="16" />
          </button>

          <div class="dev-hint">
            <strong>Local development:</strong> the code is written to
            <span class="mono">storage/logs/laravel.log</span>, or to Mailpit when
            <span class="mono">MAIL_MAILER=smtp</span>.
          </div>
        </form>

        <form v-else class="auth-form" @submit.prevent="verifyCode">
          <div class="field">
            <label for="code">One-time code</label>
            <input
              id="code"
              :value="code"
              class="input code-input"
              inputmode="numeric"
              autocomplete="one-time-code"
              maxlength="6"
              placeholder="000000"
              @input="onCodeInput"
            />
          </div>

          <div v-if="error" class="form-error">{{ error }}</div>

          <button class="btn btn-primary btn-block" type="submit" :disabled="loading || code.length !== 6">
            <span v-if="loading" class="spinner" />
            <span>{{ loading ? 'Verifying…' : 'Verify and sign in' }}</span>
          </button>

          <div class="row" style="justify-content: space-between">
            <button type="button" class="link-btn" @click="changeEmail">Use another email</button>
            <button
              type="button"
              class="link-btn"
              :disabled="cooldown > 0 || loading"
              @click="requestCode"
            >
              {{ cooldown > 0 ? `Resend in ${cooldown}s` : 'Resend code' }}
            </button>
          </div>
        </form>

        <div class="auth-foot">
          <router-link to="/password-reset">Recover with a password</router-link>
          <span class="mono" style="font-size: 10px">v1.0</span>
        </div>
      </div>
    </main>
  </div>
</template>
