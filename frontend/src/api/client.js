import axios from 'axios'

const isWorkHost = window.location.hostname.includes('prod-runtime.all-hands.dev')
const baseURL = import.meta.env.VITE_API_URL
  || (isWorkHost ? `${window.location.origin.replace('work-2', 'work-1')}/api` : '/api')

const api = axios.create({
  baseURL,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('phd_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && localStorage.getItem('phd_token')) {
      window.dispatchEvent(new CustomEvent('auth:expired'))
    }
    return Promise.reject(error)
  },
)

export function apiMessage(error, fallback = 'Something went wrong.') {
  const data = error?.response?.data
  if (!data) return fallback
  if (data.errors) {
    const first = Object.values(data.errors)[0]
    if (Array.isArray(first) && first.length) return first[0]
  }
  return data.message || fallback
}

export default api
