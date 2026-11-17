import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useCategoriesStore = defineStore('categories', () => {
  const categories = ref([])
  const loading = ref(false)
  const error = ref(null)

  async function fetchCategories(force = false) {
    if (!force && categories.value.length > 0) {
      return categories.value
    }
    loading.value = true
    error.value = null
    try {
      const response = await api.get('/categories')
      categories.value = response.data
    } catch (err) {
      error.value = err.response?.data?.error || 'Не удалось загрузить категории'
      categories.value = []
    } finally {
      loading.value = false
    }
    return categories.value
  }

  async function createCategory(payload) {
    const response = await api.post('/categories', payload)
    categories.value = [...categories.value, response.data].sort((a, b) =>
      a.title.localeCompare(b.title, 'ru'),
    )
    return response.data
  }

  async function updateCategory(code, title) {
    const response = await api.put(`/categories/${code}`, { title })
    categories.value = categories.value.map((item) =>
      item.code === code ? response.data : item,
    )
    return response.data
  }

  async function deleteCategory(code) {
    await api.delete(`/categories/${code}`)
    categories.value = categories.value.filter((item) => item.code !== code)
  }

  return {
    categories,
    loading,
    error,
    fetchCategories,
    createCategory,
    updateCategory,
    deleteCategory,
  }
})
