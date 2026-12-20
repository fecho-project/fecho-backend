<script setup>
import { ref, computed, watch } from 'vue'
import BaseField from '@/shared/ui/BaseField.vue'
import BaseSelect from '@/shared/ui/BaseSelect.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import Icon from '@/shared/ui/Icon.vue'
import TagSelect from '@/components/tag/TagSelect.vue'
import { useLibraryStore, MAX_TAG_FILTER } from '@/stores/library'
import { t } from '@/i18n'

const library = useLibraryStore()

const SORTS = computed(() => [...(library.playlistId ? ['position'] : []), 'created_at', 'name', 'author', 'duration']
  .map((value) => ({ value, label: t(`filters.by.${value}`) })))

const DEFAULT_DIR = {
  position: 'asc',
  created_at: 'desc',
  name: 'asc',
  author: 'asc',
  duration: 'desc',
}

const searchText = ref(library.search)
let timer = null

watch(searchText, (text) => {
  clearTimeout(timer)
  if (text === library.search) return

  timer = setTimeout(() => {
    library.setSearch(text)
  }, 400)
})

watch(() => library.search, (text) => {
  if (text !== searchText.value) searchText.value = text
})

function onSortChange(value) {
  library.setSort(value, DEFAULT_DIR[value])
}

function toggleDir() {
  library.setSort(library.sort, library.dir === 'asc' ? 'desc' : 'asc')
}

const hasFilters = computed(() => searchText.value !== '' || !library.isDefaultView)

function reset() {
  clearTimeout(timer)
  searchText.value = ''
  library.resetFilters()
}
</script>

<template>
  <div class="filters">
    <BaseField v-model="searchText" :label="t('common.search')" :placeholder="t('filters.placeholder')" />

    <div class="block">
      <span class="label">{{ t('common.tags') }}</span>

      <TagSelect
        :model-value="library.tagIds"
        :max="MAX_TAG_FILTER"
        @update:model-value="library.setTags"
      />

      <span v-if="library.tagIds.length > 1" class="note">{{ t('filters.allTags') }}</span>
    </div>

    <div class="block">
      <span class="label">{{ t('filters.sort') }}</span>

      <div class="sort">
        <BaseSelect
          class="sort-select"
          :model-value="library.sort"
          :options="SORTS"
          @update:model-value="onSortChange"
        />

        <button
          class="dir"
          :title="library.dir === 'asc' ? t('filters.asc') : t('filters.desc')"
          @click="toggleDir"
        >
          <Icon :name="library.dir === 'asc' ? 'arrow-up' : 'arrow-down'" :size="16" stroke-width="1.8" />
        </button>
      </div>

      <span v-if="library.sort === 'position'" class="note">
        {{ library.isDefaultView ? t('filters.dragHint') : t('filters.dragOff') }}
      </span>
    </div>

    <BaseButton class="reset" :disabled="!hasFilters" @click="reset">
      {{ t('filters.clear') }}
    </BaseButton>
  </div>
</template>

<style scoped lang="scss">
.block {
  display: grid;
  gap: 7px;
  margin-bottom: 14px;
}

.label {
  font-size: 11.5px;
  color: var(--muted);
}

.note {
  font-size: 11.5px;
  line-height: 1.5;
  color: var(--faint);
}

.sort {
  display: flex;
  gap: 6px;
}

.sort-select {
  flex: 1;
  min-width: 0;
}

.dir {
  width: 36px;
  height: 36px;
  flex: none;
  display: grid;
  place-items: center;
  background: var(--control);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  color: var(--dim);

  svg { margin: 0; }

  &:hover {
    border-color: var(--hover-line);
    color: var(--text);
  }
}

.reset {
  width: 100%;
  margin-top: 12px;
}
</style>
