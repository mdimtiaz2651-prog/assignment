import axios from 'axios'

const client = axios.create({
  baseURL: '/api',
  headers: { Accept: 'application/json' },
})

client.interceptors.request.use((config) => {
  const token = localStorage.getItem('lumen_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

client.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('lumen_token')
      localStorage.removeItem('lumen_user')
      window.dispatchEvent(new CustomEvent('lumen:unauthorized'))
    }
    return Promise.reject(error)
  },
)

export function apiMessage(error, fallback = 'Something went wrong.') {
  return error?.response?.data?.message || error?.message || fallback
}

export function apiErrors(error) {
  return error?.response?.data?.errors || {}
}

export default client
