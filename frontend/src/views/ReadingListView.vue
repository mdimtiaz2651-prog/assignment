<script setup>
import { computed, onMounted, ref } from 'vue'
import api, { apiMessage } from '../api/client'
import AppShell from '../components/AppShell.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { notify } from '../lib/toast'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const loading = ref(true)
const error = ref('')
const list = ref(null)
const moving = ref(null)

const columns = [
  { key: 'to_read', title: 'To read', note: 'Queued' },
  { key: 'reading', title: 'Reading', note: 'In progress' },
  { key: 'read', title: 'Read', note: 'Finished' },
]

const total = computed(() => list.value?.totals?.all ?? 0)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/reading-list')
    list.value = data.data
  } catch (exception) {
    error.value = apiMessage(exception, 'Could not load the reading list.')
  } finally {
    loading.value = false
  }
}

async function move(paper, status) {
  if (paper.reading_status === status) return
  moving.value = paper.id
  try {
    await api.put(`/papers/${paper.id}`, { reading_status: status })
    notify(`Moved to ${status.replace('_', ' ')}.`)
    await load()
  } catch (exception) {
    notify(apiMessage(exception, 'Could not move the paper.'), 'error')
  } finally {
    moving.value = null
  }
}

onMounted(load)
</script>

<template>
  <AppShell>
    <header class="topbar">
      <div>
        <div class="page-kicker"><span class="eyebrow">Reading list</span></div>
        <h1 class="page-title">The reading queue.</h1>
        <p class="page-sub">
          Papers grouped by reading status. Move a paper as your attention shifts.
        </p>
      </div>
      <div class="topbar-actions">
        <span :class="['role-chip', { supervisor: auth.isSupervisor }]">{{ auth.user?.role }}</span>
        <span class="badge badge-outline">{{ total }} papers</span>
        <router-link class="btn btn-accent btn-sm" to="/papers">
          <Icon name="plus" :size="15" /> Add paper
        </router-link>
      </div>
    </header>

    <div v-if="loading" class="loading-block"><span class="spinner" /></div>

    <div v-else-if="error" class="panel panel-pad">
      <div class="form-error">{{ error }}</div>
      <button class="btn btn-ghost" style="margin-top: 14px" type="button" @click="load">Try again</button>
    </div>

    <template v-else-if="list">
      <section class="kanban stagger">
        <div v-for="column in columns" :key="column.key" class="kanban-col">
          <div class="kanban-head">
            <div>
              <div class="kanban-title">{{ column.title }}</div>
              <div class="tiny muted">{{ column.note }}</div>
            </div>
            <span class="count-pill">{{ list.totals[column.key] }}</span>
          </div>

          <div v-if="list[column.key]?.length" class="kanban-list">
            <article v-for="paper in list[column.key]" :key="paper.id" class="paper-card">
              <div class="paper-title">{{ paper.title }}</div>
              <div class="paper-meta">{{ paper.authors }}</div>
              <div class="paper-meta">{{ paper.year }} · {{ paper.venue }}</div>
              <div class="paper-foot">
                <span>{{ paper.research_items_count }} item{{ paper.research_items_count === 1 ? '' : 's' }}</span>
                <a
                  v-if="paper.doi"
                  :href="paper.doi.startsWith('http') ? paper.doi : `https://doi.org/${paper.doi}`"
                  target="_blank"
                  rel="noreferrer"
                >
                  DOI
                </a>
              </div>
              <div class="row" style="margin-top: 10px; gap: 6px">
                <button
                  v-for="target in columns.filter((entry) => entry.key !== column.key)"
                  :key="target.key"
                  class="btn btn-ghost btn-sm"
                  type="button"
                  :disabled="moving === paper.id"
                  @click="move(paper, target.key)"
                >
                  <Icon name="arrow-right" :size="12" /> {{ target.title }}
                </button>
              </div>
            </article>
          </div>

          <EmptyState
            v-else
            :mark="column.key === 'read' ? '✓' : '·'"
            :title="`Nothing ${column.note.toLowerCase()}`"
            text="Papers you move here will appear in this column."
          />
        </div>
      </section>
    </template>
  </AppShell>
</template>
