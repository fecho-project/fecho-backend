<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import BaseField from '@/shared/ui/BaseField.vue'
import TagPill from '@/shared/ui/TagPill.vue'
import TagFormModal from '@/components/tag/TagFormModal.vue'
import { useTagsStore } from '@/stores/tags'
import { t } from '@/i18n'
import BaseLoader from '@/shared/ui/BaseLoader.vue'

const tags = useTagsStore()
const router = useRouter()

const query = ref('')
const editing = ref(null)

const found = computed(() => {
  const q = query.value.trim().toLowerCase()
  return tags.list.filter((t) => t.name.toLowerCase().includes(q))
})

function showTracks(tag) {
  editing.value = null
  router.push({ name: 'music', query: { tag: tag.id } })
}
</script>

<template>
  <div class="search">
    <BaseField v-model="query" :placeholder="t('common.findTag')" />
  </div>

  <BaseLoader v-if="tags.loading && tags.list.length === 0" />

  <p v-else-if="tags.error" class="msg error">
    {{ tags.error }}
    <button @click="tags.load()">{{ t('common.retry') }}</button>
  </p>

  <p v-else-if="tags.list.length === 0" class="msg">
    {{ t('tags.pageEmpty') }}
  </p>

  <p v-else-if="found.length === 0" class="msg">{{ t('common.nothingFound') }}</p>

  <div v-else class="pills">
    <button
      v-for="tag in found"
      :key="tag.id"
      class="pill-btn"
      :title="t('tags.tracksCount', { n: tag.tracksCount })"
      @click="editing = tag"
    >
      <TagPill :name="tag.name" :color="tag.color" />
    </button>
  </div>

  <TagFormModal
    v-if="editing"
    :tag="editing"
    @close="editing = null"
    @show="showTracks"
  />
</template>

<style scoped lang="scss">
.search {
  max-width: 340px;
  margin: 20px auto 0;
}

.pills {
  max-width: 520px;
  margin: 12px auto 0;
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 7px;
}

.pill-btn {
  display: flex;
  max-width: 100%;
  border-radius: 7px;
  transition: filter .12s;

  &:hover { filter: brightness(1.3); }
}

.msg {
  margin-top: 26px;
  text-align: center;
  color: var(--muted);
  font-size: 12.5px;
}

.error { color: var(--warn); }
</style>
