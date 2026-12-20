import axios from 'axios'
import { useAuthStore } from '@/stores/auth'
import router from '../../router'
import { API_URL } from '@/shared/lib/config'

export const http = axios.create({
    baseURL: API_URL
})

http.interceptors.request.use((config) => {
    const auth = useAuthStore()

    if (auth.token) {
        config.headers.Authorization = `Bearer ${auth.token}`
    }

    return config
})

http.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            const auth = useAuthStore()
            auth.clear()
            router.push({ name: 'login' })
        }

        return Promise.reject(error)
    }
)
