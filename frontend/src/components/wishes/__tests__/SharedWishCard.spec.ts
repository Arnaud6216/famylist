import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import SharedWishCard from '@/components/wishes/SharedWishCard/SharedWishCard.vue'

describe('SharedWishCard', () => {
  const sampleWish = {
    id: 1,
    title: 'Livre SF',
    comment: 'Édition reliée',
    price: '25.00',
    websiteUrl: 'https://example.com/livre-sf',
    pictureUrl: 'https://example.com/livre-sf.jpg',
    createdAt: '2026-12-05T10:00:00Z',
    reserved: false,
    reservedByMe: false,
  }

  it('shows a reserve button when the viewer can reserve an available wish', async () => {
    const wrapper = mount(SharedWishCard, {
      props: { wish: sampleWish, isOwner: false, isReserving: false },
    })

    const button = wrapper.find('.shared-wish-card__reserve-btn')
    expect(button.exists()).toBe(true)
    expect(button.text()).toBe('Réserver ce cadeau')
    expect(wrapper.find('.shared-wish-card__badge').exists()).toBe(false)

    await button.trigger('click')
    expect(wrapper.emitted('reserve')?.[0]).toEqual([sampleWish.id])
  })

  it('disables the reserve button and shows a busy label while reserving', () => {
    const wrapper = mount(SharedWishCard, {
      props: { wish: sampleWish, isOwner: false, isReserving: true },
    })

    const button = wrapper.find('.shared-wish-card__reserve-btn')
    expect(button.attributes('disabled')).toBeDefined()
    expect(button.attributes('aria-busy')).toBe('true')
    expect(button.text()).toBe('Réservation...')
  })

  it('shows a disabled button and a neutral badge when reserved by someone else', () => {
    const wrapper = mount(SharedWishCard, {
      props: {
        wish: { ...sampleWish, reserved: true, reservedByMe: false },
        isOwner: false,
        isReserving: false,
      },
    })

    const button = wrapper.find('.shared-wish-card__reserve-btn')
    expect(button.attributes('disabled')).toBeDefined()
    expect(button.text()).toBe('Déjà réservé')
    const badge = wrapper.find('.shared-wish-card__badge')
    expect(badge.text()).toBe('Réservé')
    expect(badge.classes()).not.toContain('shared-wish-card__badge--mine')
  })

  it('shows the "Réservé par vous" badge, without a cancel button, for the reserver', () => {
    const wrapper = mount(SharedWishCard, {
      props: {
        wish: { ...sampleWish, reserved: true, reservedByMe: true },
        isOwner: false,
        isReserving: false,
      },
    })

    expect(wrapper.find('.shared-wish-card__reserve-btn').exists()).toBe(false)
    const badge = wrapper.find('.shared-wish-card__badge--mine')
    expect(badge.text()).toBe('Réservé par vous')
    expect(wrapper.find('button').exists()).toBe(false)
  })

  it('hides the reserve button for the list owner', () => {
    const wrapper = mount(SharedWishCard, {
      props: { wish: sampleWish, isOwner: true, isReserving: false },
    })

    expect(wrapper.find('.shared-wish-card__reserve-btn').exists()).toBe(false)
  })

  it('shows the reserve button for a non-owner visitor regardless of authentication (#14)', () => {
    // SharedWishCard ignore l'authentification : c'est SharedListView qui décide, au clic,
    // d'ouvrir la modale de connexion ou de réserver directement (RG-CONSULT-05).
    const wrapper = mount(SharedWishCard, {
      props: { wish: sampleWish, isOwner: false, isReserving: false },
    })

    expect(wrapper.find('.shared-wish-card__reserve-btn').exists()).toBe(true)
  })
})
