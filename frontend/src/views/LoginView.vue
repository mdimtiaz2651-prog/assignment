<script setup>
import { onUnmounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useCartStore } from '../stores/cart'
import { useWishlistStore } from '../stores/wishlist'
import { useUiStore } from '../stores/ui'
import { apiErrors, apiMessage } from '../api/client'
import { firstError } from '../utils/format'
import Icon from '../components/Icon.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const cart = useCartStore()
const wishlist = useWishlistStore()
const ui = useUiStore()
const step = ref('email')
const email = ref('')
const code = ref('')
const errors = ref({})
const message = ref('')
const requesting = ref(false)
const verifying = ref(false)
const cooldown = ref(0)
let timer

function startCooldown() {
  cooldown.value = 60
  window.clearInterval(timer)
  timer = window.setInterval(() => {
    cooldown.value -= 1
    if (cooldown.value <= 0) window.clearInterval(timer)
  }, 1000)
}

async function requestCode() {
  errors.value = {}
  message.value = ''
  if (!email.value.trim()) {
    errors.value = { email: ['Enter your email address.'] }
    return
  }
  requesting.value = true
  try {
    await auth.requestOtp(email.value.trim())
    step.value = 'code'
    startCooldown()
    message.value = 'If that email is registered, a code is on its way. It expires in five minutes.'
    ui.toast('Login code requested.', 'info')
  } catch (error) {
    errors.value = apiErrors(error)
    message.value = apiMessage(error)
  } finally {
    requesting.value = false
  }
}

async function verifyCode() {
  errors.value = {}
  message.value = ''
  verifying.value = true
  try {
    await auth.verifyOtp(email.value.trim(), code.value.trim())
    await Promise.all([cart.fetch().catch(() => {}), wishlist.fetch().catch(() => {})])
    ui.toast(`Welcome back, ${auth.firstName}.`)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    router.replace(redirect)
  } catch (error) {
    errors.value = apiErrors(error)
    message.value = apiMessage(error)
  } finally {
    verifying.value = false
  }
}

function useDemoEmail() {
  email.value = 'demo@lumenstore.test'
}

onUnmounted(() => window.clearInterval(timer))
</script>

<template>
  <div class="auth-page">
    <div class="auth-card">
      <span class="eyebrow">Passwordless access</span>
      <h1>Welcome to Lumen.</h1>
      <p class="lede">Sign in with a six-digit code sent to your email. No password to remember.</p>

      <form v-if="step === 'email'" class="auth-form" @submit.prevent="requestCode">
        <div class="field">
          <label class="label" for="email">Email address</label>
          <input id="email" v-model="email" class="input" type="email" autocomplete="email" placeholder="you@example.com" />
          <span v-if="errors.email" class="error-text">{{ firstError(errors, 'email') }}</span>
        </div>
        <button class="btn btn-primary btn-block" type="submit" :disabled="requesting">
          <Icon name="arrowRight" :size="18" />
          {{ requesting ? 'Sending code…' : 'Send my login code' }}
        </button>
        <button class="btn btn-ghost btn-block" type="button" @click="useDemoEmail">Use the demo account</button>
        <p class="dev-hint">
          Local demo: the code is written to <code>storage/logs/laravel.log</code> because the mail driver is <code>log</code>.
        </p>
      </form>

      <form v-else class="auth-form" @submit.prevent="verifyCode">
        <div class="field">
          <label class="label" for="code">Six-digit code</label>
          <input id="code" v-model="code" class="input otp-input" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="000000" />
          <span v-if="errors.code" class="error-text">{{ firstError(errors, 'code') }}</span>
        </div>
        <p v-if="message" class="muted" style="font-size: .82rem; margin: 0">{{ message }}</p>
        <button class="btn btn-primary btn-block" type="submit" :disabled="verifying">
          {{ verifying ? 'Verifying…' : 'Verify and sign in' }}
        </button>
        <button class="btn btn-ghost btn-block" type="button" :disabled="cooldown > 0 || requesting" @click="requestCode">
          {{ cooldown > 0 ? `Resend in ${cooldown}s` : 'Send a new code' }}
        </button>
        <button class="auth-switch" type="button" style="background: none; border: 0; width: 100%" @click="step = 'email'; message = ''; errors = {}">
          Use a different email
        </button>
      </form>

      <p class="auth-switch">By continuing you agree to this being a demo store.</p>
    </div>
  </div>
</template>
