<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import client from '../api/client'
import ProductCard from '../components/ProductCard.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const route = useRoute()
const router = useRouter()
const products = ref([])
const brands = ref([])
const categories = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)
const searchTerm = ref(route.query.search || '')

const activeBrand = computed(() => String(route.query.brand || ''))
const activeCategory = computed(() => String(route.query.category || ''))
const activeSort = computed(() => String(route.query.sort || 'latest'))
const activeFeatured = computed(() => route.query.featured === '1')

function setFilter(key, value) {
  const query = { ...route.query }
  if (value) query[key] = value
  else delete query[key]
  if (key !== 'page') delete query.page
  router.push({ name: 'shop', query })
}

function submitSearch() {
  setFilter('search', searchTerm.value.trim())
}

async function loadProducts() {
  loading.value = true
  try {
    const params = {
      page: route.query.page || 1,
      per_page: 12,
    }
    for (const key of ['brand', 'category', 'search', 'sort']) {
      if (route.query[key]) params[key] = route.query[key]
    }
    if (route.query.featured === '1') params.featured = 1
    const { data } = await client.get('/products', { params })
    products.value = data.data
    meta.value = data.meta?.pagination || { current_page: 1, last_page: 1, total: data.data.length }
  } catch {
    products.value = []
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  try {
    const [brandResponse, categoryResponse] = await Promise.all([
      client.get('/brands'),
      client.get('/categories'),
    ])
    brands.value = brandResponse.data.data
    categories.value = categoryResponse.data.data
  } catch {
    // The product list still works if the filter lists fail.
  }
})

watch(
  () => route.query,
  () => {
    searchTerm.value = route.query.search || ''
    loadProducts()
  },
  { immediate: true, deep: true },
)
</script>

<template>
  <div class="container page">
    <div class="page-head">
      <div>
        <div class="breadcrumbs"><RouterLink to="/">Home</RouterLink><span>/</span><strong>Shop</strong></div>
        <h1>The full edit.</h1>
        <p class="lede">Useful, beautiful things for the desk, the bath, the kitchen and the quiet corners in between.</p>
      </div>
      <div class="shop-toolbar" style="margin: 0">
        <span class="muted" style="font-size: .82rem">{{ meta.total }} pieces</span>
        <select class="select" :value="activeSort" aria-label="Sort products" @change="setFilter('sort', $event.target.value)">
          <option value="latest">Newest first</option>
          <option value="price_asc">Price: low to high</option>
          <option value="price_desc">Price: high to low</option>
          <option value="name">Name A–Z</option>
        </select>
      </div>
    </div>

    <div class="shop-layout">
      <aside class="filters">
        <div class="filter-group">
          <h3>Search</h3>
          <form class="search-form" style="display: flex; width: 100%" @submit.prevent="submitSearch">
            <input v-model="searchTerm" type="search" placeholder="Try “linen”…" aria-label="Search products" />
            <button type="submit" aria-label="Search"><Icon name="search" :size="18" /></button>
          </form>
        </div>

        <div class="filter-group">
          <h3>Brand</h3>
          <div class="filter-list">
            <button class="chip" :class="{ active: !activeBrand }" type="button" @click="setFilter('brand', '')">All</button>
            <button
              v-for="brand in brands"
              :key="brand.id"
              class="chip"
              :class="{ active: activeBrand === brand.slug }"
              type="button"
              @click="setFilter('brand', brand.slug)"
            >
              {{ brand.name }}
            </button>
          </div>
        </div>

        <div class="filter-group">
          <h3>Category</h3>
          <div class="filter-list">
            <button class="chip" :class="{ active: !activeCategory }" type="button" @click="setFilter('category', '')">All</button>
            <button
              v-for="category in categories"
              :key="category.id"
              class="chip"
              :class="{ active: activeCategory === category.slug }"
              type="button"
              @click="setFilter('category', category.slug)"
            >
              {{ category.name }}
            </button>
          </div>
        </div>

        <div class="filter-group">
          <h3>Curated</h3>
          <div class="filter-list">
            <button class="chip" :class="{ active: activeFeatured }" type="button" @click="setFilter('featured', activeFeatured ? '' : '1')">
              Featured only
            </button>
          </div>
        </div>
      </aside>

      <section>
        <div v-if="activeBrand || activeCategory || activeFeatured || route.query.search" class="filter-list" style="margin-bottom: 18px">
          <button v-if="activeBrand" class="chip active" type="button" @click="setFilter('brand', '')">Brand: {{ activeBrand }} ×</button>
          <button v-if="activeCategory" class="chip active" type="button" @click="setFilter('category', '')">Category: {{ activeCategory }} ×</button>
          <button v-if="activeFeatured" class="chip active" type="button" @click="setFilter('featured', '')">Featured ×</button>
          <button v-if="route.query.search" class="chip active" type="button" @click="setFilter('search', '')">“{{ route.query.search }}” ×</button>
        </div>

        <div v-if="loading" class="loading-grid">
          <div v-for="n in 6" :key="n" class="skeleton loading-card" />
        </div>

        <div v-else-if="products.length" class="product-grid">
          <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>

        <EmptyState
          v-else
          icon="search"
          title="Nothing in this corner yet."
          text="Try removing a filter or searching for something else."
        >
          <RouterLink to="/shop" class="btn btn-primary">Reset the edit</RouterLink>
        </EmptyState>

        <div v-if="meta.last_page > 1" class="pagination">
          <button type="button" :disabled="meta.current_page <= 1" aria-label="Previous page" @click="setFilter('page', meta.current_page - 1)">
            <Icon name="arrowLeft" :size="16" />
          </button>
          <button
            v-for="page in meta.last_page"
            :key="page"
            type="button"
            :class="{ active: page === meta.current_page }"
            @click="setFilter('page', page)"
          >
            {{ page }}
          </button>
          <button type="button" :disabled="meta.current_page >= meta.last_page" aria-label="Next page" @click="setFilter('page', meta.current_page + 1)">
            <Icon name="arrowRight" :size="16" />
          </button>
        </div>
      </section>
    </div>
  </div>
</template>
