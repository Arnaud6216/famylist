<template>
  <article class="shared-wish-card">
    <div v-if="wish.pictureUrl && !imageLoadFailed" class="shared-wish-card__media">
      <img
        :src="wish.pictureUrl"
        :alt="wish.title"
        class="shared-wish-card__image"
        loading="lazy"
        @error="imageLoadFailed = true"
      />
    </div>

    <div class="shared-wish-card__body">
      <span
        v-if="wish.reservedByMe"
        class="shared-wish-card__badge shared-wish-card__badge--mine"
        role="status"
      >
        Réservé par vous
      </span>
      <span v-else-if="wish.reserved" class="shared-wish-card__badge" role="status">
        Réservé
      </span>

      <header class="shared-wish-card__header">
        <h2 class="shared-wish-card__title">{{ wish.title }}</h2>
        <span v-if="formattedPrice" class="shared-wish-card__price">
          {{ formattedPrice }}
        </span>
      </header>

      <p v-if="wish.comment" class="shared-wish-card__comment">
        {{ wish.comment }}
      </p>
    </div>

    <footer v-if="wish.websiteUrl || !isOwner" class="shared-wish-card__actions">
      <a
        v-if="wish.websiteUrl"
        :href="wish.websiteUrl"
        target="_blank"
        rel="noopener noreferrer"
        class="shared-wish-card__link"
      >
        Voir l'article ↗
      </a>

      <button
        v-if="!isOwner && !wish.reserved"
        type="button"
        class="shared-wish-card__reserve-btn"
        :disabled="isReserving"
        :aria-busy="isReserving"
        @click="$emit('reserve', wish.id)"
      >
        {{ isReserving ? 'Réservation...' : 'Réserver ce cadeau' }}
      </button>
      <button
        v-else-if="!isOwner && wish.reserved && wish.reservedByMe"
        type="button"
        class="shared-wish-card__reserve-btn shared-wish-card__reserve-btn--cancel"
        :disabled="isCancelling"
        :aria-busy="isCancelling"
        @click="$emit('cancel-reservation', wish.id)"
      >
        {{ isCancelling ? 'Annulation...' : 'Annuler ma réservation' }}
      </button>
      <button
        v-else-if="!isOwner && wish.reserved"
        type="button"
        class="shared-wish-card__reserve-btn shared-wish-card__reserve-btn--disabled"
        disabled
      >
        Déjà réservé
      </button>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { SharedWish } from '@/types/sharedList'

const props = defineProps<{
  wish: SharedWish
  isOwner: boolean
  isReserving: boolean
  isCancelling: boolean
}>()

defineEmits<{
  reserve: [wishId: number]
  'cancel-reservation': [wishId: number]
}>()

const imageLoadFailed = ref<boolean>(false)

watch(
  () => props.wish.pictureUrl,
  () => {
    imageLoadFailed.value = false
  }
)

const formattedPrice = computed(() => {
  if (props.wish.price === null || props.wish.price === '') {
    return null
  }

  const numericPrice = Number(props.wish.price)
  if (Number.isNaN(numericPrice)) {
    return null
  }

  return new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR',
  }).format(numericPrice)
})
</script>

<style scoped lang="scss" src="./SharedWishCard.scss"></style>
