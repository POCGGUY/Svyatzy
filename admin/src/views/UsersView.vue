<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useUsersStore } from '@/stores/users'
import { useAuthStore } from '@/stores/auth'

const usersStore = useUsersStore()
const authStore = useAuthStore()
const error = ref('')
const form = reactive({
  login: '',
  password: '',
  name: '',
  role: 'editor',
})

const roleLabels = {
  admin: 'Администратор',
  editor: 'Редактор',
  user: 'Читатель',
}

onMounted(async () => {
  await usersStore.fetchUsers()
  await usersStore.fetchLogs()
})

function isSelf(user) {
  return Number(user.id) === Number(authStore.user?.id)
}

async function run(action) {
  error.value = ''
  try {
    await action()
    await usersStore.fetchLogs()
  } catch (err) {
    error.value = err.response?.data?.error || 'Операция не выполнена'
  }
}

function onCreate() {
  run(async () => {
    await usersStore.createUser({ ...form })
    form.login = ''
    form.password = ''
    form.name = ''
    form.role = 'editor'
  })
}

function onDelete(user) {
  if (!confirm(`Удалить пользователя ${user.login}?`)) return
  run(() => usersStore.deleteUser(user.id))
}

function formatTime(value) {
  if (!value) return ''
  return String(value).replace('T', ' ').slice(0, 16)
}
</script>

<template>
  <section>
    <h1>Пользователи</h1>
    <p class="lead">Роли и блокировка доступны только администратору. Редактор этот раздел не видит.</p>

    <form class="create" @submit.prevent="onCreate">
      <input v-model="form.login" placeholder="Логин" required />
      <input v-model="form.name" placeholder="Имя" />
      <input v-model="form.password" type="password" placeholder="Пароль" required />
      <select v-model="form.role">
        <option value="admin">Администратор</option>
        <option value="editor">Редактор</option>
        <option value="user">Читатель</option>
      </select>
      <button type="submit">Добавить</button>
    </form>

    <p v-if="usersStore.loading" class="status">Загрузка...</p>
    <p v-if="error || usersStore.error" class="status error">{{ error || usersStore.error }}</p>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Логин</th>
            <th>Имя</th>
            <th>Роль</th>
            <th>Состояние</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="user in usersStore.users" :key="user.id">
            <td>{{ user.login }}</td>
            <td>{{ user.name }}</td>
            <td>
              <select
                :value="user.role"
                :disabled="isSelf(user)"
                @change="run(() => usersStore.setRole(user.id, $event.target.value))"
              >
                <option v-for="(label, role) in roleLabels" :key="role" :value="role">{{ label }}</option>
              </select>
            </td>
            <td>{{ user.is_active ? 'Активен' : 'Заблокирован' }}</td>
            <td class="actions">
              <button
                type="button"
                :disabled="isSelf(user)"
                @click="run(() => usersStore.setActive(user.id, !user.is_active))"
              >
                {{ user.is_active ? 'Блокировать' : 'Разблокировать' }}
              </button>
              <button type="button" class="danger" :disabled="isSelf(user)" @click="onDelete(user)">
                Удалить
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <h2>Журнал действий</h2>
    <ul class="logs">
      <li v-for="item in usersStore.logs" :key="item.id">
        <span>{{ formatTime(item.created_at) }}</span>
        {{ item.user_login }} — {{ item.action }}
        <em v-if="item.detail">{{ item.detail }}</em>
      </li>
    </ul>
  </section>
</template>

<style scoped>
h1,
h2 {
  color: var(--bg-header);
}

h1 {
  font-size: 28px;
  margin-bottom: 8px;
}

h2 {
  margin: 28px 0 12px;
  font-size: 20px;
}

.lead {
  color: var(--text-light);
  margin-bottom: 20px;
}

.create {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 16px;
}

input,
select {
  padding: 10px 12px;
  border: 1px solid var(--border-color);
  border-radius: 8px;
  background: #fff;
}

button {
  padding: 8px 12px;
  border: 0;
  border-radius: 8px;
  background: var(--accent);
  color: #fff;
  cursor: pointer;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.danger {
  background: transparent;
  color: var(--danger);
}

.status.error {
  color: var(--danger);
}

.table-wrap {
  overflow-x: auto;
  background: #fff;
  border: 1px solid var(--border-color);
  border-radius: 10px;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  padding: 12px 14px;
  border-bottom: 1px solid var(--border-color);
  text-align: left;
}

.actions {
  display: flex;
  gap: 8px;
}

.logs {
  margin: 0;
  padding: 0;
  list-style: none;
  background: #fff;
  border: 1px solid var(--border-color);
  border-radius: 10px;
}

.logs li {
  padding: 10px 14px;
  border-bottom: 1px solid var(--border-color);
}

.logs li:last-child {
  border-bottom: 0;
}

.logs span {
  color: var(--text-light);
  margin-right: 8px;
}

.logs em {
  margin-left: 8px;
  color: var(--text-light);
}
</style>
