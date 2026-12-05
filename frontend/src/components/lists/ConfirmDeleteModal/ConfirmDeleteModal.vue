<template>
  <div
    v-if="isOpen"
    class="confirm-modal__overlay"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="confirm-delete-title"
    @click.self="handleClose"
  >
    <div class="confirm-modal">
      <h2 id="confirm-delete-title" class="confirm-modal__title">
        {{ title }}
      </h2>
      <p class="confirm-modal__message">
        Vous êtes sur le point de supprimer définitivement {{ itemLabel }}
        <strong>« {{ displayedItemTitle }} »</strong>.
      </p>
      <p class="confirm-modal__warning">
        {{ warning }}
      </p>

      <div
        v-if="error"
        class="confirm-modal__alert"
        role="alert"
      >
        {{ error }}
      </div>

      <div class="confirm-modal__actions">
        <button
          type="button"
          class="confirm-modal__btn confirm-modal__btn--cancel"
          :disabled="isSubmitting"
          @click="handleClose"
        >
          Annuler
        </button>
        <button
          type="button"
          class="confirm-modal__btn confirm-modal__btn--danger"
          :disabled="isSubmitting"
          :aria-busy="isSubmitting"
          @click="$emit('confirm')"
        >
          {{ isSubmitting ? 'Suppression...' : 'Confirmer la suppression' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    isOpen: boolean
    itemTitle?: string
    listTitle?: string
    title?: string
    itemLabel?: string
    warning?: string
    isSubmitting?: boolean
    error?: string | null
  }>(),
  {
    itemTitle: undefined,
    listTitle: undefined,
    title: 'Supprimer cette liste ?',
    itemLabel: 'la liste',
    warning:
      'Cette action est irréversible : tous les souhaits associés à cette liste seront également supprimés.',
    isSubmitting: false,
    error: null,
  }
)

const displayedItemTitle = computed(() => props.itemTitle ?? props.listTitle ?? '')

const emit = defineEmits<{
  close: []
  confirm: []
}>()

function handleClose(): void {
  if (!props.isSubmitting) {
    emit('close')
  }
}
</script>

<style scoped lang="scss" src="./ConfirmDeleteModal.scss"></style>
