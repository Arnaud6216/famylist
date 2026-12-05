<template>
  <div
    v-if="isOpen"
    class="wish-modal__overlay"
    role="dialog"
    aria-modal="true"
    :aria-labelledby="modalTitleId"
    @click.self="handleClose"
  >
    <div class="wish-modal">
      <header class="wish-modal__header">
        <h2 :id="modalTitleId" class="wish-modal__title">
          {{ isEditMode ? 'Modifier le souhait' : 'Ajouter un souhait' }}
        </h2>
        <button
          type="button"
          class="wish-modal__close"
          aria-label="Fermer la modale"
          :disabled="isSubmitting"
          @click="handleClose"
        >
          ✕
        </button>
      </header>

      <div
        v-if="serverError"
        class="wish-modal__alert"
        role="alert"
        aria-live="assertive"
      >
        {{ serverError }}
      </div>

      <form class="wish-modal__form" novalidate @submit.prevent="handleSubmit">
        <div class="wish-modal__field">
          <label for="wish-title" class="wish-modal__label">
            Titre du cadeau <span class="wish-modal__required" aria-hidden="true">*</span>
          </label>
          <input
            id="wish-title"
            v-model="title"
            type="text"
            class="wish-modal__input"
            :class="{ 'wish-modal__input--error': !!getFieldError('title') }"
            placeholder="Ex : Livre SF, Écharpe en laine..."
            maxlength="255"
            required
            :aria-invalid="!!getFieldError('title')"
            :aria-describedby="getFieldError('title') ? 'wish-title-error' : undefined"
            @input="clearFieldError('title')"
          />
          <span
            v-if="getFieldError('title')"
            id="wish-title-error"
            class="wish-modal__error"
            role="alert"
          >
            {{ getFieldError('title') }}
          </span>
        </div>

        <div class="wish-modal__row">
          <div class="wish-modal__field">
            <label for="wish-price" class="wish-modal__label">
              Prix estimatif (€)
            </label>
            <input
              id="wish-price"
              v-model="priceInput"
              type="number"
              step="0.01"
              min="0"
              class="wish-modal__input"
              :class="{ 'wish-modal__input--error': !!getFieldError('price') }"
              placeholder="Ex : 25.00"
              :aria-invalid="!!getFieldError('price')"
              :aria-describedby="getFieldError('price') ? 'wish-price-error' : undefined"
              @input="clearFieldError('price')"
            />
            <span
              v-if="getFieldError('price')"
              id="wish-price-error"
              class="wish-modal__error"
              role="alert"
            >
              {{ getFieldError('price') }}
            </span>
          </div>

          <div class="wish-modal__field">
            <label for="wish-website-url" class="wish-modal__label">
              Lien marchand
            </label>
            <input
              id="wish-website-url"
              v-model="websiteUrl"
              type="url"
              class="wish-modal__input"
              :class="{ 'wish-modal__input--error': !!getFieldError('websiteUrl') }"
              placeholder="https://..."
              maxlength="2048"
              :aria-invalid="!!getFieldError('websiteUrl')"
              :aria-describedby="getFieldError('websiteUrl') ? 'wish-website-error' : undefined"
              @input="clearFieldError('websiteUrl')"
            />
            <span
              v-if="getFieldError('websiteUrl')"
              id="wish-website-error"
              class="wish-modal__error"
              role="alert"
            >
              {{ getFieldError('websiteUrl') }}
            </span>
          </div>
        </div>

        <div class="wish-modal__field">
          <label for="wish-picture-url" class="wish-modal__label">
            URL de la photo (optionnel)
          </label>
          <input
            id="wish-picture-url"
            v-model="pictureUrl"
            type="url"
            class="wish-modal__input"
            :class="{ 'wish-modal__input--error': !!getFieldError('pictureUrl') }"
            placeholder="https://..."
            maxlength="2048"
            :aria-invalid="!!getFieldError('pictureUrl')"
            :aria-describedby="getFieldError('pictureUrl') ? 'wish-picture-error' : undefined"
            @input="clearFieldError('pictureUrl')"
          />
          <span
            v-if="getFieldError('pictureUrl')"
            id="wish-picture-error"
            class="wish-modal__error"
            role="alert"
          >
            {{ getFieldError('pictureUrl') }}
          </span>
        </div>

        <div class="wish-modal__field">
          <label for="wish-comment" class="wish-modal__label">
            Commentaire / Précisions (optionnel)
          </label>
          <textarea
            id="wish-comment"
            v-model="comment"
            rows="3"
            class="wish-modal__textarea"
            :class="{ 'wish-modal__input--error': !!getFieldError('comment') }"
            placeholder="Taille, couleur, édition reliée..."
            maxlength="2000"
            :aria-invalid="!!getFieldError('comment')"
            :aria-describedby="getFieldError('comment') ? 'wish-comment-error' : undefined"
            @input="clearFieldError('comment')"
          ></textarea>
          <span
            v-if="getFieldError('comment')"
            id="wish-comment-error"
            class="wish-modal__error"
            role="alert"
          >
            {{ getFieldError('comment') }}
          </span>
        </div>

        <footer class="wish-modal__actions">
          <button
            type="button"
            class="wish-modal__btn wish-modal__btn--cancel"
            :disabled="isSubmitting"
            @click="handleClose"
          >
            Annuler
          </button>
          <button
            type="submit"
            class="wish-modal__btn wish-modal__btn--submit"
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
import type { Wish, WishPayload } from '@/types/wish'

type WishField = 'title' | 'price' | 'websiteUrl' | 'pictureUrl' | 'comment'

const props = defineProps<{
  isOpen: boolean
  wishToEdit?: Wish | null
  isSubmitting?: boolean
  serverError?: string | null
  serverFieldErrors?: Record<string, string[] | string>
}>()

const emit = defineEmits<{
  close: []
  submit: [payload: WishPayload]
}>()

const modalTitleId = 'wish-modal-title'
const title = ref<string>('')
const priceInput = ref<string>('')
const websiteUrl = ref<string>('')
const pictureUrl = ref<string>('')
const comment = ref<string>('')
const localErrors = ref<Partial<Record<WishField, string>>>({})
const dismissedServerFields = ref<Partial<Record<WishField, boolean>>>({})

const isEditMode = computed(() => !!props.wishToEdit)

const submitLabel = computed(() => {
  if (props.isSubmitting) {
    return isEditMode.value ? 'Enregistrement...' : 'Ajout...'
  }
  return isEditMode.value ? 'Enregistrer' : 'Ajouter le souhait'
})

function extractServerError(field: WishField): string | undefined {
  const value = props.serverFieldErrors?.[field]
  if (!value) return undefined
  return Array.isArray(value) ? value[0] : value
}

function getFieldError(field: WishField): string | undefined {
  return (
    localErrors.value[field] ||
    (dismissedServerFields.value[field] ? undefined : extractServerError(field))
  )
}

watch(
  () => props.serverFieldErrors,
  () => {
    dismissedServerFields.value = {}
  }
)

watch(
  [() => props.isOpen, () => props.wishToEdit],
  ([open, wish]) => {
    if (open) {
      title.value = wish ? wish.title : ''
      priceInput.value = wish?.price ?? ''
      websiteUrl.value = wish?.websiteUrl ?? ''
      pictureUrl.value = wish?.pictureUrl ?? ''
      comment.value = wish?.comment ?? ''
      localErrors.value = {}
      dismissedServerFields.value = {}
    }
  },
  { immediate: true }
)

function clearFieldError(field: WishField): void {
  if (localErrors.value[field]) {
    delete localErrors.value[field]
  }
  dismissedServerFields.value[field] = true
}

function isValidHttpUrl(value: string): boolean {
  try {
    const url = new URL(value)
    return (url.protocol === 'http:' || url.protocol === 'https:') && url.hostname.includes('.')
  } catch {
    return false
  }
}

function validate(): boolean {
  localErrors.value = {}
  const trimmedTitle = title.value.trim()

  if (!trimmedTitle) {
    localErrors.value.title = 'Le titre du souhait est obligatoire.'
  } else if (trimmedTitle.length < 2) {
    localErrors.value.title = 'Le titre doit contenir au moins 2 caractères.'
  } else if (trimmedTitle.length > 255) {
    localErrors.value.title = 'Le titre ne peut pas dépasser 255 caractères.'
  }

  const trimmedPrice = String(priceInput.value ?? '').trim()
  if (trimmedPrice !== '') {
    const parsed = Number(trimmedPrice)
    if (Number.isNaN(parsed)) {
      localErrors.value.price = 'Le prix doit être un nombre valide.'
    } else if (parsed < 0) {
      localErrors.value.price = 'Le prix doit être positif ou nul.'
    }
  }

  const trimmedWebsite = websiteUrl.value.trim()
  if (trimmedWebsite !== '' && !isValidHttpUrl(trimmedWebsite)) {
    localErrors.value.websiteUrl = 'Le lien marchand doit être une URL valide (http:// ou https://).'
  }

  const trimmedPicture = pictureUrl.value.trim()
  if (trimmedPicture !== '' && !isValidHttpUrl(trimmedPicture)) {
    localErrors.value.pictureUrl = "L'URL de l'image doit être une URL valide (http:// ou https://)."
  }

  if (comment.value.trim().length > 2000) {
    localErrors.value.comment = 'Le commentaire ne peut pas dépasser 2000 caractères.'
  }

  return Object.keys(localErrors.value).length === 0
}

function handleSubmit(): void {
  if (!validate()) {
    return
  }

  const trimmedPrice = String(priceInput.value ?? '').trim()
  const trimmedWebsite = websiteUrl.value.trim()
  const trimmedPicture = pictureUrl.value.trim()
  const trimmedComment = comment.value.trim()

  emit('submit', {
    title: title.value.trim(),
    price: trimmedPrice === '' ? null : Number(trimmedPrice),
    websiteUrl: trimmedWebsite === '' ? null : trimmedWebsite,
    pictureUrl: trimmedPicture === '' ? null : trimmedPicture,
    comment: trimmedComment === '' ? null : trimmedComment,
  })
}

function handleClose(): void {
  if (!props.isSubmitting) {
    emit('close')
  }
}
</script>

<style scoped lang="scss" src="./WishModal.scss"></style>
