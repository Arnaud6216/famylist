import { describe, it, expect, beforeEach } from 'vitest'
import {
  savePendingReservation,
  readPendingReservation,
  clearPendingReservation,
} from '@/utils/pendingReservation'

describe('pendingReservation', () => {
  beforeEach(() => {
    sessionStorage.clear()
  })

  it('returns null when nothing is stored', () => {
    expect(readPendingReservation()).toBeNull()
  })

  it('round-trips a saved reservation', () => {
    savePendingReservation({ token: 'share-abc', wishId: 21 })

    expect(readPendingReservation()).toEqual({ token: 'share-abc', wishId: 21 })
  })

  it('clears the stored reservation', () => {
    savePendingReservation({ token: 'share-abc', wishId: 21 })
    clearPendingReservation()

    expect(readPendingReservation()).toBeNull()
  })

  it('treats a malformed stored value as absent', () => {
    sessionStorage.setItem('famylist:pending-reservation', '{"not":"valid"}')

    expect(readPendingReservation()).toBeNull()
  })

  it('treats unparsable JSON as absent', () => {
    sessionStorage.setItem('famylist:pending-reservation', 'not json at all')

    expect(readPendingReservation()).toBeNull()
  })
})
