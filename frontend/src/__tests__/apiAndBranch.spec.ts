import { AxiosError, AxiosHeaders } from 'axios'
import { afterEach, describe, expect, it, vi } from 'vitest'
import {
  ACTIVE_BRANCH_STORAGE_KEY,
  extractApiErrorMessage,
  getActiveBranchHeader,
} from '@/services/api'

function createFakeStorage(initial: Record<string, string> = {}) {
  const store = new Map<string, string>(Object.entries(initial))
  return {
    getItem: (key: string) => store.get(key) ?? null,
    setItem: (key: string, val: string) => store.set(key, String(val)),
    removeItem: (key: string) => store.delete(key),
    clear: () => store.clear(),
  }
}

describe('getActiveBranchHeader', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('returns valid numeric branch IDs or "all", and ignores invalid values', () => {
    const ls = createFakeStorage({ [ACTIVE_BRANCH_STORAGE_KEY]: 'all' })
    vi.stubGlobal('window', { localStorage: ls })
    vi.stubGlobal('localStorage', ls)

    expect(getActiveBranchHeader()).toBe('all')

    ls.setItem(ACTIVE_BRANCH_STORAGE_KEY, '2')
    expect(getActiveBranchHeader()).toBe('2')

    ls.setItem(ACTIVE_BRANCH_STORAGE_KEY, '0')
    expect(getActiveBranchHeader()).toBeNull()

    ls.setItem(ACTIVE_BRANCH_STORAGE_KEY, 'invalid-branch')
    expect(getActiveBranchHeader()).toBeNull()
  })
})

describe('extractApiErrorMessage', () => {
  it('formats 429 rate-limit responses cleanly using Retry-After seconds', () => {
    const err = new AxiosError('Too Many Requests', 'ERR_BAD_REQUEST', undefined, undefined, {
      status: 429,
      statusText: 'Too Many Requests',
      headers: { 'retry-after': '42' },
      config: { headers: new AxiosHeaders() },
      data: { message: 'Too Many Attempts.' },
    })

    expect(extractApiErrorMessage(err, 'Fallback')).toBe(
      'Too many requests. Please wait 42 seconds before trying again.',
    )
  })

  it('extracts first Laravel 422 validation field message', () => {
    const err = new AxiosError('Unprocessable', 'ERR_BAD_REQUEST', undefined, undefined, {
      status: 422,
      statusText: 'Unprocessable Content',
      headers: {},
      config: { headers: new AxiosHeaders() },
      data: {
        message: 'Validation failed.',
        errors: { password: ['The password must be at least 8 characters.'] },
      },
    })

    expect(extractApiErrorMessage(err, 'Fallback')).toBe(
      'The password must be at least 8 characters.',
    )
  })

  it('returns friendly offline fallback when no HTTP response exists', () => {
    const err = new AxiosError('Network Error', 'ERR_NETWORK')
    expect(extractApiErrorMessage(err, 'Fallback')).toContain('Cannot connect right now')
  })
})
