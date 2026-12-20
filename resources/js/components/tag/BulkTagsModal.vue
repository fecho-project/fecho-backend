<script setup>
import { ref, computed } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import Icon from '@/shared/ui/Icon.vue'
import TagPill from '@/shared/ui/TagPill.vue'
import { plural, TRACKS } from '@/shared/lib/format'
import { bulkTags } from '@/shared/api/tracks'
import { useTagsStore } from '@/stores/tags'
import { useLibraryStore } from '@/stores/library'
import { useSyncStore } from '@/stores/sync'
import { t } from '@/i18n'

const props = defineProps({
  ids: { type: Array, required: true },
})

const emit = defineEmits(['close', 'saved'])

const tags = useTagsStore()
const library = useLibraryStore()
const sync = useSyncStore()

const rows = props.ids.map((id) => library.byId(id)).filter(Boolean)
const trackCount = new Set(rows.map((r) => r.trackId)).size

const initial = {}
for (const tag of tags.list) {
  const withTag = new Set(rows.filter((r) => r.tagIds.includes(tag.id)).map((r) => r.trackId))
  initial[tag.id] = withTag.size
}

const stateOf = (count) => (count === 0 ? 'none' : count === trackCount ? 'all' : 'some')

const state = ref(Object.fromEntries(tags.list.map((t) => [t.id, stateOf(initial[t.id])])))

const query = ref('')
const busy = ref(false)
const error = ref('')

const found = computed(() => {
  const q = query.value.trim().toLowerCase()
  return tags.list.filter((t) => t.name.toLowerCase().includes(q))
})

function toggle(id) {
  const was = stateOf(initial[id])
  const now = state.value[id]

  let next
  if (was === 'some') next = now === 'some' ? 'all' : now === 'all' ? 'none' : 'some'
  else next = now === 'all' ? 'none' : 'all'

  state.value = { ...state.value, [id]: next }
}

const changed = computed(() => tags.list.filter((t) => state.value[t.id] !== stateOf(initial[t.id])))

async function save() {
  const add = changed.value.filter((t) => state.value[t.id] === 'all').map((t) => t.id)
  const remove = changed.value.filter((t) => state.value[t.id] === 'none').map((t) => t.id)

  busy.value = true
  error.value = ''

  try {
    await bulkTags(props.ids, add, remove)
    library.applyBulkTags(rows.map((r) => r.trackId), add, remove)
    sync.recount()
    sync.pullSoon()
    emit('saved')
    emit('close')
  } catch (e) {
    error.value = e.response?.data?.message ?? t('common.saveFailed')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <BaseModal :title="t('common.tags')" @close="emit('close')">
    <p class="subject">{{ plural(trackCount, TRACKS) }}</p>

    <template v-if="tags.list.length">
      <label class="search">
        <Icon name="search" :size="14" stroke-width="1.8" />
        <input v-model="query" type="text" :placeholder="t('common.findTag')">
      </label>

      <div class="list">
        <button v-for="tag in found" :key="tag.id" type="button" class="item" @click="toggle(tag.id)">
          <span class="box" :class="state[tag.id]">
            <Icon v-if="state[tag.id] === 'all'" name="check" :size="12" stroke-width="3" />
            <Icon v-else-if="state[tag.id] === 'some'" name="minus" :size="12" stroke-width="3" />
          </span>
          <TagPill :name="tag.name" :color="tag.color" />
          <span class="count">
            <template v-if="state[tag.id] === 'some'">{{ t('tags.some', { n: initial[tag.id], total: trackCount }) }}
</template>
            <template v-else-if="state[tag.id] === 'all'">
{{ t('tags.all') }}
</template>
          </span>
        </button>
        <p v-if="found.length === 0" class="empty">{{ t('common.nothingFound') }}</p>
      </div>

      <p class="hint">
        {{ t('tags.bulkHint') }}
      </p>
    </template>

    <p v-else class="empty">{{ t('tags.bulkEmpty') }}</p>

    <p v-if="error" class="error">{{ error }}</p>

    <template #footer>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="changed.length === 0 || busy" @click="save">
        {{ busy ? t('common.saving') : t('common.save') }}
      </BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.subject {
  margin: -4px 0 12px;
  font-size: 12.5px;
  color: var(--dim);
}

.search {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 36px;
  margin-bottom: 8px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  background: var(--control);
  color: var(--muted);

  svg { margin: 0; }

  input {
    flex: 1;
    min-width: 0;
    border: 0;
    background: none;
    color: var(--text);
    font-size: 12.5px;

    &::placeholder { color: var(--faint); }
  }

  &:focus-within { border-color: var(--accent-line); }
}

.list {
  max-height: min(42vh, 340px);
  overflow: auto;
  margin: 0 -6px;
  padding: 0 6px;
}

.item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 38px;
  padding: 4px 8px;
  border-radius: var(--radius);
  text-align: left;

  &:hover { background: var(--control); }
}

.box {
  width: 18px;
  height: 18px;
  flex: none;
  display: grid;
  place-items: center;
  border: 1px solid var(--check-line);
  border-radius: 5px;
  color: var(--on-accent);

  svg { margin: 0; }

  &.all, &.some {
    background: var(--accent);
    border-color: var(--accent);
  }
}

.count {
  margin-left: auto;
  font-size: 11px;
  color: var(--muted);
}

.hint {
  margin: 10px 0 0;
  font-size: 11.5px;
  line-height: 1.5;
  color: var(--muted);
}

.empty {
  margin: 0;
  padding: 10px 8px;
  font-size: 12px;
  color: var(--muted);
}

.error {
  margin: 8px 0 0;
  font-size: 12px;
  color: var(--warn);
}
</style>
