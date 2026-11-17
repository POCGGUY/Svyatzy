import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useEventsStore = defineStore('events', () => {
  const events = ref([])
  const total = ref(0)
  const perPage = ref(8)
  const loading = ref(false)
  const error = ref(null)

  async function fetchEvents(params = {}) {
    loading.value = true
    error.value = null
    try {
      const response = await api.get('/events', {
        params: { per_page: perPage.value, ...params },
      })
      events.value = response.data.items || []
      total.value = response.data.total || 0
    } catch (err) {
      error.value = err.response?.data?.error || 'Не удалось загрузить события'
      events.value = []
      total.value = 0
    } finally {
      loading.value = false
    }
  }

  async function fetchEvent(id) {
    const response = await api.get(`/events/${id}`)
    return response.data
  }

  async function createEvent(event) {
    const response = await api.post('/events', event)
    return response.data
  }

  async function updateEvent(id, event) {
    const response = await api.put(`/events/${id}`, event)
    return response.data
  }

  async function deleteEvent(id) {
    await api.delete(`/events/${id}`)
    events.value = events.value.filter((item) => Number(item.id) !== Number(id))
    total.value = Math.max(0, total.value - 1)
  }

  return {
    events,
    total,
    perPage,
    loading,
    error,
    fetchEvents,
    fetchEvent,
    createEvent,
    updateEvent,
    deleteEvent,
  }
})
