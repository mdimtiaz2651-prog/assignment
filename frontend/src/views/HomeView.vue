<script setup>
import { onMounted, ref } from 'vue'
import client from '../api/client'
import HeroSlider from '../components/HeroSlider.vue'
import ProductCard from '../components/ProductCard.vue'
import Icon from '../components/Icon.vue'

const data = ref(null)
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    const response = await client.get('/home')
    data.value = response.data.data
  } catch (e) {
    error.value = e?.response?.data?.message || 'The storefront could not be loaded.'
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div>
    <template v-if="loading">
      <section class="hero">
        <div class="container">
          <div class="skeleton" style="min-height: 620px; border-radius: 28px" />
        </div>
      </section>
      <div class="container section">
        <div class="loading-grid">
          <div v-for="n in 4" :key="n" class="skeleton loading-card" />
        </div>
      </div>
    </template>

    <template v-else-if="data">
      <HeroSlider :slides="data.sliders" />

      <section class="container" style="padding-top: 28px">
        <div class="brand-strip">
          <RouterLink
            v-for="brand in data.brands"
            :key="brand.id"
            :to="{ name: 'shop', query: { brand: brand.slug } }"
            class="brand-pill"
          >
            {{ brand.name }}
          </RouterLink>
        </div>
      </section>

      <section class="container section">
        <div class="section-head">
          <div>
            <span class="eyebrow">Browse by room</span>
            <h2>Find your corner of the edit.</h2>
          </div>
          <RouterLink to="/shop" class="section-link">All categories <Icon name="arrowRight" :size="16" /></RouterLink>
        </div>
        <div class="category-grid">
          <RouterLink
            v-for="category in data.categories.slice(0, 4)"
            :key="category.id"
            :to="{ name: 'shop', query: { category: category.slug } }"
            class="category-card"
          >
            <img :src="category.image" :alt="category.name" loading="lazy" />
            <div class="category-card-body">
              <h3>{{ category.name }}</h3>
              <span>{{ category.products_count }} pieces</span>
            </div>
          </RouterLink>
        </div>
      </section>

      <section class="container section">
        <div class="section-head">
          <div>
            <span class="eyebrow">Newly arrived</span>
            <h2>The latest edit.</h2>
          </div>
          <RouterLink to="/shop" class="section-link">Shop all <Icon name="arrowRight" :size="16" /></RouterLink>
        </div>
        <div class="product-grid">
          <ProductCard v-for="product in data.latest_products" :key="product.id" :product="product" />
        </div>
      </section>

      <section class="container section">
        <div class="section-head">
          <div>
            <span class="eyebrow">Chosen often</span>
            <h2>Featured pieces.</h2>
          </div>
          <RouterLink to="/shop?featured=1" class="section-link">See featured <Icon name="arrowRight" :size="16" /></RouterLink>
        </div>
        <div class="product-grid">
          <ProductCard v-for="product in data.featured_products" :key="product.id" :product="product" />
        </div>
      </section>

      <section class="container section">
        <div class="checkout-card" style="display: grid; grid-template-columns: 1.1fr .9fr; gap: 30px; align-items: center; background: var(--moss-dark); color: var(--white); border: 0">
          <div>
            <span class="eyebrow" style="color: var(--gold-soft)">A slower kind of shopping</span>
            <h2 style="color: var(--white); margin: 14px 0 12px">Small rituals, well made.</h2>
            <p style="color: rgba(255,255,255,.7); max-width: 50ch; margin: 0">
              Every piece is chosen for the way it feels in the hand and the way it settles into a room. Free shipping over $120.
            </p>
          </div>
          <div style="display: grid; gap: 12px">
            <div class="payment-option" style="border-color: rgba(255,255,255,.22); background: rgba(255,255,255,.06); color: #fff">
              <Icon name="truck" />
              <div><strong>Free delivery</strong><span>On orders over $120</span></div>
            </div>
            <div class="payment-option" style="border-color: rgba(255,255,255,.22); background: rgba(255,255,255,.06); color: #fff">
              <Icon name="shield" />
              <div><strong>Demo payment</strong><span>SSLCommerz sandbox flow</span></div>
            </div>
          </div>
        </div>
      </section>
    </template>

    <div v-else class="container page">
      <div class="empty-state">
        <h2>We lost the thread.</h2>
        <p>{{ error }}</p>
        <button class="btn btn-primary" type="button" @click="$router.go(0)">Try again</button>
      </div>
    </div>
  </div>
</template>
