<script setup>
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import { t } from '@/i18n'

defineProps({
  title: { type: String, required: true },
  text: { type: String, default: '' },
  confirmText: { type: String, default: '' },
  danger: { type: Boolean, default: false },
  busy: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['confirm', 'cancel'])
</script>

<template>
  <BaseModal :title="title" @close="emit('cancel')">
    <p class="text">{{ text }}</p>
    <p v-if="error" class="error">{{ error }}</p>

    <template #footer>
      <BaseButton :disabled="busy" @click="emit('cancel')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton
        :variant="danger ? 'danger' : 'primary'"
        :disabled="busy"
        @click="emit('confirm')"
      >
        {{ busy ? t('common.wait') : (confirmText || t('common.confirm')) }}
      </BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.text {
  margin: 0 0 4px;
  font-size: 12.5px;
  line-height: 1.6;
  color: var(--dim);
}

.error {
  margin: 8px 0 0;
  font-size: 12.5px;
  color: var(--warn);
}
</style>
