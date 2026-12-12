export const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

export const authInputClass = (hasError: boolean, withToggle = false): string[] => [
  'w-full min-h-[40px] sm:min-h-[42px] pl-10 rounded-[var(--radius-input)] bg-[var(--color-bg)]/70 focus:bg-[var(--color-surface)] border text-[15px] text-[var(--color-ink)] placeholder:text-[var(--color-muted)]/75 hover:border-[var(--color-ink)]/35 focus:border-[var(--color-accent)] focus:ring-4 focus:ring-[var(--color-accent)]/12 focus:outline-none transition-ui',
  withToggle ? 'pr-16' : 'pr-3.5',
  hasError ? 'border-[var(--color-berry)]' : 'border-[var(--color-line-strong)]/80',
]
