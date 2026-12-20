<script setup>
import { ref, computed } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseField from '@/shared/ui/BaseField.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import TagPill from '@/shared/ui/TagPill.vue'
import { useTagsStore } from '@/stores/tags'
import { useLibraryStore } from '@/stores/library'
import { t } from '@/i18n'

const props = defineProps({
  track: { type: Object, required: true },
})

const emit = defineEmits(['close'])

const tags = useTagsStore()
const library = useLibraryStore()

const selected = ref([...props.track.tagIds])
const query = ref('')
const busy = ref(false)
const error = ref('')

const found = computed(() => {
  const q = query.value.trim().toLowerCase()
  return tags.list.filter((t) => t.name.toLowerCase().includes(q))
})

function toggle(id) {
  selected.value = selected.value.includes(id)
    ? selected.value.filter((x) => x !== id)
    : [...selected.value, id]
}

async function save() {
  busy.value = true
  error.value = ''

  try {
    await library.saveTags(props.track.id, selected.value)
    tags.load()
    emit('close')
  } catch (e) {
    error.value = t('common.saveFailed')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <BaseModal :title="t('tags.trackTitle')" @close="emit('close')">
    <p class="track">{{ track.name }}</p>

    <template v-if="tags.list.length">
      <BaseField v-model="query" :placeholder="t('common.findTag')" />

      <div class="list">
        <button
          v-for="tag in found"
          :key="tag.id"
          class="row"
          :class="{ on: selected.includes(tag.id) }"
          @click="toggle(tag.id)"
        >
          <span class="box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"
                 stroke-linecap="round" stroke-linejoin="round">
              <path d="m4 12 5 5L20 6" />
            </svg>
          </span>
          <TagPill :name="tag.name" :color="tag.color" />
        </button>

        <p v-if="found.length === 0" class="empty">{{ t('common.nothingFound') }}</p>
      </div>
</template>

    <p v-else class="empty">
      {{ t('tags.trackEmpty') }}
    </p>

    <p v-if="error" class="error">{{ error }}</p>

    <template #footer>
      <span class="count">{{ t('list.selected', { n: selected.length }) }}</span>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="busy" @click="save">
        {{ busy ? t('common.saving') : t('common.save') }}
      </BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.track {
  margin: -4px 0 14px;
  font-size: 12.5px;
  color: var(--muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.list {
  max-height: 300px;
  overflow: auto;
  margin: 0 -8px;
}

.row {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  height: 40px;
  padding: 0 8px;
  border-radius: 8px;
  text-align: left;
  transition: background-color .1s;

  &:hover { background: var(--control); }
}

.box {
  width: 17px;
  height: 17px;
  flex: none;
  display: grid;
  place-items: center;
  border: 1px solid var(--hover-line);
  border-radius: 5px;
  color: var(--on-accent);
  transition: background-color .12s, border-color .12s;

  svg {
    width: 11px;
    height: 11px;
    opacity: 0;
  }
}

.row.on .box {
  background: var(--accent);
  border-color: transparent;

  svg { opacity: 1; }
}

.empty {
  margin: 0;
  padding: 8px 0;
  font-size: 12.5px;
  color: var(--muted);
}

.error {
  margin: 8px 0 0;
  font-size: 12.5px;
  color: var(--warn);
}

.count {
  margin-right: auto;
  align-self: center;
  font-size: 12px;
  color: var(--muted);
}
</style>
