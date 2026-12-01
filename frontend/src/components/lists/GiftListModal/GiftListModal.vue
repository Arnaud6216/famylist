<template>
  <div
    v-if="isOpen"
    class="gift-list-modal__overlay"
    role="dialog"
    aria-modal="true"
    :aria-labelledby="modalTitleId"
    @click.self="handleClose"
  >
    <div class="gift-list-modal">
      <header class="gift-list-modal__header">
        <h2 :id="modalTitleId" class="gift-list-modal__title">
          {{ isEditMode ? 'Modifier la liste' : 'Créer une liste de souhaits' }}
        </h2>
        <button
          type="button"
          class="gift-list-modal__close"
          aria-label="Fermer la modale"
          :disabled="isSubmitting"
          @click="handleClose"
        >
          ✕
        </button>
      </header>

      <div
        v-if="serverError"
        class="gift-list-modal__alert"
        role="alert"
        aria-live="assertive"
      >
        {{ serverError }}
      </div>

      <form class="gift-list-modal__form" novalidate @submit.prevent="handleSubmit">
        <div class="gift-list-modal__field">
          <label for="gift-list-title" class="gift-list-modal__label">
            Titre de la liste <span class="gift-list-modal__required" aria-hidden="true">*</span>
          </label>
          <input
            id="gift-list-title"
            v-model="title"
            type="text"
            class="gift-list-modal__input"
            :class="{ 'gift-list-modal__input--error': !!displayedTitleError }"
            placeholder="Ex : Noël 2026, Anniversaire..."
            maxlength="255"
            required
            :aria-invalid="!!displayedTitleError"
            :aria-describedby="displayedTitleError ? 'gift-list-title-error' : undefined"
            @input="clearFieldError('title')"
          />
          <span
            v-if="displayedTitleError"
            id="gift-list-title-error"
            class="gift-list-modal__error"
            role="alert"
          >
            {{ displayedTitleError }}
          </span>
        </div>

        <div class="gift-list-modal__field">
          <label for="gift-list-description" class="gift-list-modal__label">
            Description (optionnel)
          </label>
          <textarea
            id="gift-list-description"
            v-model="description"
            rows="4"
            class="gift-list-modal__textarea"
            :class="{ 'gift-list-modal__input--error': !!displayedDescriptionError }"
            placeholder="Précisions pour vos proches (thème, date de l'événement...)"
            maxlength="2000"
            :aria-invalid="!!displayedDescriptionError"
            :aria-describedby="
              displayedDescriptionError ? 'gift-list-description-error' : undefined
            "
            @input="clearFieldError('description')"
          ></textarea>
          <span
            v-if="displayedDescriptionError"
            id="gift-list-description-error"
            class="gift-list-modal__error"
            role="alert"
          >
            {{ displayedDescriptionError }}
          </span>
        </div>

        <footer class="gift-list-modal__actions">
          <button
            type="button"
            class="gift-list-modal__btn gift-list-modal__btn--cancel"
            :disabled="isSubmitting"
            @click="handleClose"
          >
            Annuler
          </button>
          <button
            type="submit"
            class="gift-list-modal__btn gift-list-modal__btn--submit"
            :disabled="isSubmitting"
            :aria-busy="isSubmitting"
          >
            {{ submitLabel }}
          </button>
        </footer>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { GiftList, GiftListPayload } from '@/types/giftList'

const props = defineProps<{
  isOpen: boolean
  listToEdit?: GiftList | null
  isSubmitting?: boolean
  serverError?: string | null
  serverFieldErrors?: Record<string, string[] | string>
}>()

const emit = defineEmits<{
  close: []
  submit: [payload: GiftListPayload]
}>()

const modalTitleId = 'gift-list-modal-title'
const title = ref<string>('')
const description = ref<string>('')
const localErrors = ref<{ title?: string; description?: string }>({})
const dismissedServerFields = ref<{ title?: boolean; description?: boolean }>({})

const isEditMode = computed(() => !!props.listToEdit)

const submitLabel = computed(() => {
  if (props.isSubmitting) {
    return isEditMode.value ? 'Enregistrement...' : 'Création...'
  }
  return isEditMode.value ? 'Enregistrer' : 'Créer la liste'
})

function extractServerError(field: 'title' | 'description'): string | undefined {
  const value = props.serverFieldErrors?.[field]
  if (!value) return undefined
  return Array.isArray(value) ? value[0] : value
}

const displayedTitleError = computed(
  () =>
    localErrors.value.title ||
    (dismissedServerFields.value.title ? undefined : extractServerError('title'))
)

const displayedDescriptionError = computed(
  () =>
    localErrors.value.description ||
    (dismissedServerFields.value.description ? undefined : extractServerError('description'))
)

watch(
  () => props.serverFieldErrors,
  () => {
    dismissedServerFields.value = {}
  }
)

watch(
  [() => props.isOpen, () => props.listToEdit],
  ([open, list]) => {
    if (open) {
      title.value = list ? list.title : ''
      description.value = list?.description ?? ''
      localErrors.value = {}
      dismissedServerFields.value = {}
    }
  },
  { immediate: true }
)

function clearFieldError(field: 'title' | 'description'): void {
  if (localErrors.value[field]) {
    delete localErrors.value[field]
  }
  dismissedServerFields.value[field] = true
}

function validate(): boolean {
  localErrors.value = {}
  const trimmedTitle = title.value.trim()

  if (!trimmedTitle) {
    localErrors.value.title = 'Le titre de la liste est obligatoire.'
  } else if (trimmedTitle.length < 2) {
    localErrors.value.title = 'Le titre doit contenir au moins 2 caractères.'
  } else if (trimmedTitle.length > 255) {
    localErrors.value.title = 'Le titre ne peut pas dépasser 255 caractères.'
  }

  if (description.value.trim().length > 2000) {
    localErrors.value.description = 'La description ne peut pas dépasser 2000 caractères.'
  }

  return Object.keys(localErrors.value).length === 0
}

function handleSubmit(): void {
  if (!validate()) {
    return
  }

  const trimmedDescription = description.value.trim()
  emit('submit', {
    title: title.value.trim(),
    description: trimmedDescription === '' ? null : trimmedDescription,
  })
}

function handleClose(): void {
  if (!props.isSubmitting) {
    emit('close')
  }
}
</script>

<style scoped lang="scss" src="./GiftListModal.scss"></style>
