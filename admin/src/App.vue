<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const isLoginPage = computed(() => route.name === 'login')

async function logout() {
  await authStore.logout()
  router.push('/login')
}
</script>

<template>
  <div v-if="isLoginPage" class="login-shell">
    <RouterView />
  </div>

  <div v-else class="app-layout">
    <header class="app-header">
      <div class="logo">СВЯТЦЫ</div>
      <p class="subtitle">Админ-панель</p>
      <nav>
        <RouterLink to="/dashboard">Панель</RouterLink>
        <RouterLink to="/events">События</RouterLink>
        <RouterLink to="/categories">Лики</RouterLink>
        <RouterLink v-if="authStore.isAdmin" to="/users">Пользователи</RouterLink>
      </nav>
      <div class="side-foot">
        <p v-if="authStore.user" class="who">{{ authStore.user.name || authStore.user.login }}</p>
        <button v-if="authStore.isAuthenticated" type="button" @click="logout">Выйти</button>
      </div>
    </header>

    <main class="app-content">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.app-layout {
  display: flex;
  min-height: 100vh;
  background: var(--bg-body);
}

.app-header {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  width: 240px;
  min-height: 100vh;
  padding: 24px 16px;
  background: var(--bg-header);
  color: #ffffff;
}

.logo {
  font-size: 22px;
  letter-spacing: 2px;
  color: var(--accent);
}

.subtitle {
  margin: 6px 0 24px;
  color: rgba(255, 255, 255, 0.55);
  font-size: 13px;
}

.who {
  margin: 0 0 8px;
  color: rgba(255, 255, 255, 0.75);
  font-size: 13px;
}

.side-foot {
  margin-top: auto;
}

nav {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

nav a {
  display: block;
  padding: 12px 14px;
  border-radius: 6px;
  color: #d1d5db;
  text-decoration: none;
  transition: background-color 0.2s, color 0.2s;
}

nav a:hover {
  background: rgba(255, 255, 255, 0.08);
  color: white;
}

nav a.router-link-active {
  background: rgba(176, 141, 87, 0.25);
  color: #ffffff;
}

.app-header button {
  width: 100%;
  padding: 10px 14px;
  border: 0;
  border-radius: 6px;
  background: var(--danger);
  color: white;
  cursor: pointer;
}

.app-header button:hover {
  background: var(--danger-hover);
}

.app-content {
  flex: 1;
  min-width: 0;
  padding: 32px;
}

.login-shell {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background:
    radial-gradient(circle at top, rgba(176, 141, 87, 0.18), transparent 45%),
    var(--bg-body);
}

@media (max-width: 700px) {
  .app-layout {
    flex-direction: column;
  }

  .app-header {
    width: 100%;
    min-height: auto;
  }

  nav {
    flex-direction: row;
    flex-wrap: wrap;
  }

  .side-foot {
    margin-top: 16px;
  }

  .app-content {
    padding: 20px 16px;
  }
}
</style>
