<script setup>
    import { ref } from 'vue'
    import { useAuthStore } from '@/stores/auth'
    import { http } from '@/shared/api/http'
    import { useRouter } from 'vue-router'
    import BaseField from '@/shared/ui/BaseField.vue'
    import AppLogo from '@/shared/ui/AppLogo.vue'
    import { t } from '@/i18n'

    const auth = useAuthStore()
    const router = useRouter()

    const login = ref('')
    const password = ref('')
    const error = ref('')
    const busy = ref(false)

    async function submit() {
        error.value = ''
        busy.value = true

        try {
            const response = await http.post('/auth/login', {
                login: login.value,
                password: password.value
            })
            auth.setToken(response.data.token)
            auth.fetchProfile()
            router.push({ name: 'music' })
        } catch (e) {
            error.value = e.response?.data?.message ?? t('common.serverError')
        } finally {
            busy.value = false
        }
    }
</script>

<template>
    <div class="screen">
        <div class="box">
        <AppLogo class="logo" />

        <form class="card" @submit.prevent="submit">
            <BaseField v-model="login" :label="t('login.login')" autocomplete="username" />
            <BaseField v-model="password" :label="t('login.password')" type="password" autocomplete="current-password" />

            <div class="error">
                <p v-if="error">{{ error }}</p>
            </div>

            <button class="submit" :disabled="busy">
                {{ busy ? t('login.submitting') : t('login.submit') }}
            </button>
        </form>
        </div>
    </div>
</template>

<style scoped lang="scss">
    .screen {
        height: 100%;
        display: grid;
        place-items: center;
    }

    .box {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 26px;
    }

    .box .logo { font-size: 38px; }

    .card {
        width: 320px;
        display: flex;
        flex-direction: column;
        gap: 14px;
        padding: 26px;
        border: 1px solid var(--line);
        border-radius: 12px;
    }

    label {
        display: grid;
        gap: 7px;

        span {
            font-size: 11.5px;
            color: var(--muted);
        }

        input {
            height: 36px;
            padding: 0 12px;
            background: var(--control);
            border: 1px solid var(--line);
            border-radius: var(--radius);

            &:focus {
            outline: none;
            border-color: var(--accent-line);
            }
        }
    }

    .error {
        height: 15px;
        display: flex;
        justify-content: center;
        align-items: flex-end;

        p {
            margin: 0;
            font-size: 12.5px;
            color: var(--warn);
            text-align: center;
        }
    }

    .submit {
        height: 36px;
        border-radius: var(--radius);
        background: var(--accent);
        color: var(--on-accent);

        &:disabled {
            opacity: .5;
            cursor: default;
        }
    }
</style>
