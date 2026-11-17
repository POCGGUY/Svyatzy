import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('accessToken') || '')
  const user = ref(JSON.parse(localStorage.getItem('user') || 'null'))

  const isAuthenticated = computed(() => Boolean(token.value))
  const isAdmin = computed(() => user.value?.role === 'admin')

  async function login({ login: username, password }) {
    if (!username?.trim() || !password) {
      throw new Error('Введите логин и пароль')
    }

    try {
      const { data } = await api.post('/auth/login', {
        login: username.trim(),
        password,
      })

      token.value = data.token
      user.value = data.user
      localStorage.setItem('accessToken', data.token)
      localStorage.setItem('user', JSON.stringify(data.user))
    } catch (err) {
      const message =
        err.response?.data?.error || err.message || 'Не удалось выполнить вход'
      throw new Error(message)
    }
  }

  async function logout() {
    try {
      if (token.value) {
        await api.post('/auth/logout')
      }
    } catch {
      // Токен уже мог истечь: локальный выход всё равно нужен.
    }
    token.value = ''
    user.value = null
    localStorage.removeItem('accessToken')
    localStorage.removeItem('user')
  }

  return {
    token,
    user,
    isAuthenticated,
    isAdmin,
    login,
    logout,
  }
})
