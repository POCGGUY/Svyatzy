import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useUsersStore = defineStore('users', () => {
  const users = ref([])
  const logs = ref([])
  const loading = ref(false)
  const error = ref(null)

  async function fetchUsers() {
    loading.value = true
    error.value = null
    try {
      const response = await api.get('/users')
      users.value = response.data
    } catch (err) {
      error.value = err.response?.data?.error || 'Не удалось загрузить пользователей'
      users.value = []
    } finally {
      loading.value = false
    }
  }

  async function fetchLogs() {
    const response = await api.get('/logs')
    logs.value = response.data
  }

  async function createUser(payload) {
    const response = await api.post('/users', payload)
    users.value = [...users.value, response.data]
    return response.data
  }

  async function setRole(id, role) {
    const response = await api.put(`/users/${id}/role`, { role })
    replace(response.data)
  }

  async function setActive(id, isActive) {
    const response = await api.put(`/users/${id}/active`, { is_active: isActive })
    replace(response.data)
  }

  async function deleteUser(id) {
    await api.delete(`/users/${id}`)
    users.value = users.value.filter((item) => Number(item.id) !== Number(id))
  }

  function replace(user) {
    users.value = users.value.map((item) =>
      Number(item.id) === Number(user.id) ? user : item,
    )
  }

  return {
    users,
    logs,
    loading,
    error,
    fetchUsers,
    fetchLogs,
    createUser,
    setRole,
    setActive,
    deleteUser,
  }
})
