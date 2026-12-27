<template>
  <div
    v-if="isOpen"
    class="login-prompt-modal__overlay"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="login-prompt-title"
    @click.self="$emit('close')"
  >
    <div class="login-prompt-modal">
      <h2 id="login-prompt-title" class="login-prompt-modal__title">Connexion requise</h2>
      <p class="login-prompt-modal__message">
        Pour réserver ce cadeau et éviter qu'il ne soit offert en double, vous devez vous
        connecter ou créer un compte. Vous serez ramené·e directement ici pour valider votre
        réservation.
      </p>

      <div class="login-prompt-modal__actions">
        <router-link to="/register" class="login-prompt-modal__btn login-prompt-modal__btn--primary">
          Créer un compte
        </router-link>
        <router-link to="/login" class="login-prompt-modal__btn login-prompt-modal__btn--secondary">
          Se connecter
        </router-link>
      </div>

      <button type="button" class="login-prompt-modal__cancel" @click="$emit('close')">
        Annuler
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  isOpen: boolean
}>()

defineEmits<{
  close: []
}>()
</script>

<style scoped lang="scss" src="./ReservationLoginPromptModal.scss"></style>
