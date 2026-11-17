<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useEventsStore } from '@/stores/events'
import { useCategoriesStore } from '@/stores/categories'

const route = useRoute()
const router = useRouter()
const eventsStore = useEventsStore()
const categoriesStore = useCategoriesStore()

const isEdit = computed(() => Boolean(route.params.id))
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const preview = ref('')

const form = reactive({
  title: '',
  event_date: '',
  category: '',
  description: '',
  image: '',
  remove_image: false,
})

const fieldErrors = reactive({
  title: '',
  event_date: '',
  category: '',
  description: '',
  image: '',
})

onMounted(async () => {
  await categoriesStore.fetchCategories()
  if (!isEdit.value) return
  loading.value = true
  error.value = ''
  try {
    const event = await eventsStore.fetchEvent(route.params.id)
    form.title = event.title || ''
    form.event_date = event.event_date || ''
    form.category = event.category || ''
    form.description = event.description || ''
    preview.value = event.image_path || ''
  } catch (err) {
    error.value = err.response?.data?.error || 'Не удалось загрузить событие'
  } finally {
    loading.value = false
  }
})

function validate() {
  fieldErrors.title = form.title.trim().length < 3 ? 'Не короче 3 символов' : ''
  fieldErrors.event_date = /^\d{4}-\d{2}-\d{2}$/.test(form.event_date) ? '' : 'Укажите дату'
  fieldErrors.category = form.category ? '' : 'Выберите лик'
  fieldErrors.description = form.description.length > 2000 ? 'Не длиннее 2000 символов' : ''
  return !Object.values(fieldErrors).some(Boolean)
}

function onFile(event) {
  const file = event.target.files?.[0]
  fieldErrors.image = ''
  if (!file) return
  if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
    fieldErrors.image = 'Допустимы PNG, JPEG и WebP'
    return
  }
  if (file.size > 1500000) {
    fieldErrors.image = 'Файл больше 1,5 МБ'
    return
  }
  const reader = new FileReader()
  reader.onload = () => {
    form.image = String(reader.result || '')
    preview.value = form.image
    form.remove_image = false
  }
  reader.readAsDataURL(file)
}

function clearImage() {
  form.image = ''
  form.remove_image = true
  preview.value = ''
}

async function onSubmit() {
  if (!validate()) return
  saving.value = true
  error.value = ''
  try {
    const payload = {
      title: form.title.trim(),
      event_date: form.event_date,
      category: form.category,
      description: form.description.trim(),
    }
    if (form.image.startsWith('data:image/')) {
      payload.image = form.image
    }
    if (form.remove_image) {
      payload.remove_image = true
    }
    if (isEdit.value) {
      await eventsStore.updateEvent(route.params.id, payload)
    } else {
      await eventsStore.createEvent(payload)
    }
    router.push('/events')
  } catch (err) {
    error.value = err.response?.data?.error || 'Не удалось сохранить событие'
  } finally {
    saving.value = false
  }
}

function onCancel() {
  router.push('/events')
}
</script>

<template>
  <section>
    <h1>{{ isEdit ? 'Редактировать событие' : 'Создать событие' }}</h1>
    <p class="lead">Поля соответствуют записи календаря публичной части.</p>

    <p v-if="loading" class="status">Загрузка...</p>
    <p v-else-if="error" class="status error">{{ error }}</p>

    <form v-if="!loading" class="form" @submit.prevent="onSubmit">
      <label>
        Название
        <input v-model="form.title" type="text" placeholder="Название события" />
        <span v-if="fieldErrors.title" class="field-error">{{ fieldErrors.title }}</span>
      </label>

      <label>
        Дата
        <input v-model="form.event_date" type="date" />
        <span v-if="fieldErrors.event_date" class="field-error">{{ fieldErrors.event_date }}</span>
      </label>

      <label>
        Лик
        <select v-model="form.category">
          <option disabled value="">Выберите лик...</option>
          <option v-for="item in categoriesStore.categories" :key="item.code" :value="item.code">
            {{ item.title }}
          </option>
        </select>
        <span v-if="fieldErrors.category" class="field-error">{{ fieldErrors.category }}</span>
      </label>

      <label>
        Описание
        <textarea v-model="form.description" rows="5" placeholder="Краткое описание"></textarea>
        <span v-if="fieldErrors.description" class="field-error">{{ fieldErrors.description }}</span>
      </label>

      <label>
        Изображение
        <input type="file" accept="image/png,image/jpeg,image/webp" @change="onFile" />
        <span v-if="fieldErrors.image" class="field-error">{{ fieldErrors.image }}</span>
      </label>
      <img v-if="preview" :src="preview" alt="Предпросмотр изображения" class="preview" />
      <button v-if="preview" type="button" class="secondary" @click="clearImage">Убрать изображение</button>

      <div class="actions">
        <button type="submit" class="primary" :disabled="saving">
          {{ saving ? 'Сохранение...' : 'Сохранить' }}
        </button>
        <button type="button" class="secondary" @click="onCancel">Отмена</button>
      </div>
    </form>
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
}

.status {
  color: var(--text-light);
  margin-bottom: 16px;
}

.status.error,
.field-error {
  color: var(--danger);
}

.field-error {
  font-size: 13px;
}

.form {
  max-width: 560px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 24px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 10px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 14px;
  color: var(--text-light);
}

input,
select,
textarea {
  padding: 12px 14px;
  border: 1px solid var(--border-color);
  border-radius: 8px;
  background: #fff;
  color: var(--text-main);
}

input:focus,
select:focus,
textarea:focus {
  outline: 2px solid rgba(176, 141, 87, 0.35);
  border-color: var(--accent);
}

.preview {
  width: 180px;
  max-width: 100%;
  border-radius: 8px;
}

.actions {
  display: flex;
  gap: 12px;
  margin-top: 8px;
}

button {
  padding: 10px 16px;
  border: 0;
  border-radius: 8px;
  cursor: pointer;
}

.primary {
  background: var(--accent);
  color: #fff;
}

.primary:hover:not(:disabled) {
  background: var(--accent-hover);
}

.primary:disabled {
  opacity: 0.7;
  cursor: wait;
}

.secondary {
  background: transparent;
  border: 1px solid var(--border-color);
  color: var(--text-main);
}
</style>
