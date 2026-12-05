<script setup>
defineProps({
  type: { type: String, required: true },
})

const researchers = [
  { name: 'Rina Das', items: 8, tone: 'acid', width: '72%' },
  { name: 'Mizan Hossain', items: 6, tone: 'orange', width: '54%' },
  { name: 'Farhana Akter', items: 5, tone: 'cream', width: '45%' },
]

const rows = [
  { title: 'Transformer robustness', status: 'In progress', tone: 'progress', due: '12 Jun' },
  { title: 'Ablation study — v2', status: 'Blocked', tone: 'blocked', due: '18 Jun' },
  { title: 'Literature review', status: 'Done', tone: 'done', due: '02 Jun' },
]
</script>

<template>
  <div v-if="type === 'lumen'" class="visual visual--lumen">
    <div class="browser-frame">
      <div class="browser-top">
        <span class="browser-dots"><i></i><i></i><i></i></span>
        <span class="browser-url">lumen.store</span>
        <span class="browser-lock">⌁</span>
      </div>
      <div class="lumen-stage">
        <img
          class="lumen-shot lumen-shot--main"
          src="/work/lumen-home.png"
          alt="Lumen Store home page"
          loading="lazy"
          decoding="async"
        />
        <img
          class="lumen-shot lumen-shot--product"
          src="/work/lumen-product.png"
          alt="Lumen Store product page"
          loading="lazy"
          decoding="async"
        />
        <img
          class="lumen-shot lumen-shot--cart"
          src="/work/lumen-cart.png"
          alt="Lumen Store cart page"
          loading="lazy"
          decoding="async"
        />
        <span class="visual-tag visual-tag--otp">OTP auth</span>
        <span class="visual-tag visual-tag--cart">3 items</span>
      </div>
    </div>
    <div class="visual-caption">
      <span>01 / Storefront</span>
      <span>Vue 3 · Laravel 12</span>
    </div>
  </div>

  <div v-else class="visual visual--phd">
    <div class="phd-window">
      <div class="phd-topbar">
        <span class="phd-brand">RT</span>
        <span class="phd-name">Research Tracker</span>
        <span class="phd-user">Dr. Alice Rahman</span>
      </div>
      <div class="phd-layout">
        <aside class="phd-nav" aria-hidden="true">
          <span class="is-active">Dashboard</span>
          <span>Researchers</span>
          <span>Items</span>
          <span>Papers</span>
        </aside>
        <div class="phd-content">
          <div class="phd-heading">
            <div>
              <span class="phd-kicker">Supervisor view</span>
              <h4>Your researchers</h4>
            </div>
            <span class="phd-pill">3 active</span>
          </div>
          <div class="phd-cards">
            <div v-for="researcher in researchers" :key="researcher.name" class="phd-card">
              <span>{{ researcher.name }}</span>
              <strong>{{ researcher.items }}</strong>
              <small>items</small>
              <i class="phd-bar" :class="`phd-bar--${researcher.tone}`" :style="{ width: researcher.width }"></i>
            </div>
          </div>
          <div class="phd-table">
            <div class="phd-row phd-row--head">
              <span>Research item</span><span>Status</span><span>Due</span>
            </div>
            <div v-for="row in rows" :key="row.title" class="phd-row">
              <span>{{ row.title }}</span>
              <span class="phd-status" :class="`phd-status--${row.tone}`">{{ row.status }}</span>
              <span>{{ row.due }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="visual-caption">
      <span>02 / Supervisor dashboard</span>
      <span>Scoped by supervisor_id</span>
    </div>
  </div>
</template>
