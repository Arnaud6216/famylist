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
          <button
            type="button"
            class="navbar__action-btn navbar__action-btn--secondary"
            :disabled="isLoggingOut"
            @click="handleLogout"
          >
            Se déconnecter
          </button>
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
          <button
            v-if="authStore.isAuthenticated && !sharedListStore.isOwner"
            type="button"
            class="wishes-section__follow-btn"
            :class="{ 'wishes-section__follow-btn--following': sharedListStore.isFollowing }"
            :disabled="isTogglingFollow"
            @click="handleToggleFollow"
          >
            {{ followButtonLabel }}
          </button>
        </header>

        <p v-if="followError" class="shared-list-page__load-more-error" role="alert">
          {{ followError }}
        </p>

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
              :is-owner="sharedListStore.isOwner"
              :is-reserving="sharedListStore.reservingWishId === wish.id"
              :is-cancelling="sharedListStore.cancellingWishId === wish.id"
              @reserve="handleReserve"
              @cancel-reservation="openCancelModal"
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

    <ReservationLoginPromptModal
      :is-open="isLoginPromptOpen"
      @close="handleCloseLoginPrompt"
    />

    <CancelReservationModal
      :is-open="!!wishPendingCancel"
      :wish-title="wishPendingCancel?.title ?? ''"
      :is-submitting="sharedListStore.cancellingWishId === wishPendingCancel?.id"
      :error="sharedListStore.cancelError"
      @close="closeCancelModal"
      @confirm="handleConfirmCancel"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useSharedListStore } from '@/stores/sharedList'
import { useFollowedListsStore } from '@/stores/followedLists'
import { useLogout } from '@/composables/useLogout'
import SharedWishCard from '@/components/wishes/SharedWishCard/SharedWishCard.vue'
import ReservationLoginPromptModal from '@/components/wishes/ReservationLoginPromptModal/ReservationLoginPromptModal.vue'
import CancelReservationModal from '@/components/wishes/CancelReservationModal/CancelReservationModal.vue'
import {
  savePendingReservation,
  readPendingReservation,
  clearPendingReservation,
} from '@/utils/pendingReservation'
import type { SharedWish } from '@/types/sharedList'

const route = useRoute()
const authStore = useAuthStore()
const sharedListStore = useSharedListStore()
const followedListsStore = useFollowedListsStore()
const { isLoggingOut, logout } = useLogout()

const token = computed(() => String(route.params.token))
const isLoginPromptOpen = ref<boolean>(false)
const wishPendingCancel = ref<SharedWish | null>(null)
const isTogglingFollow = ref<boolean>(false)
const followError = ref<string | null>(null)

const followButtonLabel = computed(() => {
  if (isTogglingFollow.value) {
    return sharedListStore.isFollowing ? 'Désabonnement...' : 'Abonnement...'
  }

  return sharedListStore.isFollowing ? 'Ne plus suivre' : 'Suivre cette liste'
})

async function handleLoadMore(): Promise<void> {
  await sharedListStore.loadMore(token.value)
}

async function handleLogout(): Promise<void> {
  await logout()
}

async function handleReserve(wishId: number): Promise<void> {
  if (!authStore.isAuthenticated) {
    // RG-CONSULT-05 : la connexion/inscription est obligatoire pour réserver (#14). Le souhait
    // ciblé est mémorisé pour que ReservationLoginPromptModal mène vers /login ou /register,
    // et que le retour sur cette page (après authentification) valide la réservation en attente.
    savePendingReservation({ token: token.value, wishId })
    isLoginPromptOpen.value = true
    return
  }

  await sharedListStore.reserveWish(token.value, wishId)
}

function handleCloseLoginPrompt(): void {
  clearPendingReservation()
  isLoginPromptOpen.value = false
}

function openCancelModal(wishId: number): void {
  wishPendingCancel.value = sharedListStore.wishes.find((wish) => wish.id === wishId) ?? null
}

function closeCancelModal(): void {
  wishPendingCancel.value = null
}

async function handleConfirmCancel(): Promise<void> {
  if (!wishPendingCancel.value) {
    return
  }

  await sharedListStore.cancelReservation(token.value, wishPendingCancel.value.id)

  if (!sharedListStore.cancelError) {
    closeCancelModal()
  }
}

async function handleToggleFollow(): Promise<void> {
  isTogglingFollow.value = true
  followError.value = null

  const result = sharedListStore.isFollowing
    ? await followedListsStore.unfollowList(token.value)
    : await followedListsStore.followList(token.value)

  if (result.success) {
    sharedListStore.isFollowing = !sharedListStore.isFollowing
  } else {
    followError.value = result.message || 'Une erreur est survenue. Veuillez réessayer.'
  }

  isTogglingFollow.value = false
}

async function handleRetry(): Promise<void> {
  await sharedListStore.fetchByToken(token.value)
}

watch(
  token,
  async (currentToken) => {
    sharedListStore.reset()
    await sharedListStore.fetchByToken(currentToken)

    // Retour d'authentification avec une réservation en attente pour CETTE liste précise :
    // on attend la fin du chargement ci-dessus pour éviter qu'une réponse de fetchByToken,
    // plus lente que la réservation, n'écrase ensuite l'état fraîchement réservé.
    const pending = readPendingReservation()
    if (pending && pending.token === currentToken && authStore.isAuthenticated) {
      clearPendingReservation()
      await sharedListStore.reserveWish(currentToken, pending.wishId)
    }
  },
  { immediate: true }
)
</script>

<style scoped lang="scss" src="./SharedListView.scss"></style>
