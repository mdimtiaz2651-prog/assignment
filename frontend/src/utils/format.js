const currency = new Intl.NumberFormat('en-US', {
  style: 'currency',
  currency: 'USD',
  maximumFractionDigits: 2,
})

export function money(value) {
  return currency.format(Number(value || 0))
}

export function shortDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(value))
}

export function titleCase(value = '') {
  return value.replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase())
}

export function firstError(errors, field) {
  const value = errors?.[field]
  return Array.isArray(value) ? value[0] : value || ''
}
