<script setup>
import { computed, onMounted, ref } from 'vue'
import { apiMessage } from '../api/client'
import api from '../api/client'
import AppShell from '../components/AppShell.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const loading = ref(true)
const error = ref('')
const dashboard = ref(null)

const statusOrder = ['planned', 'in_progress', 'blocked', 'done']

const readingTotal = computed(() => {
  const totals = dashboard.value?.reading_list_totals || {}
  return Object.values(totals).reduce((sum, value) => sum + Number(value || 0), 0)
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/dashboard')
    dashboard.value = data.data
  } catch (exception) {
    error.value = apiMessage(exception, 'Could not load the dashboard.')
  } finally {
    loading.value = false
  }
}

function prettyDate(value) {
  if (!value) return '—'
  const date = new Date(`${value}T00:00:00`)
  return date.toLocaleDateString(undefined, { day: '2-digit', month: 'short' })
}

function prettyDateTime(value) {
  if (!value) return 'Never'
  return new Date(value).toLocaleDateString(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

onMounted(load)
</script>

<template>
  <AppShell>
    <header class="topbar">
      <div>
        <div class="page-kicker">
          <span class="eyebrow">Overview</span>
        </div>
        <h1 class="page-title">
          {{ auth.isSupervisor ? 'The lab, at a glance.' : 'Your week, in focus.' }}
        </h1>
        <p class="page-sub">
          {{
            auth.isSupervisor
              ? 'One row per researcher you supervise. Counts, overdue work and the last time they logged hours.'
              : 'Your status mix, the hours you have logged, the deadlines closest to you and the reading list.'
          }}
        </p>
      </div>
      <div class="topbar-actions">
        <span :class="['role-chip', { supervisor: auth.isSupervisor }]">{{ auth.user?.role }}</span>
        <button class="btn btn-ghost btn-sm" type="button" :disabled="loading" @click="load">
          <Icon name="chart" :size="15" />
          Refresh
        </button>
        <router-link class="btn btn-accent btn-sm" to="/research-items">
          <Icon name="plus" :size="15" />
          New item
        </router-link>
      </div>
    </header>

    <div v-if="loading" class="loading-block">
      <span class="spinner" />
    </div>

    <div v-else-if="error" class="panel panel-pad">
      <div class="form-error">{{ error }}</div>
      <button class="btn btn-ghost" style="margin-top: 14px" type="button" @click="load">Try again</button>
    </div>

    <template v-else-if="dashboard && dashboard.role === 'researcher'">
      <section class="stat-grid stagger">
        <article
          v-for="status in statusOrder"
          :key="status"
          class="stat-card"
          :style="{ '--accent': status === 'blocked' ? 'var(--red)' : status === 'done' ? 'var(--teal)' : status === 'in_progress' ? 'var(--amber)' : 'var(--line-strong)' }"
        >
          <div class="stat-label">{{ status.replace('_', ' ') }}</div>
          <div class="stat-value">{{ dashboard.status_counts[status] }}</div>
          <div class="stat-note">research items</div>
        </article>
      </section>

      <section class="stat-grid" style="margin-top: 18px; grid-template-columns: repeat(3, minmax(0, 1fr))">
        <article class="stat-card" style="--accent: var(--teal)">
          <div class="stat-label">Hours · last 7 days</div>
          <div class="stat-value">{{ dashboard.hours_last_seven_days }}</div>
          <div class="stat-note">logged by you</div>
        </article>
        <article class="stat-card" style="--accent: var(--red)">
          <div class="stat-label">Overdue</div>
          <div class="stat-value">{{ dashboard.overdue_count }}</div>
          <div class="stat-note">past due and not done</div>
        </article>
        <article class="stat-card" style="--accent: var(--amber)">
          <div class="stat-label">Reading list</div>
          <div class="stat-value">{{ readingTotal }}</div>
          <div class="stat-note">
            {{ dashboard.reading_list_totals.to_read }} to read ·
            {{ dashboard.reading_list_totals.reading }} reading
          </div>
        </article>
      </section>

      <section class="split section">
        <div class="panel">
          <div class="panel-head">
            <div>
              <h2 class="panel-title">Next deadlines</h2>
              <p class="panel-sub">The three nearest items that are not done.</p>
            </div>
            <router-link class="link-btn" to="/research-items">All items</router-link>
          </div>
          <div v-if="dashboard.next_deadlines.length" class="panel-pad" style="padding-top: 8px; padding-bottom: 8px">
            <div v-for="item in dashboard.next_deadlines" :key="item.id" class="deadline-row">
              <div class="deadline-date">{{ prettyDate(item.due_date) }}</div>
              <div class="deadline-title">{{ item.title }}</div>
              <StatusBadge :value="item.status" />
            </div>
          </div>
          <EmptyState v-else title="No upcoming deadlines" text="Add a due date to see it here." />
        </div>

        <div class="panel">
          <div class="panel-head">
            <div>
              <h2 class="panel-title">Reading list</h2>
              <p class="panel-sub">Papers you added, by reading status.</p>
            </div>
            <router-link class="link-btn" to="/reading-list">Open</router-link>
          </div>
          <div class="panel-pad stack">
            <div
              v-for="status in ['to_read', 'reading', 'read']"
              :key="status"
              class="between"
            >
              <StatusBadge :value="status" />
              <span class="hours-figure" style="font-size: 24px">
                {{ dashboard.reading_list_totals[status] }}
              </span>
            </div>
          </div>
        </div>
      </section>
    </template>

    <template v-else-if="dashboard">
      <section class="panel reveal">
        <div class="panel-head">
          <div>
            <h2 class="panel-title">Supervised researchers</h2>
            <p class="panel-sub">
              {{ dashboard.researchers.length }} researcher{{ dashboard.researchers.length === 1 ? '' : 's' }}
              · only your own students are visible.
            </p>
          </div>
        </div>

        <div v-if="dashboard.researchers.length" class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Researcher</th>
                <th>Planned</th>
                <th>In progress</th>
                <th>Blocked</th>
                <th>Done</th>
                <th>Overdue</th>
                <th>Hours · 7d</th>
                <th>Last log</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in dashboard.researchers" :key="row.researcher.id">
                <td>
                  <div class="row">
                    <span class="avatar-xs">
                      {{ row.researcher.name.split(' ').map((part) => part[0]).slice(0, 2).join('') }}
                    </span>
                    <div>
                      <div class="cell-name">{{ row.researcher.name }}</div>
                      <div class="cell-sub">{{ row.researcher.email }}</div>
                    </div>
                  </div>
                </td>
                <td class="count-cell"><span class="count-pill">{{ row.status_counts.planned }}</span></td>
                <td class="count-cell"><span class="count-pill">{{ row.status_counts.in_progress }}</span></td>
                <td class="count-cell"><span class="count-pill">{{ row.status_counts.blocked }}</span></td>
                <td class="count-cell"><span class="count-pill">{{ row.status_counts.done }}</span></td>
                <td class="count-cell">
                  <span :class="['count-pill', { 'overdue-pill': row.overdue_count > 0 }]">
                    {{ row.overdue_count }}
                  </span>
                </td>
                <td class="count-cell">{{ row.hours_last_seven_days }}</td>
                <td class="cell-sub">{{ prettyDateTime(row.last_progress_log_date) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <EmptyState
          v-else
          title="No researchers assigned"
          text="When a researcher is linked to your account, they will appear here."
        />
      </section>
    </template>
  </AppShell>
</template>
