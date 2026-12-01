<template>
  <section class="api-card">
    <h1 class="api-card__heading">Initialisation du projet</h1>

    <div v-if="isLoading" class="api-card__status api-card__status--loading">
      Vérification de la connexion à l'API...
    </div>

    <div v-else-if="healthData && healthData.status === 'ok'" class="api-card__status api-card__status--ok">
      <span class="api-card__dot"></span>
      <span>
        API & Base de données connectées (Symfony {{ healthData.symfony_version }} - PostgreSQL 17)
      </span>
    </div>

    <div v-else class="api-card__status api-card__status--error">
      <span class="api-card__dot"></span>
      <span>Erreur de connexion à l'API</span>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'

interface HealthResponse {
  status: string
  php_version?: string
  symfony_version?: string
  database?: string
  database_version?: string
}

const healthData = ref<HealthResponse | null>(null)
const isLoading = ref<boolean>(true)
const apiBaseUrl =
  (import.meta.env.VITE_API_BASE_URL as string | undefined) || 'http://localhost:8080'

onMounted(async () => {
  try {
    const response = await fetch(`${apiBaseUrl}/api/health`)
    if (response.ok) {
      healthData.value = (await response.json()) as HealthResponse
    }
  } catch {
    healthData.value = null
  } finally {
    isLoading.value = false
  }
})
</script>

<style scoped lang="scss" src="./ApiHealthCard.scss"></style>
