<script setup>
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import SpectrumSettings from '@/features/spectrum/SpectrumSettings.vue'
import BaseField from '@/shared/ui/BaseField.vue'
import BaseSelect from '@/shared/ui/BaseSelect.vue'
import { ref, computed } from 'vue'
import { http } from '@/shared/api/http'
import { useAuthStore } from '@/stores/auth'
import { useAppearanceStore, ACCENTS, DEFAULT_ACCENT } from '@/stores/appearance'
import { t, locale, LOCALES } from '@/i18n'

const emit = defineEmits(['close'])

const auth = useAuthStore()
const appearance = useAppearanceStore()
const look = appearance.settings

const language = computed({
  get: () => locale.value,
  set: (value) => { locale.value = value },
})
const languageOptions = LOCALES.map((l) => ({ value: l.id, label: l.label }))
const themeOptions = computed(() => [
  { value: 'dark', label: t('settings.dark') },
  { value: 'light', label: t('settings.light') },
])

const logoText = ref(auth.user?.logo_text ?? '')
const logoError = ref('')
const logoBusy = ref(false)

const logoChanged = computed(() => logoText.value.trim() !== (auth.user?.logo_text ?? ''))

async function saveLogo() {
  if (!logoChanged.value || logoBusy.value) return

  logoBusy.value = true
  logoError.value = ''

  try {
    await http.put('/profile', { logo_text: logoText.value.trim() || null })
    await auth.fetchProfile()
    logoText.value = auth.user?.logo_text ?? ''
  } catch (e) {
    logoError.value = e.response?.data?.errors?.logo_text?.[0] ?? t('common.saveFailed')
  } finally {
    logoBusy.value = false
  }
}
</script>

<template>
  <BaseModal :title="t('settings.title')" @close="emit('close')">
    <section class="section">
      <h3>{{ t('settings.appearance') }}</h3>

      <div class="row">
        <span class="label">{{ t('settings.language') }}</span>
        <BaseSelect v-model="language" :options="languageOptions" />
      </div>

      <div class="row">
        <span class="label">{{ t('settings.theme') }}</span>
        <BaseSelect v-model="look.theme" :options="themeOptions" />
      </div>

      <div class="row">
        <span class="label">{{ t('settings.accent') }}</span>
        <div class="accent">
          <button
            v-for="color in ACCENTS"
            :key="color"
            type="button"
            class="dot"
            :class="{ on: look.accent.toLowerCase() === color }"
            :style="{ background: color }"
            :title="color"
            @click="look.accent = color"
          />
          <label class="dot custom" :title="t('settings.customColor')" :class="{ on: !ACCENTS.includes(look.accent.toLowerCase()) }">
            <input v-model="look.accent" type="color">
          </label>
          <button
            type="button"
            class="reset"
            :disabled="look.accent.toLowerCase() === DEFAULT_ACCENT"
            @click="appearance.resetAccent()"
          >
            {{ t('common.reset') }}
          </button>
        </div>
      </div>
    </section>

    <section class="section">
      <h3>{{ t('settings.logo') }}</h3>

      <form class="logo-form" @submit.prevent="saveLogo">
        <BaseField v-model="logoText" placeholder="fecho" :error="logoError" class="logo-field" />
        <BaseButton :disabled="!logoChanged || logoBusy" @click="saveLogo">
          {{ logoBusy ? t('common.saving') : t('common.save') }}
        </BaseButton>
      </form>
      <p class="note">{{ t('settings.logoNote') }}</p>
    </section>

    <section class="section">
      <h3>{{ t('settings.background') }}</h3>
      <SpectrumSettings />
    </section>

    <template #footer>
      <BaseButton variant="primary" @click="emit('close')">{{ t('common.done') }}</BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.row {
  display: grid;
  grid-template-columns: 80px minmax(0, 1fr);
  align-items: center;
  gap: 12px;

  & + .row { margin-top: 12px; }

  .label {
    font-size: 12.5px;
    color: var(--dim);
  }
}

.accent {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 7px;
}

.dot {
  position: relative;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  border: 2px solid transparent;
  box-shadow: 0 0 0 1px var(--line);

  &.on { box-shadow: 0 0 0 2px var(--surface), 0 0 0 4px var(--text); }

  &.custom {
    background: conic-gradient(#ef4d5a, #f2b632, #3fbf5f, #19b39b, #4f8cff, #9466ff, #ff5fa2, #ef4d5a);
    cursor: pointer;
    overflow: hidden;

    input {
      position: absolute;
      inset: 0;
      opacity: 0;
      cursor: pointer;
    }
  }
}

.reset {
  margin-left: auto;
  font-size: 12px;
  color: var(--muted);

  &:hover:not(:disabled) { color: var(--text); }
  &:disabled { opacity: .45; cursor: default; }
}

.section + .section {
  margin-top: 20px;
}

.logo-form {
  display: flex;
  align-items: flex-start;
  gap: 8px;
}

.logo-field {
  flex: 1;
  margin-bottom: 0;
}

.note {
  margin: 8px 0 0;
  font-size: 11.5px;
  line-height: 1.5;
  color: var(--muted);
}

.section h3 {
  margin: 0 0 12px;
  font-size: 11.5px;
  font-weight: 400;
  color: var(--muted);
}
</style>
