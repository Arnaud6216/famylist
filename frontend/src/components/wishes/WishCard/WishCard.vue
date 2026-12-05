<template>
  <article class="wish-card">
    <div v-if="wish.pictureUrl && !imageLoadFailed" class="wish-card__media">
      <img
        :src="wish.pictureUrl"
        :alt="wish.title"
        class="wish-card__image"
        loading="lazy"
        @error="imageLoadFailed = true"
      />
    </div>

    <div class="wish-card__body">
      <header class="wish-card__header">
        <h2 class="wish-card__title">{{ wish.title }}</h2>
        <span v-if="formattedPrice" class="wish-card__price">
          {{ formattedPrice }}
        </span>
      </header>

      <p v-if="wish.comment" class="wish-card__comment">
        {{ wish.comment }}
      </p>

      <a
        v-if="wish.websiteUrl"
        :href="wish.websiteUrl"
        target="_blank"
        rel="noopener noreferrer"
        class="wish-card__link"
      >
        Voir sur le site marchand ↗
      </a>
    </div>

    <footer class="wish-card__actions">
      <button
        type="button"
        class="wish-card__btn wish-card__btn--edit"
        @click="$emit('edit', wish)"
      >
        Modifier
      </button>
      <button
        type="button"
        class="wish-card__btn wish-card__btn--delete"
        @click="$emit('delete', wish)"
      >
        Supprimer
      </button>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { Wish } from '@/types/wish'

const props = defineProps<{
  wish: Wish
}>()

defineEmits<{
  edit: [wish: Wish]
  delete: [wish: Wish]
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

<style scoped lang="scss" src="./WishCard.scss"></style>
