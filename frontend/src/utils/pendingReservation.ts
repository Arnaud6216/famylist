const STORAGE_KEY = 'famylist:pending-reservation'

export interface PendingReservation {
  token: string
  wishId: number
}

export function savePendingReservation(reservation: PendingReservation): void {
  sessionStorage.setItem(STORAGE_KEY, JSON.stringify(reservation))
}

export function readPendingReservation(): PendingReservation | null {
  const raw = sessionStorage.getItem(STORAGE_KEY)
  if (!raw) {
    return null
  }

  try {
    const parsed = JSON.parse(raw) as Partial<PendingReservation>
    if ('string' === typeof parsed.token && 'number' === typeof parsed.wishId) {
      return { token: parsed.token, wishId: parsed.wishId }
    }
  } catch {
    // Valeur corrompue (édition manuelle du storage, ancien format) : traitée comme absente.
  }

  return null
}

export function clearPendingReservation(): void {
  sessionStorage.removeItem(STORAGE_KEY)
}
