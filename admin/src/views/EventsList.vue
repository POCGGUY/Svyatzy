<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useEventsStore } from '@/stores/events'
import { useCategoriesStore } from '@/stores/categories'

const eventsStore = useEventsStore()
const categoriesStore = useCategoriesStore()
const deletingId = ref(null)
const q = ref('')
const category = ref('')
const sort = ref('event_date')
const dir = ref('asc')
const page = ref(1)

const pages = computed(() => Math.max(1, Math.ceil(eventsStore.total / eventsStore.perPage)))

onMounted(async () => {
  await categoriesStore.fetchCategories()
  await load()
})

function categoryLabel(code) {
  return categoriesStore.categories.find((item) => item.code === code)?.title || code || '—'
}

async function load() {
  await eventsStore.fetchEvents({
    page: page.value,
    q: q.value.trim(),
    category: category.value,
    sort: sort.value,
    dir: dir.value,
  })
}

async function applyFilters() {
  page.value = 1
  await load()
}

async function changeSort(column) {
  if (sort.value === column) {
    dir.value = dir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sort.value = column
    dir.value = 'asc'
  }
  page.value = 1
  await load()
}

async function goTo(next) {
  page.value = Math.min(pages.value, Math.max(1, next))
  await load()
}

async function onDelete(event) {
  if (!confirm(`Удалить событие «${event.title}»?`)) return
  deletingId.value = event.id
  try {
    await eventsStore.deleteEvent(event.id)
    if (eventsStore.events.length === 0 && page.value > 1) {
      page.value -= 1
    }
    await load()
  } catch (err) {
    alert(err.response?.data?.error || 'Не удалось удалить событие')
  } finally {
    deletingId.value = null
  }
}

function mark(column) {
  if (sort.value !== column) return ''
  return dir.value === 'asc' ? ' ↑' : ' ↓'
}
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1>События</h1>
        <p class="lead">Список записей календаря святцев</p>
      </div>
      <RouterLink class="btn" to="/events/create">+ Добавить</RouterLink>
    </div>

    <form class="filters" @submit.prevent="applyFilters">
      <input v-model="q" type="search" placeholder="Название или описание" />
      <select v-model="category">
        <option value="">Все лики</option>
        <option v-for="item in categoriesStore.categories" :key="item.code" :value="item.code">
          {{ item.title }}
        </option>
      </select>
      <button type="submit">Найти</button>
    </form>

    <p v-if="eventsStore.loading" class="status">Загрузка...</p>
    <p v-else-if="eventsStore.error" class="status error">{{ eventsStore.error }}</p>

    <div v-else class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><button type="button" class="sort" @click="changeSort('event_date')">Дата{{ mark('event_date') }}</button></th>
            <th><button type="button" class="sort" @click="changeSort('title')">Название{{ mark('title') }}</button></th>
            <th>Лик</th>
            <th><button type="button" class="sort" @click="changeSort('views_count')">Просмотры{{ mark('views_count') }}</button></th>
            <th>Действия</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="eventsStore.events.length === 0">
            <td colspan="5" class="empty">Событий не найдено</td>
          </tr>
          <tr v-for="event in eventsStore.events" :key="event.id">
            <td>{{ event.event_date }}</td>
            <td>{{ event.title }}</td>
            <td>{{ categoryLabel(event.category) }}</td>
            <td>{{ event.views_count ?? 0 }}</td>
            <td class="actions">
              <RouterLink :to="`/events/${event.id}/edit`">Изменить</RouterLink>
              <button
                type="button"
                class="link-danger"
                :disabled="deletingId === event.id"
                @click="onDelete(event)"
              >
                {{ deletingId === event.id ? 'Удаление...' : 'Удалить' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="!eventsStore.loading" class="pager">
      <button type="button" :disabled="page <= 1" @click="goTo(page - 1)">Назад</button>
      <span>Страница {{ page }} из {{ pages }} (всего {{ eventsStore.total }})</span>
      <button type="button" :disabled="page >= pages" @click="goTo(page + 1)">Далее</button>
    </div>
  </section>
</template>

<style scoped>
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 24px;
}

h1 {
  font-size: 28px;
  color: var(--bg-header);
}

.lead {
  color: var(--text-light);
  margin-top: 4px;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 16px;
}

.filters input,
.filters select,
.filters button,
.pager button {
  padding: 10px 12px;
  border: 1px solid var(--border-color);
  border-radius: 8px;
  background: #fff;
  color: var(--text-main);
}

.filters button,
.pager button {
  background: var(--accent);
  color: #fff;
  border: 0;
  cursor: pointer;
}

.filters button:hover,
.pager button:hover:not(:disabled) {
  background: var(--accent-hover);
}

.btn {
  display: inline-block;
  padding: 10px 16px;
  border-radius: 8px;
  background: var(--accent);
  color: #fff;
  text-decoration: none;
  white-space: nowrap;
}

.btn:hover {
  background: var(--accent-hover);
}

.status {
  color: var(--text-light);
  margin-bottom: 16px;
}

.status.error {
  color: var(--danger);
}

.table-wrap {
  overflow-x: auto;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 10px;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  padding: 14px 16px;
  text-align: left;
  border-bottom: 1px solid var(--border-color);
}

th {
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--text-light);
  background: rgba(43, 38, 36, 0.03);
}

.sort {
  border: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  letter-spacing: inherit;
  text-transform: inherit;
  cursor: pointer;
  padding: 0;
}

.empty {
  color: var(--text-light);
  text-align: center;
}

.actions {
  display: flex;
  gap: 12px;
  align-items: center;
}

a {
  color: var(--accent);
  text-decoration: none;
}

a:hover {
  text-decoration: underline;
}

.link-danger {
  border: 0;
  background: transparent;
  color: var(--danger);
  cursor: pointer;
  padding: 0;
  font: inherit;
}

.link-danger:disabled {
  opacity: 0.6;
  cursor: wait;
}

.pager {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 16px;
}

.pager button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
</style>
