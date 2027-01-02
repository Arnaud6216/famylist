import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import CancelReservationModal from '@/components/wishes/CancelReservationModal/CancelReservationModal.vue'

describe('CancelReservationModal', () => {
  function mountModal(props: Partial<InstanceType<typeof CancelReservationModal>['$props']> = {}) {
    return mount(CancelReservationModal, {
      props: { isOpen: true, wishTitle: 'Livre SF', ...props },
    })
  }

  it('renders nothing when closed', () => {
    const wrapper = mountModal({ isOpen: false })

    expect(wrapper.find('.cancel-reservation-modal__overlay').exists()).toBe(false)
  })

  it('shows the targeted wish title when open', () => {
    const wrapper = mountModal()

    expect(wrapper.find('.cancel-reservation-modal__overlay').exists()).toBe(true)
    expect(wrapper.text()).toContain('Livre SF')
  })

  it('emits confirm when clicking the confirm button', async () => {
    const wrapper = mountModal()

    await wrapper.find('.cancel-reservation-modal__btn--danger').trigger('click')

    expect(wrapper.emitted('confirm')).toHaveLength(1)
  })

  it('emits close when clicking the retour button', async () => {
    const wrapper = mountModal()

    await wrapper.find('.cancel-reservation-modal__btn--cancel').trigger('click')

    expect(wrapper.emitted('close')).toHaveLength(1)
  })

  it('emits close when clicking the overlay backdrop', async () => {
    const wrapper = mountModal()

    await wrapper.find('.cancel-reservation-modal__overlay').trigger('click')

    expect(wrapper.emitted('close')).toHaveLength(1)
  })

  it('disables both buttons and shows a busy label while submitting', () => {
    const wrapper = mountModal({ isSubmitting: true })

    const confirmButton = wrapper.find('.cancel-reservation-modal__btn--danger')
    expect(confirmButton.attributes('disabled')).toBeDefined()
    expect(confirmButton.attributes('aria-busy')).toBe('true')
    expect(confirmButton.text()).toBe('Annulation...')
    expect(wrapper.find('.cancel-reservation-modal__btn--cancel').attributes('disabled')).toBeDefined()
  })

  it('ignores a backdrop click while submitting', async () => {
    const wrapper = mountModal({ isSubmitting: true })

    await wrapper.find('.cancel-reservation-modal__overlay').trigger('click')

    expect(wrapper.emitted('close')).toBeUndefined()
  })

  it('shows the error message when provided', () => {
    const wrapper = mountModal({ error: 'Cette réservation a déjà été annulée.' })

    expect(wrapper.find('.cancel-reservation-modal__alert').text()).toBe(
      'Cette réservation a déjà été annulée.'
    )
  })
})
