import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import FollowedListCard from '@/components/lists/FollowedListCard/FollowedListCard.vue'

describe('FollowedListCard', () => {
  const sampleList = {
    listId: 5,
    title: 'Anniversaire de Léo',
    description: "Des idées de cadeaux pour l'anniv",
    ownerLastName: 'Guevaer',
    wishCount: 1,
    token: 'share-abcdef0123456789abcdef0123456789',
  }

  function mountCard(props: Partial<{ list: typeof sampleList; isUnfollowing: boolean }> = {}) {
    return mount(FollowedListCard, {
      props: { list: sampleList, isUnfollowing: false, ...props },
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>', props: ['to'] },
        },
      },
    })
  }

  it('shows the owner badge, title, description and wish count', () => {
    const wrapper = mountCard()

    expect(wrapper.text()).toContain('Par GUEVAER')
    expect(wrapper.text()).toContain('Anniversaire de Léo')
    expect(wrapper.text()).toContain("Des idées de cadeaux pour l'anniv")
    expect(wrapper.text()).toContain('1 envie')
  })

  it('pluralizes the wish count when there is more than one', () => {
    const wrapper = mountCard({ list: { ...sampleList, wishCount: 3 } })

    expect(wrapper.text()).toContain('3 envies')
  })

  it('shows a placeholder when there is no description', () => {
    const wrapper = mountCard({ list: { ...sampleList, description: null } })

    expect(wrapper.text()).toContain('Aucune description renseignée.')
  })

  it('emits unfollow with the list token when the close button is clicked', async () => {
    const wrapper = mountCard()

    await wrapper.find('.followed-list-card__unfollow-btn').trigger('click')

    expect(wrapper.emitted('unfollow')?.[0]).toEqual([sampleList.token])
  })

  it('disables the unfollow button while unfollowing', () => {
    const wrapper = mountCard({ isUnfollowing: true })

    expect(wrapper.find('.followed-list-card__unfollow-btn').attributes('disabled')).toBeDefined()
  })
})
