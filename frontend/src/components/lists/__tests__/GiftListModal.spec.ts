import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import GiftListModal from '@/components/lists/GiftListModal/GiftListModal.vue'

describe('GiftListModal', () => {
  it('validates required title client-side without emitting submit', async () => {
    const wrapper = mount(GiftListModal, {
      props: { isOpen: true },
    })

    await wrapper.find('#gift-list-title').setValue('   ')
    await wrapper.find('form').trigger('submit.prevent')

    expect(wrapper.find('#gift-list-title-error').text()).toContain('obligatoire')
    expect(wrapper.emitted('submit')).toBeUndefined()
  })

  it('emits sanitized payload in create mode and pre-fills in edit mode', async () => {
    const wrapper = mount(GiftListModal, {
      props: { isOpen: true },
    })

    await wrapper.find('#gift-list-title').setValue('  Noël 2026  ')
    await wrapper.find('#gift-list-description').setValue('  Idées famille  ')
    await wrapper.find('form').trigger('submit.prevent')

    expect(wrapper.emitted('submit')?.[0]).toEqual([
      { title: 'Noël 2026', description: 'Idées famille' },
    ])

    await wrapper.setProps({
      listToEdit: {
        id: 2,
        title: 'Anniversaire',
        description: null,
        createdAt: '2026-12-01T10:00:00Z',
      },
    })

    const titleInput = wrapper.find<HTMLInputElement>('#gift-list-title')
    expect(titleInput.element.value).toBe('Anniversaire')
  })

  it('clears server field error when user types in the corresponding field', async () => {
    const wrapper = mount(GiftListModal, {
      props: {
        isOpen: true,
        serverFieldErrors: {
          title: ['Erreur serveur sur le titre.'],
        },
      },
    })

    expect(wrapper.find('#gift-list-title-error').text()).toBe('Erreur serveur sur le titre.')

    await wrapper.find('#gift-list-title').setValue('Noël 2026')
    expect(wrapper.find('#gift-list-title-error').exists()).toBe(false)
  })
})
