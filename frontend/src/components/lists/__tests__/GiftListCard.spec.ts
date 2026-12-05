import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import GiftListCard from '@/components/lists/GiftListCard/GiftListCard.vue'

describe('GiftListCard', () => {
  const sampleList = {
    id: 1,
    title: 'Noël 2026',
    description: 'Cadeaux pour toute la famille',
    createdAt: '2026-12-01T10:00:00Z',
  }

  it('renders list title, description and formatted date', () => {
    const wrapper = mount(GiftListCard, {
      props: { list: sampleList },
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    expect(wrapper.find('.gift-list-card__title').text()).toBe('Noël 2026')
    expect(wrapper.find('.gift-list-card__description').text()).toBe('Cadeaux pour toute la famille')
    expect(wrapper.find('.gift-list-card__date').text()).toContain('décembre 2026')
    expect(wrapper.find('.gift-list-card__btn--open').text()).toBe('Ouvrir')
  })

  it('emits edit and delete events when clicking action buttons', async () => {
    const wrapper = mount(GiftListCard, {
      props: { list: sampleList },
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    })

    await wrapper.find('.gift-list-card__btn--edit').trigger('click')
    await wrapper.find('.gift-list-card__btn--delete').trigger('click')

    expect(wrapper.emitted('edit')?.[0]).toEqual([sampleList])
    expect(wrapper.emitted('delete')?.[0]).toEqual([sampleList])
  })
})
