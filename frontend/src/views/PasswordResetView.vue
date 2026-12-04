<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { apiMessage } from '../api/client'
import Icon from '../components/Icon.vue'
import { notify } from '../lib/toast'

const router = useRouter()

const step = ref('email')
const email = ref('')
const code = ref('')
const resetToken = ref('')
const password = ref('')
const confirmation = ref('')
const error = ref('')
const loading = ref(false)

const stepNumber = computed(() => ({ email: 1, code: 2, password: 3 })[step.value])

async function requestCode() {
  error.value = ''
  loading.value = true
  try {
    await api.post('/password/otp-request', { email: email.value.trim() })
    step.value = 'code'
    code.value = ''
    notify('If the address belongs to an account, a reset code has been sent.')
  } catch (exception) {
    error.value = apiMessage(exception, 'Could not request a reset code.')
  } finally {
    loading.value = false
  }
}

async function verifyCode() {
  error.value = ''
  loading.value = true
  try {
    const { data } = await api.post('/password/otp-verify', {
      email: email.value.trim(),
      code: code.value.trim(),
    })
    resetToken.value = data.data.reset_token
    step.value = 'password'
  } catch (exception) {
    error.value = apiMessage(exception, 'The code is invalid or has expired.')
  } finally {
    loading.value = false
  }
}

async function resetPassword() {
  error.value = ''
  loading.value = true
  try {
    await api.post('/password/reset', {
      email: email.value.trim(),
      token: resetToken.value,
      password: password.value,
      password_confirmation: confirmation.value,
    })
    notify('Password updated. All existing sessions have been revoked.')
    router.push({ name: 'login' })
  } catch (exception) {
    error.value = apiMessage(exception, 'Could not reset the password.')
  } finally {
    loading.value = false
  }
}

function onCodeInput(event) {
  code.value = event.target.value.replace(/\D/g, '').slice(0, 6)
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
        <div class="eyebrow" style="color: rgba(232,226,212,.5)">Account recovery</div>
        <h1 style="margin-top: 18px">
          A way back<br />
          <em>in.</em>
        </h1>
        <p>
          Passwords are only used for recovery. Prove you own the address with a
          one-time code, then choose a new password. Every old token is revoked.
        </p>
      </div>

      <div class="auth-hero-foot">
        <span>Step {{ stepNumber }} of 3</span>
        <span>Codes expire in 5 minutes</span>
      </div>
    </section>

    <main class="auth-main">
      <div class="auth-card">
        <div class="auth-step">
          <span :class="{ active: step === 'email' }">1</span>
          <span :class="{ active: step === 'code' }">2</span>
          <span :class="{ active: step === 'password' }">3</span>
          <span class="step-label">Recover account</span>
        </div>

        <h2 style="margin-top: 18px">
          {{
            step === 'email'
              ? 'Find your account.'
              : step === 'code'
                ? 'Enter the code.'
                : 'Choose a new password.'
          }}
        </h2>

        <form v-if="step === 'email'" class="auth-form" @submit.prevent="requestCode">
          <div class="field">
            <label for="reset-email">Email address</label>
            <input
              id="reset-email"
              v-model="email"
              class="input"
              type="email"
              autocomplete="email"
              placeholder="you@university.edu"
              required
            />
          </div>
          <div v-if="error" class="form-error">{{ error }}</div>
          <button class="btn btn-primary btn-block" type="submit" :disabled="loading">
            <span v-if="loading" class="spinner" />
            {{ loading ? 'Sending…' : 'Send reset code' }}
          </button>
          <div class="dev-hint">
            The reset code is delivered exactly like a login code — check the log
            file or Mailpit in local development.
          </div>
        </form>

        <form v-else-if="step === 'code'" class="auth-form" @submit.prevent="verifyCode">
          <div class="field">
            <label for="reset-code">Reset code</label>
            <input
              id="reset-code"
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
            {{ loading ? 'Verifying…' : 'Verify code' }}
          </button>
          <button type="button" class="link-btn" @click="step = 'email'">Use another email</button>
        </form>

        <form v-else class="auth-form" @submit.prevent="resetPassword">
          <div class="field">
            <label for="new-password">New password</label>
            <input
              id="new-password"
              v-model="password"
              class="input"
              type="password"
              autocomplete="new-password"
              minlength="8"
              required
            />
          </div>
          <div class="field">
            <label for="confirm-password">Confirm password</label>
            <input
              id="confirm-password"
              v-model="confirmation"
              class="input"
              type="password"
              autocomplete="new-password"
              minlength="8"
              required
            />
          </div>
          <div v-if="error" class="form-error">{{ error }}</div>
          <button class="btn btn-primary btn-block" type="submit" :disabled="loading">
            <span v-if="loading" class="spinner" />
            <Icon v-if="!loading" name="lock" :size="15" />
            {{ loading ? 'Updating…' : 'Set new password' }}
          </button>
        </form>

        <div class="auth-foot">
          <router-link to="/login">Back to sign in</router-link>
          <span class="mono" style="font-size: 10px">Recovery</span>
        </div>
      </div>
    </main>
  </div>
</template>
