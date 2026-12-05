import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import WishCard from '@/components/wishes/WishCard/WishCard.vue'

describe('WishCard', () => {
  const sampleWish = {
    id: 1,
    title: 'Livre SF',
    comment: 'Édition reliée',
    price: '25.00',
    websiteUrl: 'https://example.com/livre-sf',
    pictureUrl: 'https://example.com/livre-sf.jpg',
    createdAt: '2026-12-05T10:00:00Z',
  }

  it('renders wish details with formatted price and secure external link', () => {
    const wrapper = mount(WishCard, {
      props: { wish: sampleWish },
    })

    expect(wrapper.find('.wish-card__title').text()).toBe('Livre SF')
    expect(wrapper.find('.wish-card__price').text()).toContain('25,00')
    expect(wrapper.find('.wish-card__comment').text()).toBe('Édition reliée')

    const link = wrapper.find('.wish-card__link')
    expect(link.attributes('href')).toBe('https://example.com/livre-sf')
    expect(link.attributes('target')).toBe('_blank')
    expect(link.attributes('rel')).toBe('noopener noreferrer')
  })

  it('emits edit and delete events when clicking action buttons', async () => {
    const wrapper = mount(WishCard, {
      props: { wish: sampleWish },
    })

    await wrapper.find('.wish-card__btn--edit').trigger('click')
    await wrapper.find('.wish-card__btn--delete').trigger('click')

    expect(wrapper.emitted('edit')?.[0]).toEqual([sampleWish])
    expect(wrapper.emitted('delete')?.[0]).toEqual([sampleWish])
  })
})
