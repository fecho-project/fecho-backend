<script setup>
import { ref, computed } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseField from '@/shared/ui/BaseField.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue'
import TagPill from '@/shared/ui/TagPill.vue'
import Icon from '@/shared/ui/Icon.vue'
import { useTagsStore } from '@/stores/tags'
import { t } from '@/i18n'

const props = defineProps({
  tag: { type: Object, default: null },
})

const emit = defineEmits(['close', 'show'])

const tags = useTagsStore()

const name = ref(props.tag?.name ?? '')
const color = ref(props.tag?.color ?? '#9466ff')
const errors = ref({})
const busy = ref(false)

const step = ref('form')
const deleteBusy = ref(false)
const deleteError = ref('')

const canSave = computed(() => name.value.trim() !== '' && !busy.value)

async function save() {
  if (!canSave.value) return

  errors.value = {}
  busy.value = true

  try {
    if (props.tag) await tags.update(props.tag.id, name.value.trim(), color.value)
    else await tags.create(name.value.trim(), color.value)

    emit('close')
  } catch (e) {
    errors.value = e.response?.status === 422
      ? e.response.data.errors
      : { general: [t('common.saveFailed')] }
  } finally {
    busy.value = false
  }
}

async function confirmDelete() {
  deleteBusy.value = true
  deleteError.value = ''

  try {
    await tags.remove(props.tag.id)
    emit('close')
  } catch (e) {
    deleteError.value = t('common.deleteFailed')
  } finally {
    deleteBusy.value = false
  }
}
</script>

<template>
  <BaseModal v-if="step === 'form'" :title="tag ? t('tags.tag') : t('tags.newTag')" @close="emit('close')">
    <form @submit.prevent="save">
      <BaseField
        v-model="name"
        :label="t('common.name')"
        :placeholder="t('tags.placeholder')"
        :error="errors.name?.[0]"
      />

      <div class="color">
        <span class="label">{{ t('common.color') }}</span>
        <div class="color-row">
          <input v-model="color" type="color" class="picker">
          <TagPill :name="name.trim() || t('tags.preview')" :color="color" />
        </div>
        <em v-if="errors.color" class="error">{{ errors.color[0] }}</em>
      </div>
    </form>

    <BaseButton v-if="tag" class="show" @click="emit('show', tag)">
      <Icon name="music" />
      {{ t('tags.showTracks') }}
    </BaseButton>

    <p v-if="errors.general" class="error">{{ errors.general[0] }}</p>

    <template #footer>
      <BaseButton v-if="tag" variant="danger" class="delete" @click="step = 'confirm'">
        {{ t('common.delete') }}
      </BaseButton>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="!canSave" @click="save">
        {{ busy ? t('common.saving') : t('common.save') }}
      </BaseButton>
</template>
  </BaseModal>

  <ConfirmDialog
    v-else
    :title="t('tags.deleteTitle')"
    :text="t('tags.deleteText', { name: tag.name })"
    :confirm-text="t('common.delete')"
    danger
    :busy="deleteBusy"
    :error="deleteError"
    @confirm="confirmDelete"
    @cancel="step = 'form'"
  />
</template>

<style scoped lang="scss">
.color {
  display: grid;
  gap: 7px;
  margin-bottom: 14px;
}

.label {
  font-size: 11.5px;
  color: var(--muted);
}

.color-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.picker {
  width: 44px;
  height: 36px;
  padding: 3px;
  background: var(--control);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  cursor: pointer;

  &::-webkit-color-swatch-wrapper { padding: 0; }
  &::-webkit-color-swatch { border: 0; border-radius: 5px; }
  &::-moz-color-swatch { border: 0; border-radius: 5px; }
}

.show {
  width: 100%;
  margin-top: 4px;
}

.delete {
  margin-right: auto;
}

.error {
  display: block;
  margin: 8px 0 0;
  font-style: normal;
  font-size: 12px;
  color: var(--warn);
}
</style>
