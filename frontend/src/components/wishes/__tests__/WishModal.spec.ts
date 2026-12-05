import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import WishModal from '@/components/wishes/WishModal/WishModal.vue'

describe('WishModal', () => {
  it('rejects negative price client-side with the expected message', async () => {
    const wrapper = mount(WishModal, {
      props: { isOpen: true },
    })

    await wrapper.find('#wish-title').setValue('Livre SF')
    await wrapper.find('#wish-price').setValue('-15')
    await wrapper.find('form').trigger('submit.prevent')

    expect(wrapper.find('#wish-price-error').text()).toBe('Le prix doit être positif ou nul.')
    expect(wrapper.emitted('submit')).toBeUndefined()
  })

  it('rejects invalid website URL and clears server errors on typing', async () => {
    const wrapper = mount(WishModal, {
      props: {
        isOpen: true,
        serverFieldErrors: {
          title: ['Erreur serveur titre.'],
        },
      },
    })

    expect(wrapper.find('#wish-title-error').text()).toBe('Erreur serveur titre.')
    await wrapper.find('#wish-title').setValue('Livre SF')
    expect(wrapper.find('#wish-title-error').exists()).toBe(false)

    await wrapper.find('#wish-website-url').setValue('javascript:alert(1)')
    await wrapper.find('form').trigger('submit.prevent')

    expect(wrapper.find('#wish-website-error').text()).toContain('URL valide')
    expect(wrapper.emitted('submit')).toBeUndefined()
  })

  it('emits normalized payload for valid wish submission', async () => {
    const wrapper = mount(WishModal, {
      props: { isOpen: true },
    })

    await wrapper.find('#wish-title').setValue('  Écharpe en laine  ')
    await wrapper.find('#wish-price').setValue('25.5')
    await wrapper.find('#wish-website-url').setValue('https://example.com/echarpe')
    await wrapper.find('form').trigger('submit.prevent')

    expect(wrapper.emitted('submit')?.[0]).toEqual([
      {
        title: 'Écharpe en laine',
        price: 25.5,
        websiteUrl: 'https://example.com/echarpe',
        pictureUrl: null,
        comment: null,
      },
    ])
  })
})
