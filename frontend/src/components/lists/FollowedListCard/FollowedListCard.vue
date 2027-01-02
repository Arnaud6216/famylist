<template>
  <article class="followed-list-card">
    <header class="followed-list-card__header">
      <span class="followed-list-card__badge">Par {{ list.ownerLastName.toUpperCase() }}</span>
      <button
        type="button"
        class="followed-list-card__unfollow-btn"
        :disabled="isUnfollowing"
        :aria-label="`Ne plus suivre « ${list.title} »`"
        @click="$emit('unfollow', list.token)"
      >
        ×
      </button>
    </header>

    <h2 class="followed-list-card__title">{{ list.title }}</h2>

    <p
      v-if="list.description"
      class="followed-list-card__description"
    >
      {{ list.description }}
    </p>
    <p
      v-else
      class="followed-list-card__description followed-list-card__description--empty"
    >
      Aucune description renseignée.
    </p>

    <p class="followed-list-card__wish-count">{{ wishCountLabel }}</p>

    <router-link :to="`/shared/${list.token}`" class="followed-list-card__open-btn">
      Consulter la liste →
    </router-link>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { FollowedList } from '@/types/followedList'

const props = defineProps<{
  list: FollowedList
  isUnfollowing: boolean
}>()

defineEmits<{
  unfollow: [token: string]
}>()

const wishCountLabel = computed(() =>
  props.list.wishCount > 1 ? `${props.list.wishCount} envies` : `${props.list.wishCount} envie`
)
</script>

<style scoped lang="scss" src="./FollowedListCard.scss"></style>
