<script setup>
import { ref, computed, nextTick } from 'vue'
import BaseMenu from '@/shared/ui/BaseMenu.vue'
import MenuItem from '@/shared/ui/MenuItem.vue'
import TagPill from '@/shared/ui/TagPill.vue'
import { useTagsStore } from '@/stores/tags'
import { t } from '@/i18n'

const MIN_LIST_WIDTH = 220

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  max: { type: Number, default: 10 },
  placeholder: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue'])

const tags = useTagsStore()

const menu = ref(null)
const query = ref('')
const searchInput = ref(null)

const selected = computed(() =>
  props.modelValue.map((id) => tags.byId(id)).filter(Boolean),
)

const found = computed(() => {
  const q = query.value.trim().toLowerCase()
  return tags.list.filter((t) => t.name.toLowerCase().includes(q))
})

const full = computed(() => props.modelValue.length >= props.max)

async function toggleMenu(event) {
  if (menu.value) {
    menu.value = null
    return
  }

  const rect = event.currentTarget.getBoundingClientRect()

  query.value = ''
  menu.value = {
    x: rect.left,
    y: rect.bottom + 6,
    width: Math.max(rect.width, MIN_LIST_WIDTH),
  }

  await nextTick()
  searchInput.value?.focus()
}

function toggleTag(id) {
  const isSelected = props.modelValue.includes(id)

  if (isSelected) {
    emit('update:modelValue', props.modelValue.filter((x) => x !== id))
  } else if (!full.value) {
    emit('update:modelValue', [...props.modelValue, id])
  }
}
</script>

<template>
  <div class="tag-select">
    <button class="field" :class="{ open: menu }" @pointerdown.stop @click="toggleMenu">
      <span v-if="selected.length" class="pills">
        <TagPill v-for="tag in selected" :key="tag.id" :name="tag.name" :color="tag.color" />
      </span>
      <span v-else class="placeholder">{{ placeholder || t('tags.any') }}</span>

      <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
           stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m6 9 6 6 6-6" />
      </svg>
    </button>

    <BaseMenu
      v-if="menu"
      :x="menu.x"
      :y="menu.y"
      :width="menu.width"
      @close="menu = null"
    >
      <div class="search">
        <input ref="searchInput" v-model="query" class="search-input" :placeholder="t('common.findTag')">
      </div>

      <div class="list">
        <MenuItem
          v-for="tag in found"
          :key="tag.id"
          :class="{ blocked: full && !modelValue.includes(tag.id) }"
          @click="toggleTag(tag.id)"
        >
          <template #icon>
            <svg v-if="modelValue.includes(tag.id)" class="check" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
              <path d="m4 12 5 5L20 6" />
            </svg>
</template>
          <TagPill :name="tag.name" :color="tag.color" />
        </MenuItem>

        <p v-if="found.length === 0" class="empty">
          {{ tags.list.length ? t('common.nothingFound') : t('tags.none') }}
        </p>
      </div>

      <p class="counter" :class="{ full }">{{ t('tags.selectedOf', { n: modelValue.length, max }) }}</p>
    </BaseMenu>
  </div>
</template>

<style scoped lang="scss">
.field {
  width: 100%;
  min-height: 36px;
  padding: 5px 10px 5px 12px;
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--control);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  font-size: 12.5px;
  text-align: left;
  transition: border-color .12s;

  &:hover { border-color: var(--hover-line); }
  &.open { border-color: var(--accent-line); }
}

.pills {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  min-width: 0;
}

.placeholder { color: var(--faint); }

.chevron {
  width: 14px;
  height: 14px;
  margin-left: auto;
  flex: none;
  opacity: .6;
  transition: transform .18s var(--ease-out);
}

.field.open .chevron { transform: rotate(180deg); }

.search {
  padding: 2px 2px 6px;
}

.search-input {
  width: 100%;
  height: 32px;
  padding: 0 10px;
  background: var(--control);
  border: 1px solid var(--line);
  border-radius: 7px;
  font-size: 12.5px;

  &::placeholder { color: var(--faint); }
  &:focus { outline: none; border-color: var(--accent-line); }
}

.list {
  max-height: 250px;
  overflow: auto;
}

.blocked { opacity: .4; }

.check { color: var(--accent); }

.empty {
  margin: 0;
  padding: 8px 10px;
  font-size: 12px;
  color: var(--muted);
}

.counter {
  margin: 4px 0 0;
  padding: 6px 10px 2px;
  border-top: 1px solid var(--line-soft);
  font-size: 11.5px;
  color: var(--faint);

  &.full { color: var(--warn); }
}
</style>
