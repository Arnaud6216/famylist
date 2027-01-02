<template>
  <div class="dashboard-page">
    <header class="navbar">
      <div class="navbar__brand">
        <img :src="'/famylist-logo.svg'" alt="Famylist" class="navbar__logo" />
        <span class="navbar__title">Famy<span class="navbar__title-accent">list</span></span>
      </div>
      <nav class="navbar__actions">
        <template v-if="isLoggingOut">
          <span class="navbar__user-greeting">Déconnexion...</span>
        </template>
        <template v-else-if="authStore.isAuthenticated">
          <router-link to="/profile" class="navbar__user-greeting">
            Bonjour, <strong>{{ authStore.user?.firstName }}</strong> !
          </router-link>
          <router-link to="/profile" class="navbar__action-btn navbar__action-btn--secondary">
            Mon Profil
          </router-link>
          <button
            type="button"
            class="navbar__action-btn navbar__action-btn--secondary"
            :disabled="authStore.isLoading"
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

    <main class="dashboard-page__content">
      <nav v-if="authStore.isAuthenticated" class="dashboard-tabs">
        <button
          type="button"
          class="dashboard-tabs__tab"
          :class="{ 'dashboard-tabs__tab--active': 'mine' === activeTab }"
          @click="activeTab = 'mine'"
        >
          Mes listes ({{ giftListsStore.lists.length }})
        </button>
        <button
          type="button"
          class="dashboard-tabs__tab"
          :class="{ 'dashboard-tabs__tab--active': 'followed' === activeTab }"
          @click="activeTab = 'followed'"
        >
          Listes partagées ({{ followedListsStore.followedLists.length }})
        </button>
      </nav>

      <section v-if="authStore.isAuthenticated && 'mine' === activeTab" class="lists-section">
        <header class="lists-section__header">
          <div>
            <h1 class="lists-section__title">Mes listes de souhaits</h1>
            <p class="lists-section__subtitle">
              Organisez vos idées cadeaux par événement et partagez-les avec vos proches.
            </p>
          </div>
          <button
            type="button"
            class="lists-section__create-btn"
            @click="openCreateModal"
          >
            + Créer une liste
          </button>
        </header>

        <div
          v-if="feedbackMessage"
          class="lists-section__alert lists-section__alert--success"
          role="status"
          aria-live="polite"
        >
          {{ feedbackMessage }}
        </div>

        <div
          v-if="giftListsStore.error"
          class="lists-section__alert lists-section__alert--error"
          role="alert"
        >
          {{ giftListsStore.error }}
        </div>

        <div v-if="giftListsStore.isLoading" class="lists-section__state">
          Chargement de vos listes...
        </div>

        <div
          v-else-if="giftListsStore.lists.length === 0"
          class="lists-section__empty"
        >
          <p class="lists-section__empty-text">
            Vous n'avez pas encore créé de liste de souhaits.
          </p>
          <button
            type="button"
            class="lists-section__create-btn"
            @click="openCreateModal"
          >
            Créer ma première liste
          </button>
        </div>

        <div v-else class="lists-grid">
          <GiftListCard
            v-for="list in giftListsStore.lists"
            :key="list.id"
            :list="list"
            @edit="openEditModal"
            @delete="openDeleteModal"
          />
        </div>
      </section>

      <section v-else-if="authStore.isAuthenticated" class="lists-section">
        <header class="lists-section__header">
          <div>
            <h1 class="lists-section__title">Listes partagées par mes proches</h1>
            <p class="lists-section__subtitle">
              Retrouvez ici les listes de vos proches consultées ou enregistrées via leur lien de
              partage.
            </p>
          </div>
        </header>

        <div
          v-if="followedListsStore.error"
          class="lists-section__alert lists-section__alert--error"
          role="alert"
        >
          {{ followedListsStore.error }}
        </div>

        <div v-if="followedListsStore.isLoading" class="lists-section__state">
          Chargement de vos listes suivies...
        </div>

        <div
          v-else-if="followedListsStore.followedLists.length === 0"
          class="lists-section__empty"
        >
          <p class="lists-section__empty-text">
            Vous ne suivez encore aucune liste de vos proches.
          </p>
        </div>

        <div v-else class="lists-grid">
          <FollowedListCard
            v-for="list in followedListsStore.followedLists"
            :key="list.token"
            :list="list"
            :is-unfollowing="unfollowingToken === list.token"
            @unfollow="handleUnfollow"
          />
        </div>
      </section>
    </main>

    <GiftListModal
      :is-open="isFormModalOpen"
      :list-to-edit="listBeingEdited"
      :is-submitting="isFormSubmitting"
      :server-error="formServerError"
      :server-field-errors="formServerFieldErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />

    <ConfirmDeleteModal
      :is-open="!!listBeingDeleted"
      :list-title="listBeingDeleted?.title ?? ''"
      :is-submitting="isDeleting"
      :error="deleteError"
      @close="closeDeleteModal"
      @confirm="handleDeleteConfirm"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useGiftListsStore } from '@/stores/giftLists'
import { useFollowedListsStore } from '@/stores/followedLists'
import { useLogout } from '@/composables/useLogout'
import GiftListCard from '@/components/lists/GiftListCard/GiftListCard.vue'
import GiftListModal from '@/components/lists/GiftListModal/GiftListModal.vue'
import ConfirmDeleteModal from '@/components/lists/ConfirmDeleteModal/ConfirmDeleteModal.vue'
import FollowedListCard from '@/components/lists/FollowedListCard/FollowedListCard.vue'
import type { GiftList, GiftListPayload } from '@/types/giftList'

const authStore = useAuthStore()
const giftListsStore = useGiftListsStore()
const followedListsStore = useFollowedListsStore()
const { isLoggingOut, logout } = useLogout()

const activeTab = ref<'mine' | 'followed'>('mine')
const unfollowingToken = ref<string | null>(null)

const feedbackMessage = ref<string | null>(null)
const isFormModalOpen = ref<boolean>(false)
const listBeingEdited = ref<GiftList | null>(null)
const isFormSubmitting = ref<boolean>(false)
const formServerError = ref<string | null>(null)
const formServerFieldErrors = ref<Record<string, string[] | string>>({})

const listBeingDeleted = ref<GiftList | null>(null)
const isDeleting = ref<boolean>(false)
const deleteError = ref<string | null>(null)

function openCreateModal(): void {
  listBeingEdited.value = null
  formServerError.value = null
  formServerFieldErrors.value = {}
  feedbackMessage.value = null
  isFormModalOpen.value = true
}

function openEditModal(list: GiftList): void {
  listBeingEdited.value = list
  formServerError.value = null
  formServerFieldErrors.value = {}
  feedbackMessage.value = null
  isFormModalOpen.value = true
}

function closeFormModal(): void {
  isFormModalOpen.value = false
  listBeingEdited.value = null
  formServerError.value = null
  formServerFieldErrors.value = {}
}

async function handleFormSubmit(payload: GiftListPayload): Promise<void> {
  isFormSubmitting.value = true
  formServerError.value = null
  formServerFieldErrors.value = {}

  try {
    const result = listBeingEdited.value
      ? await giftListsStore.updateList(listBeingEdited.value.id, payload)
      : await giftListsStore.createList(payload)

    if (result.success) {
      feedbackMessage.value =
        result.message ||
        (listBeingEdited.value ? 'Liste mise à jour avec succès.' : 'Liste créée avec succès.')
      closeFormModal()
    } else {
      formServerError.value = result.message || 'Impossible d’enregistrer la liste.'
      formServerFieldErrors.value = result.errors ?? {}
    }
  } finally {
    isFormSubmitting.value = false
  }
}

function openDeleteModal(list: GiftList): void {
  listBeingDeleted.value = list
  deleteError.value = null
  feedbackMessage.value = null
}

function closeDeleteModal(): void {
  listBeingDeleted.value = null
  deleteError.value = null
}

async function handleDeleteConfirm(): Promise<void> {
  if (!listBeingDeleted.value) return

  isDeleting.value = true
  deleteError.value = null

  try {
    const result = await giftListsStore.deleteList(listBeingDeleted.value.id)
    if (result.success) {
      feedbackMessage.value = result.message || 'Liste supprimée avec succès.'
      closeDeleteModal()
    } else {
      deleteError.value = result.message || 'Impossible de supprimer la liste.'
    }
  } finally {
    isDeleting.value = false
  }
}

async function handleUnfollow(token: string): Promise<void> {
  unfollowingToken.value = token
  feedbackMessage.value = null

  try {
    const result = await followedListsStore.unfollowList(token)
    if (result.success) {
      feedbackMessage.value = result.message || 'Liste retirée de vos favoris.'
    } else {
      followedListsStore.error = result.message || 'Impossible de ne plus suivre cette liste.'
    }
  } finally {
    unfollowingToken.value = null
  }
}

async function handleLogout(): Promise<void> {
  // Le watcher ci-dessous vide déjà giftListsStore dès que isAuthenticated
  // devient false (y compris si la session expire hors de ce bouton) ;
  // inutile de le refaire via un afterRedirect.
  await logout()
}

watch(
  () => authStore.isAuthenticated,
  (authenticated) => {
    if (authenticated) {
      void giftListsStore.fetchLists()
      void followedListsStore.fetchFollowed()
    } else {
      giftListsStore.resetLists()
      followedListsStore.reset()
    }
  },
  { immediate: true }
)
</script>

<style scoped lang="scss" src="./DashboardView.scss"></style>
