<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const username = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)
const submitLabel = computed(() => (loading.value ? 'Проверка...' : 'Войти'))

async function onSubmit() {
  error.value = ''
  loading.value = true
  try {
    await authStore.login({ login: username.value, password: password.value })
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/dashboard'
    router.push(redirect)
  } catch (err) {
    error.value = err.message || 'Ошибка входа'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <section class="login-card">
    <h1>СВЯТЦЫ</h1>
    <p class="hint">Вход в административную панель</p>

    <form @submit.prevent="onSubmit">
      <label>
        Логин
        <input v-model="username" type="text" autocomplete="username" placeholder="admin" />
      </label>
      <label>
        Пароль
        <input
          v-model="password"
          type="password"
          autocomplete="current-password"
          placeholder="••••••••"
        />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <button type="submit" :disabled="loading">
        {{ submitLabel }}
      </button>
    </form>

    <p class="note">Администратор: admin / admin12345. Редактор: editor / editor12345.</p>
  </section>
</template>

<style scoped>
.login-card {
  width: 100%;
  max-width: 400px;
  padding: 36px 32px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(43, 38, 36, 0.08);
}

h1 {
  margin: 0;
  font-size: 28px;
  letter-spacing: 3px;
  color: var(--accent);
  text-align: center;
}

.hint {
  margin: 8px 0 28px;
  text-align: center;
  color: var(--text-light);
}

form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 14px;
  color: var(--text-light);
}

input {
  padding: 12px 14px;
  border: 1px solid var(--border-color);
  border-radius: 8px;
  background: #fff;
  color: var(--text-main);
}

input:focus {
  outline: 2px solid rgba(176, 141, 87, 0.35);
  border-color: var(--accent);
}

button {
  margin-top: 8px;
  padding: 12px 16px;
  border: 0;
  border-radius: 8px;
  background: var(--accent);
  color: #fff;
  cursor: pointer;
  font-size: 15px;
}

button:hover:not(:disabled) {
  background: var(--accent-hover);
}

button:disabled {
  opacity: 0.7;
  cursor: wait;
}

.error {
  color: var(--danger);
  font-size: 14px;
  margin: 0;
}

.note {
  margin-top: 20px;
  text-align: center;
  font-size: 13px;
  color: var(--text-light);
}
</style>
