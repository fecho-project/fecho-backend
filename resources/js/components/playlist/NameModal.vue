<script setup>
import { ref, computed } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseField from '@/shared/ui/BaseField.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import { t } from '@/i18n'

const props = defineProps({
  title: { type: String, required: true },
  initial: { type: String, default: '' },
  placeholder: { type: String, default: '' },
  hint: { type: String, default: '' },
  submitText: { type: String, default: '' },
  save: { type: Function, required: true },
})

const emit = defineEmits(['close'])

const name = ref(props.initial)
const error = ref('')
const busy = ref(false)

const canSave = computed(() => name.value.trim() !== '' && !busy.value)

async function submit() {
  if (!canSave.value) return

  error.value = ''
  busy.value = true

  try {
    await props.save(name.value.trim())
    emit('close')
  } catch (e) {
    error.value = e.response?.data?.errors?.name?.[0]
      ?? e.response?.data?.message
      ?? t('common.saveFailed')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <BaseModal :title="title" @close="emit('close')">
    <form @submit.prevent="submit">
      <BaseField v-model="name" :label="t('common.name')" :placeholder="placeholder" :error="error" />
    </form>

    <p v-if="hint" class="hint">{{ hint }}</p>

    <template #footer>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="!canSave" @click="submit">
        {{ busy ? t('common.saving') : (submitText || t('common.save')) }}
      </BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.hint {
  margin: -4px 0 0;
  font-size: 11.5px;
  line-height: 1.55;
  color: var(--muted);
}
</style>
