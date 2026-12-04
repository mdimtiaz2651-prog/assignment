<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import api, { apiMessage } from '../api/client'
import AppShell from '../components/AppShell.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'
import Modal from '../components/Modal.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { notify } from '../lib/toast'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

const items = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const page = ref(1)
const researchers = ref([])

const filters = reactive({
  status: '',
  type: '',
  priority: '',
  search: '',
  overdue: false,
})

const showForm = ref(false)
const editing = ref(null)
const form = reactive(emptyForm())
const formError = ref('')
const saving = ref(false)

const showLog = ref(false)
const logItem = ref(null)
const logForm = reactive({ log_date: today(), hours: '', note: '' })
const logError = ref('')
const logging = ref(false)

const showPapers = ref(false)
const paperItem = ref(null)
const allPapers = ref([])
const selectedPapers = ref([])
const papersLoading = ref(false)
const paperError = ref('')
const syncing = ref(false)

let searchTimer = null

const todayString = computed(() => today())
const pageLabel = computed(() => {
  if (!meta.value) return `${items.value.length} item${items.value.length === 1 ? '' : 's'}`
  const from = (meta.value.current_page - 1) * meta.value.per_page + 1
  const to = Math.min(meta.value.current_page * meta.value.per_page, meta.value.total)
  return `${from}–${to} of ${meta.value.total}`
})

function today() {
  return new Date().toISOString().slice(0, 10)
}

function emptyForm() {
  return {
    researcher_id: '',
    title: '',
    description: '',
    type: 'reading',
    status: 'planned',
    priority: 'low',
    due_date: '',
    blocked_reason: '',
  }
}

function prettyDate(value) {
  if (!value) return 'No date'
  return new Date(`${value}T00:00:00`).toLocaleDateString(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

function isPast(value) {
  return Boolean(value) && value < today()
}

function canDelete(item) {
  return auth.isSupervisor || item.created_by === auth.user?.id
}

async function load(pageNumber = page.value) {
  loading.value = true
  error.value = ''
  try {
    const params = { page: pageNumber, per_page: 9 }
    if (filters.status) params.status = filters.status
    if (filters.type) params.type = filters.type
    if (filters.priority) params.priority = filters.priority
    if (filters.search.trim()) params.search = filters.search.trim()
    if (filters.overdue) params.overdue = 1

    const { data } = await api.get('/research-items', { params })
    items.value = data.data
    meta.value = data.meta || null
    page.value = pageNumber
  } catch (exception) {
    error.value = apiMessage(exception, 'Could not load research items.')
  } finally {
    loading.value = false
  }
}

async function loadResearchers() {
  if (!auth.isSupervisor) return
  try {
    const { data } = await api.get('/dashboard')
    researchers.value = (data.data.researchers || []).map((row) => row.researcher)
  } catch {
    researchers.value = []
  }
}

function onSearchInput() {
  window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => load(1), 320)
}

watch(
  () => [filters.status, filters.type, filters.priority, filters.overdue],
  () => load(1),
)

function openCreate() {
  editing.value = null
  Object.assign(form, emptyForm())
  if (auth.isSupervisor && researchers.value.length === 1) {
    form.researcher_id = researchers.value[0].id
  }
  formError.value = ''
  showForm.value = true
}

function openEdit(item) {
  editing.value = item
  Object.assign(form, {
    researcher_id: item.researcher_id,
    title: item.title,
    description: item.description || '',
    type: item.type,
    status: item.status,
    priority: item.priority,
    due_date: item.due_date || '',
    blocked_reason: item.blocked_reason || '',
  })
  formError.value = ''
  showForm.value = true
}

async function saveItem() {
  formError.value = ''

  if (form.status === 'blocked' && !form.blocked_reason.trim()) {
    formError.value = 'A blocked item must explain what is blocking it.'
    return
  }

  const payload = {
    title: form.title.trim(),
    description: form.description.trim() || null,
    type: form.type,
    status: form.status,
    priority: form.priority,
    blocked_reason: form.status === 'blocked' ? form.blocked_reason.trim() : null,
  }

  if (form.due_date) {
    if (isPast(form.due_date)) {
      if (editing.value && editing.value.due_date === form.due_date) {
        // Leave the existing past date untouched rather than failing an
        // unrelated edit; the API rejects newly supplied past dates.
      } else {
        formError.value = 'The due date cannot be in the past.'
        return
      }
    } else {
      payload.due_date = form.due_date
    }
  } else {
    payload.due_date = null
  }

  if (auth.isSupervisor) {
    payload.researcher_id = form.researcher_id
  }

  saving.value = true
  try {
    if (editing.value) {
      await api.put(`/research-items/${editing.value.id}`, payload)
      notify('Research item updated.')
    } else {
      await api.post('/research-items', payload)
      notify('Research item created.')
    }
    showForm.value = false
    await load(editing.value ? page.value : 1)
  } catch (exception) {
    formError.value = apiMessage(exception, 'Could not save the research item.')
  } finally {
    saving.value = false
  }
}

async function deleteItem(item) {
  if (!window.confirm(`Delete “${item.title}”? This cannot be undone.`)) return
  try {
    await api.delete(`/research-items/${item.id}`)
    notify('Research item deleted.')
    if (items.value.length === 1 && page.value > 1) {
      await load(page.value - 1)
    } else {
      await load(page.value)
    }
  } catch (exception) {
    notify(apiMessage(exception, 'Could not delete the item.'), 'error')
  }
}

function openLog(item) {
  logItem.value = item
  logForm.log_date = today()
  logForm.hours = ''
  logForm.note = ''
  logError.value = ''
  showLog.value = true
}

async function saveLog() {
  logError.value = ''
  logging.value = true
  try {
    await api.post(`/research-items/${logItem.value.id}/logs`, {
      log_date: logForm.log_date,
      hours: logForm.hours,
      note: logForm.note.trim() || null,
    })
    notify('Hours logged.')
    showLog.value = false
    await load(page.value)
  } catch (exception) {
    logError.value = apiMessage(exception, 'Could not log the hours.')
  } finally {
    logging.value = false
  }
}

async function openPapers(item) {
  paperItem.value = item
  selectedPapers.value = (item.papers || []).map((paper) => paper.id)
  paperError.value = ''
  showPapers.value = true
  papersLoading.value = true
  try {
    const { data } = await api.get('/papers', { params: { per_page: 100 } })
    allPapers.value = data.data
  } catch (exception) {
    paperError.value = apiMessage(exception, 'Could not load your papers.')
  } finally {
    papersLoading.value = false
  }
}

async function savePapers() {
  paperError.value = ''
  syncing.value = true
  try {
    await api.post(`/research-items/${paperItem.value.id}/papers`, {
      papers: selectedPapers.value,
    })
    notify('Paper attachments updated.')
    showPapers.value = false
    await load(page.value)
  } catch (exception) {
    paperError.value = apiMessage(exception, 'Could not update the paper attachments.')
  } finally {
    syncing.value = false
  }
}

onMounted(async () => {
  await Promise.all([load(1), loadResearchers()])
})
</script>

<template>
  <AppShell>
    <header class="topbar">
      <div>
        <div class="page-kicker"><span class="eyebrow">Research items</span></div>
        <h1 class="page-title">The work itself.</h1>
        <p class="page-sub">
          Reading, experiments and writing. Deadlines, status and the hours attached to each.
        </p>
      </div>
      <div class="topbar-actions">
        <span :class="['role-chip', { supervisor: auth.isSupervisor }]">{{ auth.user?.role }}</span>
        <button class="btn btn-accent" type="button" @click="openCreate">
          <Icon name="plus" :size="16" />
          New item
        </button>
      </div>
    </header>

    <div class="toolbar">
      <input
        v-model="filters.search"
        class="input"
        type="search"
        placeholder="Search title or notes…"
        style="min-width: 240px"
        @input="onSearchInput"
      />
      <select v-model="filters.status" class="select" aria-label="Filter by status">
        <option value="">All statuses</option>
        <option value="planned">Planned</option>
        <option value="in_progress">In progress</option>
        <option value="blocked">Blocked</option>
        <option value="done">Done</option>
      </select>
      <select v-model="filters.type" class="select" aria-label="Filter by type">
        <option value="">All types</option>
        <option value="reading">Reading</option>
        <option value="experiment">Experiment</option>
        <option value="writing">Writing</option>
      </select>
      <select v-model="filters.priority" class="select" aria-label="Filter by priority">
        <option value="">All priorities</option>
        <option value="low">Low</option>
        <option value="medium">Medium</option>
        <option value="high">High</option>
      </select>
      <label class="filter-check">
        <input v-model="filters.overdue" type="checkbox" />
        Overdue only
      </label>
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

    <template v-else>
      <div v-if="items.length" class="item-grid stagger">
        <article
          v-for="item in items"
          :key="item.id"
          :class="['item-card', `priority-${item.priority}`]"
        >
          <div class="item-top">
            <div style="min-width: 0">
              <h3 class="item-title">{{ item.title }}</h3>
              <div v-if="auth.isSupervisor" class="item-researcher" style="margin-top: 7px">
                <span class="avatar-xs">
                  {{ (item.researcher?.name || '?').split(' ').map((part) => part[0]).slice(0, 2).join('') }}
                </span>
                {{ item.researcher?.name }}
              </div>
            </div>
            <div class="item-badges">
              <StatusBadge :value="item.status" />
              <StatusBadge :value="item.priority" />
            </div>
          </div>

          <div class="item-badges">
            <span class="badge badge-outline">{{ item.type }}</span>
            <span v-if="item.is_overdue" class="badge badge-blocked">overdue</span>
          </div>

          <p v-if="item.description" class="item-desc">{{ item.description }}</p>

          <div class="item-summary">
            <div>Due<strong :style="{ color: item.is_overdue ? 'var(--red)' : undefined }">{{ prettyDate(item.due_date) }}</strong></div>
            <div>Hours logged<strong>{{ item.hours_logged ?? 0 }}</strong></div>
            <div>Papers<strong>{{ item.papers?.length || 0 }}</strong></div>
            <div>Progress logs<strong>{{ item.progress_logs_count ?? 0 }}</strong></div>
          </div>

          <div v-if="item.status === 'blocked' && item.blocked_reason" class="form-error" style="font-size: 12px">
            <strong>Blocked:</strong> {{ item.blocked_reason }}
          </div>

          <div class="item-actions">
            <button class="btn btn-ghost btn-sm" type="button" @click="openEdit(item)">
              <Icon name="edit" :size="14" /> Edit
            </button>
            <button
              v-if="auth.isResearcher"
              class="btn btn-ghost btn-sm"
              type="button"
              @click="openLog(item)"
            >
              <Icon name="clock" :size="14" /> Log hours
            </button>
            <button class="btn btn-ghost btn-sm" type="button" @click="openPapers(item)">
              <Icon name="clip" :size="14" /> Papers
            </button>
            <button
              v-if="canDelete(item)"
              class="btn btn-danger btn-sm"
              type="button"
              @click="deleteItem(item)"
            >
              <Icon name="trash" :size="14" /> Delete
            </button>
          </div>
        </article>
      </div>

      <EmptyState
        v-else
        mark="⌁"
        title="No research items match"
        text="Adjust the filters, or add the first item to the board."
      >
        <button class="btn btn-accent btn-sm" type="button" @click="openCreate">
          <Icon name="plus" :size="14" /> New item
        </button>
      </EmptyState>

      <div v-if="meta && meta.last_page > 1" class="pager">
        <span>{{ pageLabel }}</span>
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
    </template>

    <Modal
      v-if="showForm"
      :title="editing ? 'Edit research item' : 'New research item'"
      width="680px"
      @close="showForm = false"
    >
      <template #subtitle>
        <p class="panel-sub">
          {{ editing ? 'Update the item; ownership rules still apply.' : 'Give the work a shape and a deadline.' }}
        </p>
      </template>

      <form id="item-form" class="form-grid" @submit.prevent="saveItem">
        <div v-if="auth.isSupervisor" class="field span-2">
          <label for="item-researcher">Researcher</label>
          <select id="item-researcher" v-model="form.researcher_id" class="select" required>
            <option value="" disabled>Select one of your researchers</option>
            <option v-for="researcher in researchers" :key="researcher.id" :value="researcher.id">
              {{ researcher.name }} — {{ researcher.email }}
            </option>
          </select>
        </div>

        <div class="field span-2">
          <label for="item-title">Title</label>
          <input id="item-title" v-model="form.title" class="input" required maxlength="255" />
        </div>

        <div class="field span-2">
          <label for="item-description">Description</label>
          <textarea id="item-description" v-model="form.description" class="textarea" maxlength="5000" />
        </div>

        <div class="field">
          <label for="item-type">Type</label>
          <select id="item-type" v-model="form.type" class="select">
            <option value="reading">Reading</option>
            <option value="experiment">Experiment</option>
            <option value="writing">Writing</option>
          </select>
        </div>

        <div class="field">
          <label for="item-status">Status</label>
          <select id="item-status" v-model="form.status" class="select">
            <option value="planned">Planned</option>
            <option value="in_progress">In progress</option>
            <option value="blocked">Blocked</option>
            <option value="done">Done</option>
          </select>
        </div>

        <div class="field">
          <label for="item-priority">Priority</label>
          <select id="item-priority" v-model="form.priority" class="select">
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
          </select>
        </div>

        <div class="field">
          <label for="item-due">Due date</label>
          <input
            id="item-due"
            v-model="form.due_date"
            class="input"
            type="date"
            :min="todayString"
          />
          <span v-if="form.due_date && isPast(form.due_date)" class="form-hint">
            Existing past date — leave it to keep it unchanged.
          </span>
        </div>

        <div v-if="form.status === 'blocked'" class="field span-2">
          <label for="item-blocked">Blocked reason</label>
          <textarea
            id="item-blocked"
            v-model="form.blocked_reason"
            class="textarea"
            placeholder="What is blocking this item?"
            required
          />
        </div>

        <div v-if="formError" class="form-error span-2">{{ formError }}</div>
      </form>

      <template #footer>
        <button class="btn btn-ghost" type="button" @click="showForm = false">Cancel</button>
        <button class="btn btn-primary" type="submit" form="item-form" :disabled="saving">
          <span v-if="saving" class="spinner" />
          {{ saving ? 'Saving…' : editing ? 'Save changes' : 'Create item' }}
        </button>
      </template>
    </Modal>

    <Modal v-if="showLog" title="Log progress" width="480px" @close="showLog = false">
      <template #subtitle>
        <p class="panel-sub">{{ logItem?.title }}</p>
      </template>

      <form id="log-form" class="form-grid" @submit.prevent="saveLog">
        <div class="field">
          <label for="log-date">Date</label>
          <input id="log-date" v-model="logForm.log_date" class="input" type="date" :max="todayString" required />
        </div>
        <div class="field">
          <label for="log-hours">Hours</label>
          <input
            id="log-hours"
            v-model="logForm.hours"
            class="input"
            type="number"
            step="0.01"
            min="0.01"
            max="24"
            required
          />
        </div>
        <div class="field span-2">
          <label for="log-note">Note</label>
          <textarea id="log-note" v-model="logForm.note" class="textarea" maxlength="2000" />
        </div>
        <div v-if="logError" class="form-error span-2">{{ logError }}</div>
      </form>

      <template #footer>
        <button class="btn btn-ghost" type="button" @click="showLog = false">Cancel</button>
        <button class="btn btn-primary" type="submit" form="log-form" :disabled="logging">
          <span v-if="logging" class="spinner" />
          {{ logging ? 'Logging…' : 'Log hours' }}
        </button>
      </template>
    </Modal>

    <Modal v-if="showPapers" title="Attach papers" width="620px" @close="showPapers = false">
      <template #subtitle>
        <p class="panel-sub">{{ paperItem?.title }} · only papers you added can be attached.</p>
      </template>

      <div v-if="papersLoading" class="loading-block"><span class="spinner" /></div>
      <div v-else-if="paperError" class="form-error">{{ paperError }}</div>
      <div v-else-if="allPapers.length" class="paper-picker">
        <label v-for="paper in allPapers" :key="paper.id" class="checkbox-row">
          <input v-model="selectedPapers" type="checkbox" :value="paper.id" />
          <span>
            <strong style="display: block; font-size: 13px">{{ paper.title }}</strong>
            <span class="tiny muted">{{ paper.authors }} · {{ paper.year }} · {{ paper.venue }}</span>
          </span>
        </label>
      </div>
      <EmptyState
        v-else
        title="No papers yet"
        text="Add a paper first, then attach it to this item."
      />

      <template #footer>
        <button class="btn btn-ghost" type="button" @click="showPapers = false">Cancel</button>
        <button class="btn btn-primary" type="button" :disabled="syncing" @click="savePapers">
          <span v-if="syncing" class="spinner" />
          {{ syncing ? 'Syncing…' : 'Sync papers' }}
        </button>
      </template>
    </Modal>
  </AppShell>
</template>
