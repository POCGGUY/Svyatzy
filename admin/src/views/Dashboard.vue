<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js'
import api from '@/services/api'

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip)

const stats = ref(null)
const error = ref('')
const categoryCanvas = ref(null)
const viewsCanvas = ref(null)
const charts = []

const cards = () => {
  if (!stats.value) return []
  return [
    { label: 'События', value: stats.value.events },
    { label: 'Лики', value: stats.value.categories },
    { label: 'Пользователи', value: stats.value.users },
    { label: 'Просмотры страниц', value: stats.value.views },
  ]
}

onMounted(async () => {
  try {
    const { data } = await api.get('/stats')
    stats.value = data
    await nextTick()
    charts.push(
      new Chart(categoryCanvas.value, {
        type: 'bar',
        data: {
          labels: data.by_category.map((item) => item.title),
          datasets: [
            {
              label: 'События',
              data: data.by_category.map((item) => item.total),
              backgroundColor: '#b08d57',
            },
          ],
        },
        options: { responsive: true, plugins: { legend: { display: false } } },
      }),
    )
    charts.push(
      new Chart(viewsCanvas.value, {
        type: 'bar',
        data: {
          labels: data.by_day.map((item) => item.day.slice(5)),
          datasets: [
            {
              label: 'Просмотры',
              data: data.by_day.map((item) => item.total),
              backgroundColor: '#6e5432',
            },
          ],
        },
        options: { responsive: true, plugins: { legend: { display: false } } },
      }),
    )
  } catch (err) {
    error.value = err.response?.data?.error || 'Не удалось загрузить статистику'
  }
})

onBeforeUnmount(() => {
  charts.forEach((chart) => chart.destroy())
})
</script>

<template>
  <section>
    <h1>Панель управления</h1>
    <p class="lead">Сводка по календарю, пользователям и посещениям публичных страниц.</p>

    <p v-if="!stats && !error" class="status">Загрузка...</p>
    <p v-else-if="error" class="status error">{{ error }}</p>

    <div v-if="stats" class="cards">
      <article v-for="item in cards()" :key="item.label" class="card">
        <span class="value">{{ item.value }}</span>
        <span class="label">{{ item.label }}</span>
      </article>
    </div>

    <div v-if="stats" class="charts">
      <article class="panel">
        <h2>События по ликам</h2>
        <canvas ref="categoryCanvas"></canvas>
      </article>
      <article class="panel">
        <h2>Просмотры за неделю</h2>
        <canvas ref="viewsCanvas"></canvas>
      </article>
    </div>

    <div v-if="stats" class="panel upcoming">
      <h2>Ближайшие события</h2>
      <ul v-if="stats.upcoming.length">
        <li v-for="item in stats.upcoming" :key="item.id">
          {{ item.event_date }} — {{ item.title }}
        </li>
      </ul>
      <p v-else class="muted">Нет предстоящих событий.</p>
    </div>
  </section>
</template>

<style scoped>
h1 {
  font-size: 28px;
  color: var(--bg-header);
  margin-bottom: 8px;
}

.lead,
.status,
.muted {
  color: var(--text-light);
}

.lead {
  margin-bottom: 24px;
}

.status.error {
  color: var(--danger);
}

.cards,
.charts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin-bottom: 16px;
}

.card,
.panel {
  padding: 20px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 10px;
}

.card {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.value {
  font-size: 28px;
  font-weight: 600;
  color: var(--bg-header);
}

.label,
.panel h2 {
  color: var(--bg-header);
}

.panel h2 {
  margin: 0 0 12px;
  font-size: 18px;
}

.upcoming ul {
  margin: 0;
  padding-left: 18px;
}

.upcoming {
  margin-top: 8px;
}
</style>
