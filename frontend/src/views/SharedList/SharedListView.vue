<template>
  <div class="shared-list-page">
    <header class="navbar">
      <div class="navbar__brand">
        <router-link to="/" class="navbar__brand-link">
          <img :src="'/famylist-logo.svg'" alt="Famylist" class="navbar__logo" />
          <span class="navbar__title">Famy<span class="navbar__title-accent">list</span></span>
        </router-link>
      </div>
      <nav class="navbar__actions">
        <template v-if="authStore.isAuthenticated">
          <router-link to="/" class="navbar__action-btn navbar__action-btn--secondary">
            Tableau de bord
          </router-link>
          <router-link to="/profile" class="navbar__action-btn navbar__action-btn--secondary">
            Mon Profil
          </router-link>
        </template>
        <template v-else>
          <router-link to="/login" class="navbar__action-btn navbar__action-btn--secondary">
            Se connecter
          </router-link>
          <router-link to="/register" class="navbar__action-btn">
            Créer un compte
          </router-link>
        </template>
      </nav>
    </header>

    <main class="shared-list-page__content">
      <div v-if="sharedListStore.isLoading" class="shared-list-page__state">
        Chargement de la liste...
      </div>

      <div
        v-else-if="sharedListStore.notFound"
        class="shared-list-page__state shared-list-page__state--not-found"
        role="alert"
      >
        <p class="shared-list-page__not-found-title">Liste introuvable</p>
        <p class="shared-list-page__not-found-text">
          Ce lien de partage n'existe pas ou n'est plus valide.
        </p>
        <router-link to="/" class="shared-list-page__home-link">← Retour à l'accueil</router-link>
      </div>

      <div
        v-else-if="sharedListStore.error && !sharedListStore.list"
        class="shared-list-page__state shared-list-page__state--error"
        role="alert"
      >
        <p class="shared-list-page__not-found-title">Une erreur est survenue</p>
        <p class="shared-list-page__not-found-text">{{ sharedListStore.error }}</p>
        <button type="button" class="shared-list-page__retry-btn" @click="handleRetry">
          Réessayer
        </button>
      </div>

      <section v-else-if="sharedListStore.list" class="wishes-section">
        <header class="wishes-section__header">
          <div class="wishes-section__heading">
            <h1 class="wishes-section__title">{{ sharedListStore.list.title }}</h1>
            <p v-if="sharedListStore.list.description" class="wishes-section__description">
              {{ sharedListStore.list.description }}
            </p>
          </div>
        </header>

        <div
          v-if="sharedListStore.wishes.length === 0"
          class="shared-list-page__empty"
        >
          Cette liste ne contient aucun souhait pour le moment.
        </div>

        <template v-else>
          <p
            v-if="sharedListStore.reserveError"
            class="shared-list-page__load-more-error"
            role="alert"
          >
            {{ sharedListStore.reserveError }}
          </p>

          <div class="wishes-grid">
            <SharedWishCard
              v-for="wish in sharedListStore.wishes"
              :key="wish.id"
              :wish="wish"
              :can-reserve="canReserve"
              :is-reserving="sharedListStore.reservingWishId === wish.id"
              @reserve="handleReserve"
            />
          </div>

          <p v-if="sharedListStore.error" class="shared-list-page__load-more-error" role="alert">
            {{ sharedListStore.error }}
          </p>

          <div v-if="sharedListStore.hasMore" class="wishes-section__pagination">
            <button
              type="button"
              class="wishes-section__load-more-btn"
              :disabled="sharedListStore.isLoadingMore"
              :aria-busy="sharedListStore.isLoadingMore"
              @click="handleLoadMore"
            >
              {{ sharedListStore.isLoadingMore ? 'Chargement...' : 'Charger plus de souhaits' }}
            </button>
          </div>
        </template>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useSharedListStore } from '@/stores/sharedList'
import SharedWishCard from '@/components/wishes/SharedWishCard/SharedWishCard.vue'

const route = useRoute()
const authStore = useAuthStore()
const sharedListStore = useSharedListStore()

const token = computed(() => String(route.params.token))

const canReserve = computed(
  () => authStore.isAuthenticated && !sharedListStore.isOwner
)

async function handleLoadMore(): Promise<void> {
  await sharedListStore.loadMore(token.value)
}

async function handleReserve(wishId: number): Promise<void> {
  await sharedListStore.reserveWish(token.value, wishId)
}

async function handleRetry(): Promise<void> {
  await sharedListStore.fetchByToken(token.value)
}

watch(
  token,
  (currentToken) => {
    sharedListStore.reset()
    void sharedListStore.fetchByToken(currentToken)
  },
  { immediate: true }
)
</script>

<style scoped lang="scss" src="./SharedListView.scss"></style>
