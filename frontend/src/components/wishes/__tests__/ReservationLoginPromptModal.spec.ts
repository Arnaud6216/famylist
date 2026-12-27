import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import ReservationLoginPromptModal from '@/components/wishes/ReservationLoginPromptModal/ReservationLoginPromptModal.vue'

describe('ReservationLoginPromptModal', () => {
  function mountModal(isOpen: boolean) {
    return mount(ReservationLoginPromptModal, {
      props: { isOpen },
      global: {
        stubs: {
          'router-link': { template: '<a><slot /></a>', props: ['to'] },
        },
      },
    })
  }

  it('renders nothing when closed', () => {
    const wrapper = mountModal(false)

    expect(wrapper.find('.login-prompt-modal__overlay').exists()).toBe(false)
  })

  it('explains the login requirement and links to both login and register when open', () => {
    const wrapper = mountModal(true)

    expect(wrapper.find('.login-prompt-modal__overlay').exists()).toBe(true)
    expect(wrapper.text()).toContain('Connexion requise')

    const links = wrapper.findAll('a')
    expect(links.some((link) => 'Créer un compte' === link.text())).toBe(true)
    expect(links.some((link) => 'Se connecter' === link.text())).toBe(true)
  })

  it('emits close when clicking the cancel button', async () => {
    const wrapper = mountModal(true)

    await wrapper.find('.login-prompt-modal__cancel').trigger('click')

    expect(wrapper.emitted('close')).toHaveLength(1)
  })

  it('emits close when clicking the overlay backdrop', async () => {
    const wrapper = mountModal(true)

    await wrapper.find('.login-prompt-modal__overlay').trigger('click')

    expect(wrapper.emitted('close')).toHaveLength(1)
  })
})
