<template>
  <div
    v-if="isOpen"
    class="cancel-reservation-modal__overlay"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="cancel-reservation-title"
    @click.self="handleClose"
  >
    <div class="cancel-reservation-modal">
      <h2 id="cancel-reservation-title" class="cancel-reservation-modal__title">
        Annuler cette réservation ?
      </h2>
      <p class="cancel-reservation-modal__message">
        <strong>« {{ wishTitle }} »</strong> redeviendra immédiatement disponible pour les autres
        proches.
      </p>

      <div v-if="error" class="cancel-reservation-modal__alert" role="alert">
        {{ error }}
      </div>

      <div class="cancel-reservation-modal__actions">
        <button
          type="button"
          class="cancel-reservation-modal__btn cancel-reservation-modal__btn--cancel"
          :disabled="isSubmitting"
          @click="handleClose"
        >
          Retour
        </button>
        <button
          type="button"
          class="cancel-reservation-modal__btn cancel-reservation-modal__btn--danger"
          :disabled="isSubmitting"
          :aria-busy="isSubmitting"
          @click="$emit('confirm')"
        >
          {{ isSubmitting ? 'Annulation...' : 'Annuler la réservation' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    isOpen: boolean
    wishTitle: string
    isSubmitting?: boolean
    error?: string | null
  }>(),
  {
    isSubmitting: false,
    error: null,
  }
)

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

<style scoped lang="scss" src="./CancelReservationModal.scss"></style>
