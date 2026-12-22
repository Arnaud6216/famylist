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
      <header class="shared-wish-card__header">
        <h2 class="shared-wish-card__title">{{ wish.title }}</h2>
        <span v-if="formattedPrice" class="shared-wish-card__price">
          {{ formattedPrice }}
        </span>
      </header>

      <span v-if="wish.reserved" class="shared-wish-card__badge" role="status">
        Réservé
      </span>

      <p v-if="wish.comment" class="shared-wish-card__comment">
        {{ wish.comment }}
      </p>

      <a
        v-if="wish.websiteUrl"
        :href="wish.websiteUrl"
        target="_blank"
        rel="noopener noreferrer"
        class="shared-wish-card__link"
      >
        Voir sur le site marchand ↗
      </a>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { SharedWish } from '@/types/sharedList'

const props = defineProps<{
  wish: SharedWish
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
