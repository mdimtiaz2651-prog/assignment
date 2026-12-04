<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import api, { apiMessage } from '../api/client'
import AppShell from '../components/AppShell.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'
import Modal from '../components/Modal.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { notify } from '../lib/toast'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

const papers = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const page = ref(1)

const filters = reactive({ reading_status: '', search: '' })

const currentYear = new Date().getFullYear()

const showForm = ref(false)
const editing = ref(null)
const form = reactive(emptyForm())
const formError = ref('')
const saving = ref(false)

let searchTimer = null

function emptyForm() {
  return {
    title: '',
    authors: '',
    year: currentYear,
    venue: '',
    doi: '',
    url: '',
    reading_status: 'to_read',
  }
}

async function load(pageNumber = page.value) {
  loading.value = true
  error.value = ''
  try {
    const params = { page: pageNumber, per_page: 12 }
    if (filters.reading_status) params.reading_status = filters.reading_status
    if (filters.search.trim()) params.search = filters.search.trim()

    const { data } = await api.get('/papers', { params })
    papers.value = data.data
    meta.value = data.meta || null
    page.value = pageNumber
  } catch (exception) {
    error.value = apiMessage(exception, 'Could not load papers.')
  } finally {
    loading.value = false
  }
}

function onSearchInput() {
  window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => load(1), 320)
}

watch(() => filters.reading_status, () => load(1))

function openCreate() {
  editing.value = null
  Object.assign(form, emptyForm())
  formError.value = ''
  showForm.value = true
}

function openEdit(paper) {
  editing.value = paper
  Object.assign(form, {
    title: paper.title,
    authors: paper.authors,
    year: paper.year,
    venue: paper.venue,
    doi: paper.doi || '',
    url: paper.url || '',
    reading_status: paper.reading_status,
  })
  formError.value = ''
  showForm.value = true
}

async function savePaper() {
  formError.value = ''
  saving.value = true

  const payload = {
    title: form.title.trim(),
    authors: form.authors.trim(),
    year: Number(form.year),
    venue: form.venue.trim(),
    doi: form.doi.trim() || null,
    url: form.url.trim() || null,
    reading_status: form.reading_status,
  }

  try {
    if (editing.value) {
      await api.put(`/papers/${editing.value.id}`, payload)
      notify('Paper updated.')
    } else {
      await api.post('/papers', payload)
      notify('Paper added.')
    }
    showForm.value = false
    await load(editing.value ? page.value : 1)
  } catch (exception) {
    formError.value = apiMessage(exception, 'Could not save the paper.')
  } finally {
    saving.value = false
  }
}

onMounted(() => load(1))
</script>

<template>
  <AppShell>
    <header class="topbar">
      <div>
        <div class="page-kicker"><span class="eyebrow">Reading library</span></div>
        <h1 class="page-title">Papers worth keeping.</h1>
        <p class="page-sub">
          A shared bibliography. Attach the same paper to as many research items as it supports.
        </p>
      </div>
      <div class="topbar-actions">
        <span :class="['role-chip', { supervisor: auth.isSupervisor }]">{{ auth.user?.role }}</span>
        <button class="btn btn-accent" type="button" @click="openCreate">
          <Icon name="plus" :size="16" />
          Add paper
        </button>
      </div>
    </header>

    <div class="toolbar">
      <input
        v-model="filters.search"
        class="input"
        type="search"
        placeholder="Search title, authors or venue…"
        style="min-width: 280px"
        @input="onSearchInput"
      />
      <select v-model="filters.reading_status" class="select" aria-label="Filter by reading status">
        <option value="">All reading statuses</option>
        <option value="to_read">To read</option>
        <option value="reading">Reading</option>
        <option value="read">Read</option>
      </select>
      <div class="toolbar-spacer" />
      <button class="btn btn-ghost btn-sm" type="button" :disabled="loading" @click="load(page)">
        Refresh
      </button>
    </div>

    <div v-if="loading" class="loading-block"><span class="spinner" /></div>

    <div v-else-if="error" class="panel panel-pad">
      <div class="form-error">{{ error }}</div>
      <button class="btn btn-ghost" style="margin-top: 14px" type="button" @click="load(page)">Try again</button>
    </div>

    <section v-else-if="papers.length" class="panel reveal">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Paper</th>
              <th>Year</th>
              <th>Venue</th>
              <th>DOI</th>
              <th>Reading</th>
              <th>Items</th>
              <th />
            </tr>
          </thead>
          <tbody>
            <tr v-for="paper in papers" :key="paper.id">
              <td>
                <div class="cell-name">{{ paper.title }}</div>
                <div class="cell-sub">{{ paper.authors }}</div>
              </td>
              <td class="count-cell">{{ paper.year }}</td>
              <td>{{ paper.venue }}</td>
              <td class="mono" style="font-size: 11px">
                <a v-if="paper.doi" :href="paper.doi.startsWith('http') ? paper.doi : `https://doi.org/${paper.doi}`" target="_blank" rel="noreferrer">
                  {{ paper.doi }}
                </a>
                <span v-else class="muted">—</span>
              </td>
              <td><StatusBadge :value="paper.reading_status" /></td>
              <td class="count-cell">
                <span class="count-pill">{{ paper.research_items_count ?? 0 }}</span>
              </td>
              <td style="text-align: right">
                <button class="btn btn-ghost btn-sm" type="button" @click="openEdit(paper)">
                  <Icon name="edit" :size="14" /> Edit
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta && meta.last_page > 1" class="pager" style="padding: 0 18px 16px">
        <span>{{ meta.total }} papers</span>
        <div class="pager-buttons">
          <button
            class="btn btn-ghost btn-sm"
            type="button"
            :disabled="meta.current_page <= 1 || loading"
            @click="load(meta.current_page - 1)"
          >
            Previous
          </button>
          <button
            class="btn btn-ghost btn-sm"
            type="button"
            :disabled="meta.current_page >= meta.last_page || loading"
            @click="load(meta.current_page + 1)"
          >
            Next
          </button>
        </div>
      </div>
    </section>

    <EmptyState
      v-else
      mark="▤"
      title="No papers in your library"
      text="Add the first paper and attach it to the work it supports."
    >
      <button class="btn btn-accent btn-sm" type="button" @click="openCreate">
        <Icon name="plus" :size="14" /> Add paper
      </button>
    </EmptyState>

    <Modal
      v-if="showForm"
      :title="editing ? 'Edit paper' : 'Add a paper'"
      width="660px"
      @close="showForm = false"
    >
      <template #subtitle>
        <p class="panel-sub">Bibliographic details and where it sits in your reading.</p>
      </template>

      <form id="paper-form" class="form-grid" @submit.prevent="savePaper">
        <div class="field span-2">
          <label for="paper-title">Title</label>
          <input id="paper-title" v-model="form.title" class="input" required maxlength="255" />
        </div>
        <div class="field span-2">
          <label for="paper-authors">Authors</label>
          <input id="paper-authors" v-model="form.authors" class="input" required maxlength="255" />
        </div>
        <div class="field">
          <label for="paper-year">Year</label>
          <input id="paper-year" v-model="form.year" class="input" type="number" min="1900" :max="currentYear + 1" required />
        </div>
        <div class="field">
          <label for="paper-venue">Venue</label>
          <input id="paper-venue" v-model="form.venue" class="input" required maxlength="255" />
        </div>
        <div class="field">
          <label for="paper-doi">DOI</label>
          <input id="paper-doi" v-model="form.doi" class="input" maxlength="255" placeholder="10.1000/xyz123" />
        </div>
        <div class="field">
          <label for="paper-reading">Reading status</label>
          <select id="paper-reading" v-model="form.reading_status" class="select">
            <option value="to_read">To read</option>
            <option value="reading">Reading</option>
            <option value="read">Read</option>
          </select>
        </div>
        <div class="field span-2">
          <label for="paper-url">URL</label>
          <input id="paper-url" v-model="form.url" class="input" type="url" maxlength="2048" placeholder="https://…" />
        </div>
        <div v-if="formError" class="form-error span-2">{{ formError }}</div>
      </form>

      <template #footer>
        <button class="btn btn-ghost" type="button" @click="showForm = false">Cancel</button>
        <button class="btn btn-primary" type="submit" form="paper-form" :disabled="saving">
          <span v-if="saving" class="spinner" />
          {{ saving ? 'Saving…' : editing ? 'Save changes' : 'Add paper' }}
        </button>
      </template>
    </Modal>
  </AppShell>
</template>
