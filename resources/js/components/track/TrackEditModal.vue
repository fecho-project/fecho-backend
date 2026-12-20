<script setup>
import { ref, computed } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseField from '@/shared/ui/BaseField.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import CoverPicker from '@/components/CoverPicker.vue'
import { setCover, removeCover } from '@/shared/api/covers'
import { useLibraryStore } from '@/stores/library'
import { useSyncStore } from '@/stores/sync'
import { t } from '@/i18n'

const props = defineProps({
  track: { type: Object, required: true },
})

const emit = defineEmits(['close'])
const library = useLibraryStore()
const sync = useSyncStore()

const current = computed(() => library.byId(props.track.id) ?? props.track)

async function changeCover(file) {
  const coverId = await setCover('tracks', current.value.id, file)
  library.upsert({ ...current.value, coverId, ownCover: true })
  sync.pullSoon()
}

async function resetCover() {
  await removeCover('tracks', current.value.id)
  library.upsert({ ...current.value, coverId: null, ownCover: false })
  await sync.pull()
}

const form = ref({
  name: props.track.name,
  author: props.track.author,
})

const errors = ref({})
const busy = ref(false)

const canSave = computed(() => form.value.name.trim() !== '' && !busy.value)

async function save() {
  if (!canSave.value) return

  errors.value = {}
  busy.value = true

  try {
    await library.update(props.track.id, {
      name: form.value.name.trim(),
      author: form.value.author.trim(),
    })
    emit('close')
  } catch (e) {
    errors.value = e.response?.status === 422
      ? e.response.data.errors
      : { general: [t('common.saveFailed')] }
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <BaseModal :title="t('trackEdit.title')" @close="emit('close')">
    <CoverPicker
      :cover-id="current.coverId"
      :removable="current.ownCover"
      :remove-text="t('trackEdit.resetCover')"
      :change="changeCover"
      :remove="resetCover"
    />

    <form @submit.prevent="save">
      <BaseField v-model="form.name" :label="t('common.name')" :error="errors.name?.[0]" />
      <BaseField v-model="form.author" :label="t('common.author')" :error="errors.author?.[0]" />

      <p v-if="errors.general" class="general">{{ errors.general[0] }}</p>
    </form>

    <template #footer>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="!canSave" @click="save">
        {{ busy ? t('common.saving') : t('common.save') }}
      </BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.general {
  margin: 0 0 10px;
  font-size: 12.5px;
  color: var(--warn);
}
</style>
