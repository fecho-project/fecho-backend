<script setup>
import { computed, ref } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue';
import { http } from '@/shared/api/http'
import { useAuthStore } from '@/stores/auth'
import BaseField from '@/shared/ui/BaseField.vue';
import CoverPicker from '@/components/CoverPicker.vue'
import { setAvatar, removeAvatar } from '@/shared/api/covers'
import { t } from '@/i18n'

async function changeAvatar(file) {
    await setAvatar(file)
    await auth.fetchProfile()
}

async function resetAvatar() {
    await removeAvatar()
    await auth.fetchProfile()
}

const emit = defineEmits(['close'])
const auth = useAuthStore()

const form = ref({
    nickname: auth.user?.nickname ?? '',
    login: auth.user?.login ?? '',
    password: '',
    password_confirmation: '',
})

const errors = ref({})
const busy = ref(false)

async function save() {
    errors.value = {}
    busy.value = true

    const payload = {
        nickname: form.value.nickname,
        login: form.value.login
    }

    if (form.value.password) {
        payload.password = form.value.password
        payload.password_confirmation = form.value.password_confirmation
    }

    try {
        await http.put('/profile', payload)
        auth.fetchProfile()
        emit('close')
    } catch (e) {
        if (e.response?.status == 422) {
            errors.value = e.response.data.errors
        } else {
            errors.value = { general: [t('common.saveFailed')] }
        }
    } finally {
        busy.value = false
    }
}
</script>

<template>
    <BaseModal :title="t('profile.title')" @close="emit('close')">
        <CoverPicker
            :cover-id="auth.user?.avatar_id"
            icon="user-round"
            round
            :change="changeAvatar"
            :remove="resetAvatar"
        />

        <BaseField v-model="form.nickname" :label="t('profile.nickname')" :error="errors.nickname?.[0]" />
        <BaseField v-model="form.login" :label="t('login.login')" :error="errors.login?.[0]" />
        <BaseField v-model="form.password" :label="t('login.password')" :error="errors.password?.[0]" :placeholder="t('profile.passwordHint')" />
        <BaseField v-model="form.password_confirmation" :label="t('profile.passwordRepeat')" />

        <p v-if="errors.general" class="general">{{ errors.general[0] }}</p>

        <template #footer>
            <button class="ghost" @click="emit('close')">{{ t('common.cancel') }}</button>
            <button class="save" :disabled="busy" @click="save">
                {{ busy ? t('profile.saving') : t('common.save') }}
            </button>
</template>
    </BaseModal>
</template>

<style scoped lang="scss">
    .general {
        margin: 0 0 8px;
        font-size: 12.5px;
        color: var(--warn);
    }

    .ghost {
        height: 34px;
        padding: 0 14px;
        border-radius: var(--radius);
        border: 1px solid var(--line);
        color: var(--dim);

        &:hover { color: var(--text); }
    }

    .save {
        height: 34px;
        padding: 0 14px;
        border-radius: var(--radius);
        background: var(--accent);
        color: var(--on-accent);

        &:disabled { opacity: .5; cursor: default; }
    }
</style>
