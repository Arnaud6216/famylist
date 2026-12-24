<template>
  <div class="list-detail-page">
    <header class="navbar">
      <div class="navbar__brand">
        <router-link to="/" class="navbar__brand-link">
          <img :src="'/famylist-logo.svg'" alt="Famylist" class="navbar__logo" />
          <span class="navbar__title">Famy<span class="navbar__title-accent">list</span></span>
        </router-link>
      </div>
      <nav class="navbar__actions">
        <router-link to="/" class="navbar__action-btn navbar__action-btn--secondary">
          Tableau de bord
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
      </nav>
    </header>

    <main class="list-detail-page__content">
      <router-link to="/" class="list-detail-page__back-link">
        ← Retour à mes listes
      </router-link>

      <div v-if="wishesStore.isLoading" class="list-detail-page__state">
        Chargement de la liste et de ses souhaits...
      </div>

      <div
        v-else-if="wishesStore.error"
        class="list-detail-page__alert list-detail-page__alert--error"
        role="alert"
      >
        {{ wishesStore.error }}
      </div>

      <section v-else-if="wishesStore.currentList" class="wishes-section">
        <header class="wishes-section__header">
          <div class="wishes-section__heading">
            <h1 class="wishes-section__title">{{ wishesStore.currentList.title }}</h1>
            <p
              v-if="wishesStore.currentList.description"
              class="wishes-section__description"
            >
              {{ wishesStore.currentList.description }}
            </p>
          </div>
          <div class="wishes-section__header-actions">
            <button
              ref="shareButtonRef"
              type="button"
              class="wishes-section__share-btn"
              :disabled="isSharing"
              :aria-busy="isSharing"
              @click="handleShare"
            >
              {{ isSharing ? 'Génération du lien...' : '🔗 Partager la liste' }}
            </button>
            <button
              type="button"
              class="wishes-section__add-btn"
              @click="openCreateModal"
            >
              + Ajouter un souhait
            </button>
          </div>
        </header>

        <div
          v-if="feedbackMessage"
          class="list-detail-page__alert list-detail-page__alert--success"
          role="status"
          aria-live="polite"
        >
          {{ feedbackMessage }}
        </div>

        <div
          v-if="shareError"
          class="list-detail-page__alert list-detail-page__alert--error"
          role="alert"
        >
          {{ shareError }}
        </div>

        <div
          v-if="shareLinkToCopy"
          class="list-detail-page__alert list-detail-page__alert--info"
        >
          <p class="list-detail-page__alert-text" role="status" aria-live="polite">
            Copie automatique impossible. Lien de partage :
            <span class="list-detail-page__share-link">{{ shareLinkToCopy }}</span>
          </p>
          <button
            type="button"
            class="list-detail-page__copy-btn"
            :disabled="isCopying"
            :aria-busy="isCopying"
            @click="handleCopyShareLink"
          >
            {{ isCopying ? 'Copie...' : 'Copier' }}
          </button>
        </div>

        <div
          v-if="wishesStore.wishes.length === 0"
          class="list-detail-page__empty"
        >
          <p class="list-detail-page__empty-text">
            Cette liste ne contient aucun souhait pour le moment.
          </p>
          <button
            type="button"
            class="wishes-section__add-btn"
            @click="openCreateModal"
          >
            Ajouter mon premier souhait
          </button>
        </div>

        <template v-else>
          <div class="wishes-grid">
            <WishCard
              v-for="wish in wishesStore.wishes"
              :key="wish.id"
              :wish="wish"
              @edit="openEditModal"
              @delete="openDeleteModal"
            />
          </div>

          <div v-if="wishesStore.hasMore" class="wishes-section__pagination">
            <button
              type="button"
              class="wishes-section__load-more-btn"
              :disabled="wishesStore.isLoadingMore"
              :aria-busy="wishesStore.isLoadingMore"
              @click="handleLoadMore"
            >
              {{ wishesStore.isLoadingMore ? 'Chargement...' : 'Charger plus de souhaits' }}
            </button>
          </div>
        </template>
      </section>
    </main>

    <WishModal
      :is-open="isFormModalOpen"
      :wish-to-edit="wishBeingEdited"
      :is-submitting="isFormSubmitting"
      :server-error="formServerError"
      :server-field-errors="formServerFieldErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />

    <ConfirmDeleteModal
      :is-open="!!wishBeingDeleted"
      :item-title="wishBeingDeleted?.title ?? ''"
      title="Supprimer ce souhait ?"
      item-label="le souhait"
      warning="Cette action est irréversible : ce souhait sera définitivement retiré de votre liste."
      :is-submitting="isDeleting"
      :error="deleteError"
      @close="closeDeleteModal"
      @confirm="handleDeleteConfirm"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useWishesStore } from '@/stores/wishes'
import { useGiftListsStore } from '@/stores/giftLists'
import { useLogout } from '@/composables/useLogout'
import WishCard from '@/components/wishes/WishCard/WishCard.vue'
import WishModal from '@/components/wishes/WishModal/WishModal.vue'
import ConfirmDeleteModal from '@/components/lists/ConfirmDeleteModal/ConfirmDeleteModal.vue'
import type { Wish, WishPayload } from '@/types/wish'

const route = useRoute()
const authStore = useAuthStore()
const wishesStore = useWishesStore()
const giftListsStore = useGiftListsStore()
const { logout } = useLogout()

const listId = computed(() => Number(route.params.id))

const feedbackMessage = ref<string | null>(null)
const shareError = ref<string | null>(null)
const shareLinkToCopy = ref<string | null>(null)
const isSharing = ref<boolean>(false)
const isCopying = ref<boolean>(false)
const shareButtonRef = ref<HTMLButtonElement | null>(null)
const isFormModalOpen = ref<boolean>(false)
const wishBeingEdited = ref<Wish | null>(null)
const isFormSubmitting = ref<boolean>(false)
const formServerError = ref<string | null>(null)
const formServerFieldErrors = ref<Record<string, string[] | string>>({})

const wishBeingDeleted = ref<Wish | null>(null)
const isDeleting = ref<boolean>(false)
const deleteError = ref<string | null>(null)

async function handleShare(): Promise<void> {
  isSharing.value = true
  feedbackMessage.value = null
  shareError.value = null
  shareLinkToCopy.value = null

  try {
    const result = await giftListsStore.shareList(listId.value)

    if (!result.success || !result.shareLink) {
      shareError.value = result.message || 'Impossible de générer le lien de partage.'
      return
    }

    const shareUrl = `${window.location.origin}/shared/${result.shareLink.token}`

    try {
      await navigator.clipboard.writeText(shareUrl)
      feedbackMessage.value = 'Lien de partage copié dans le presse-papier !'
    } catch {
      // La copie automatique nécessite un geste utilisateur récent (activation transitoire) :
      // si l'appel réseau précédent a été trop long, le navigateur la refuse. On affiche alors
      // le lien dans une bulle neutre dédiée avec un bouton "Copier" (nouveau clic = nouvelle
      // tentative, qui réussit normalement puisqu'elle part d'un geste utilisateur direct).
      shareLinkToCopy.value = shareUrl
    }
  } finally {
    isSharing.value = false
  }
}

async function handleCopyShareLink(): Promise<void> {
  if (!shareLinkToCopy.value || isCopying.value) {
    return
  }

  isCopying.value = true

  try {
    await navigator.clipboard.writeText(shareLinkToCopy.value)
    feedbackMessage.value = 'Lien de partage copié dans le presse-papier !'
    shareLinkToCopy.value = null
    // La bulle (et son bouton "Copier") disparaît du DOM : on replace le focus sur un
    // élément stable plutôt que de le laisser retomber sur <body>.
    await nextTick()
    shareButtonRef.value?.focus()
  } catch {
    // La bulle reste affichée (lien + bouton) pour permettre de réessayer ou de sélectionner
    // le texte manuellement : pas de bannière d'erreur séparée, qui recréerait exactement la
    // confusion visuelle que cette bulle dédiée est censée éviter.
  } finally {
    isCopying.value = false
  }
}

function openCreateModal(): void {
  wishBeingEdited.value = null
  formServerError.value = null
  formServerFieldErrors.value = {}
  feedbackMessage.value = null
  shareError.value = null
  shareLinkToCopy.value = null
  isFormModalOpen.value = true
}

function openEditModal(wish: Wish): void {
  wishBeingEdited.value = wish
  formServerError.value = null
  formServerFieldErrors.value = {}
  feedbackMessage.value = null
  shareError.value = null
  shareLinkToCopy.value = null
  isFormModalOpen.value = true
}

function closeFormModal(): void {
  isFormModalOpen.value = false
  wishBeingEdited.value = null
  formServerError.value = null
  formServerFieldErrors.value = {}
}

async function handleFormSubmit(payload: WishPayload): Promise<void> {
  isFormSubmitting.value = true
  formServerError.value = null
  formServerFieldErrors.value = {}

  try {
    const result = wishBeingEdited.value
      ? await wishesStore.updateWish(wishBeingEdited.value.id, payload)
      : await wishesStore.createWish(listId.value, payload)

    if (result.success) {
      feedbackMessage.value =
        result.message ||
        (wishBeingEdited.value ? 'Souhait mis à jour avec succès.' : 'Souhait ajouté avec succès.')
      shareError.value = null
      shareLinkToCopy.value = null
      closeFormModal()
    } else {
      formServerError.value = result.message || "Impossible d'enregistrer le souhait."
      formServerFieldErrors.value = result.errors ?? {}
    }
  } finally {
    isFormSubmitting.value = false
  }
}

function openDeleteModal(wish: Wish): void {
  wishBeingDeleted.value = wish
  deleteError.value = null
  feedbackMessage.value = null
  shareError.value = null
  shareLinkToCopy.value = null
}

function closeDeleteModal(): void {
  wishBeingDeleted.value = null
  deleteError.value = null
}

async function handleDeleteConfirm(): Promise<void> {
  if (!wishBeingDeleted.value) return

  isDeleting.value = true
  deleteError.value = null

  try {
    const result = await wishesStore.deleteWish(wishBeingDeleted.value.id)
    if (result.success) {
      feedbackMessage.value = result.message || 'Souhait supprimé avec succès.'
      shareError.value = null
      shareLinkToCopy.value = null
      closeDeleteModal()
    } else {
      deleteError.value = result.message || 'Impossible de supprimer le souhait.'
    }
  } finally {
    isDeleting.value = false
  }
}

async function handleLoadMore(): Promise<void> {
  if (!Number.isInteger(listId.value) || listId.value <= 0) return
  await wishesStore.loadMoreWishes(listId.value)
}

async function handleLogout(): Promise<void> {
  await logout(() => wishesStore.resetWishes())
}

watch(
  listId,
  (id) => {
    feedbackMessage.value = null
    shareError.value = null
    shareLinkToCopy.value = null
    if (!Number.isInteger(id) || id <= 0) {
      wishesStore.resetWishes()
      wishesStore.setError('Identifiant de liste invalide.')
      return
    }
    void wishesStore.fetchListWithWishes(id)
  },
  { immediate: true }
)
</script>

<style scoped lang="scss" src="./ListDetailView.scss"></style>
