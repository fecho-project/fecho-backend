import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import { http } from '@/shared/api/http'
import { updateStreamToken } from '@/shared/api/stream'
import { usePlayerStore } from '@/stores/player'
import { useSyncStore } from '@/stores/sync'

const KEY = 'fecho-web.access-token'

export const useAuthStore = defineStore('auth', () => {
    const token = ref(localStorage.getItem(KEY) || '')
    const user = ref(null)
    const isLoggedIn = computed(() => token.value !== '')

    function setToken(newToken) {
        token.value = newToken
        localStorage.setItem(KEY, newToken)
        updateStreamToken(newToken)
    }

    function clear() {
        token.value = ''
        user.value = null
        localStorage.removeItem(KEY)
        updateStreamToken('')

        usePlayerStore().reset()
        useSyncStore().reset()
    }

    async function logout() {
        try {
            await http.post('/auth/logout')
        } catch {

        } finally {
            clear()
        }
    }

    async function fetchProfile() {
        const response = await http.get('/profile')
        user.value = response.data.data
    }

    return { token, user, isLoggedIn, setToken, clear, logout, fetchProfile }
})
