<template>
  <article class="gift-list-card">
    <header class="gift-list-card__header">
      <h2 class="gift-list-card__title">
        <router-link
          :to="{ name: 'list-detail', params: { id: list.id } }"
          class="gift-list-card__title-link"
        >
          {{ list.title }}
        </router-link>
      </h2>
      <p class="gift-list-card__date">Créée le {{ formattedDate }}</p>
    </header>

    <p
      v-if="list.description"
      class="gift-list-card__description"
    >
      {{ list.description }}
    </p>
    <p
      v-else
      class="gift-list-card__description gift-list-card__description--empty"
    >
      Aucune description renseignée.
    </p>

    <footer class="gift-list-card__actions">
      <router-link
        :to="{ name: 'list-detail', params: { id: list.id } }"
        class="gift-list-card__btn gift-list-card__btn--open"
      >
        Ouvrir
      </router-link>
      <button
        type="button"
        class="gift-list-card__btn gift-list-card__btn--edit"
        @click="$emit('edit', list)"
      >
        Modifier
      </button>
      <button
        type="button"
        class="gift-list-card__btn gift-list-card__btn--delete"
        @click="$emit('delete', list)"
      >
        Supprimer
      </button>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { GiftList } from '@/types/giftList'

const props = defineProps<{
  list: GiftList
}>()

defineEmits<{
  edit: [list: GiftList]
  delete: [list: GiftList]
}>()

const formattedDate = computed(() => {
  try {
    const date = new Date(props.list.createdAt)
    return new Intl.DateTimeFormat('fr-FR', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }).format(date)
  } catch {
    return ''
  }
})
</script>

<style scoped lang="scss" src="./GiftListCard.scss"></style>
