<script setup>
import ImageViewer from '@/shared/ui/ImageViewer.vue'
import { ref } from 'vue'
import CoverImage from '@/shared/ui/CoverImage.vue'
import Icon from '@/shared/ui/Icon.vue'
import { t } from '@/i18n'

const props = defineProps({
  coverId: { type: String, default: null },
  icon: { type: String, default: 'music' },
  round: { type: Boolean, default: false },
  removable: { type: Boolean, default: true },
  removeText: { type: String, default: '' },
  readonly: { type: Boolean, default: false },
  change: { type: Function, default: null },
  remove: { type: Function, default: null },
})

const picker = ref(null)
const viewing = ref(false)
const busy = ref(false)
const error = ref('')

async function run(action) {
  busy.value = true
  error.value = ''

  try {
    await action()
  } catch (e) {
    const errors = e.response?.data?.errors
    error.value = (errors && Object.values(errors)[0]?.[0])
      ?? e.response?.data?.message
      ?? t('common.saveFailed')
  } finally {
    busy.value = false
  }
}

function onPick(event) {
  const file = event.target.files[0]
  event.target.value = ''
  if (file) run(() => props.change(file))
}
</script>

<template>
  <div class="picker">
    <div
      class="art"
      :class="{ round, zoomable: readonly && coverId }"
      @click="readonly && coverId && (viewing = true)"
    >
      <Icon :name="icon" :size="40" stroke-width="1.3" />
      <CoverImage :id="coverId" :size="512" />
    </div>

    <ImageViewer v-if="viewing" :image-id="coverId" @close="viewing = false" />

    <div v-if="!readonly && change" class="buttons">
      <button type="button" :disabled="busy" @click="picker.click()">
        <Icon name="image-up" :size="14" stroke-width="1.8" />
        {{ busy ? t('common.saving') : (coverId ? t('cover.change') : t('cover.pick')) }}
      </button>
      <button
        v-if="remove && removable && coverId"
        type="button"
        class="ghost"
        :disabled="busy"
        @click="run(remove)"
      >
        {{ removeText || t('common.remove') }}
      </button>
    </div>

    <p v-if="error" class="error">{{ error }}</p>

    <input ref="picker" type="file" accept="image/*" hidden @change="onPick">
  </div>
</template>

<style scoped lang="scss">
.picker {
  display: grid;
  justify-items: center;
  gap: 10px;
  margin-bottom: 16px;
}

.art {
  position: relative;

  &.zoomable { cursor: zoom-in; }
  overflow: hidden;
  width: 168px;
  height: 168px;
  display: grid;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--raise-2);
  color: var(--faint);

  svg { margin: 0; }

  &.round { border-radius: 50%; }
}

.buttons {
  display: flex;
  gap: 6px;

  button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 30px;
    padding: 0 12px;
    border: 1px solid var(--line);
    border-radius: var(--radius);
    font-size: 12px;
    color: var(--dim);

    svg { margin: 0; }

    &:hover:not(:disabled) {
      color: var(--text);
      background: var(--control);
    }

    &:disabled { opacity: .5; cursor: default; }
  }

  .ghost { border-color: transparent; }
}

.error {
  margin: 0;
  font-size: 12px;
  color: var(--warn);
}
</style>
