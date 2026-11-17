<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useCategoriesStore } from '@/stores/categories'

const categoriesStore = useCategoriesStore()
const form = reactive({ code: '', title: '' })
const editing = ref('')
const draftTitle = ref('')
const error = ref('')

onMounted(() => {
  categoriesStore.fetchCategories()
})

async function onCreate() {
  error.value = ''
  try {
    await categoriesStore.createCategory({
      code: form.code.trim().toLowerCase(),
      title: form.title.trim(),
    })
    form.code = ''
    form.title = ''
  } catch (err) {
    error.value = err.response?.data?.error || 'Не удалось добавить лик'
  }
}

function startEdit(item) {
  editing.value = item.code
  draftTitle.value = item.title
}

async function saveEdit(code) {
  error.value = ''
  try {
    await categoriesStore.updateCategory(code, draftTitle.value.trim())
    editing.value = ''
  } catch (err) {
    error.value = err.response?.data?.error || 'Не удалось сохранить лик'
  }
}

async function onDelete(item) {
  if (!confirm(`Удалить лик «${item.title}»?`)) return
  error.value = ''
  try {
    await categoriesStore.deleteCategory(item.code)
  } catch (err) {
    error.value = err.response?.data?.error || 'Не удалось удалить лик'
  }
}
</script>

<template>
  <section>
    <h1>Лики святых</h1>
    <p class="lead">Справочник категорий публичной части. Список хранится в Pinia и не запрашивается повторно, пока его не изменили.</p>

    <form class="create" @submit.prevent="onCreate">
      <input v-model="form.code" placeholder="Код, например confessors" required />
      <input v-model="form.title" placeholder="Название" required />
      <button type="submit">Добавить</button>
    </form>

    <p v-if="categoriesStore.loading" class="status">Загрузка...</p>
    <p v-else-if="categoriesStore.error || error" class="status error">
      {{ error || categoriesStore.error }}
    </p>

    <div v-else class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Название</th>
            <th>Код</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in categoriesStore.categories" :key="item.code">
            <td>
              <input v-if="editing === item.code" v-model="draftTitle" />
              <span v-else>{{ item.title }}</span>
            </td>
            <td><code>{{ item.code }}</code></td>
            <td class="actions">
              <button v-if="editing !== item.code" type="button" @click="startEdit(item)">Изменить</button>
              <button v-else type="button" @click="saveEdit(item.code)">Сохранить</button>
              <button type="button" class="danger" @click="onDelete(item)">Удалить</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped>
h1 {
  font-size: 28px;
  color: var(--bg-header);
  margin-bottom: 8px;
}

.lead {
  color: var(--text-light);
  margin-bottom: 24px;
  max-width: 640px;
}

.create {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 16px;
}

input {
  padding: 10px 12px;
  border: 1px solid var(--border-color);
  border-radius: 8px;
}

button {
  padding: 10px 14px;
  border: 0;
  border-radius: 8px;
  background: var(--accent);
  color: #fff;
  cursor: pointer;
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
  padding: 12px 16px;
  text-align: left;
  border-bottom: 1px solid var(--border-color);
}

.actions {
  display: flex;
  gap: 8px;
}

code {
  color: var(--accent);
}
</style>
