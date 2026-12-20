<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import BaseButton from '@/shared/ui/BaseButton.vue'
import Icon from '@/shared/ui/Icon.vue'
import TagFormModal from '@/components/tag/TagFormModal.vue'
import { plural, TAGS } from '@/shared/lib/format'
import { useTagsStore } from '@/stores/tags'
import { t } from '@/i18n'

const tags = useTagsStore()
const router = useRouter()

const creating = ref(false)

function showTracks(tag) {
  creating.value = false
  router.push({ name: 'music', query: { tag: tag.id } })
}
</script>

<template>
  <p class="label">{{ t('common.tags') }}</p>

  <BaseButton class="wide" @click="creating = true">
    <Icon name="plus" />
    {{ t('tags.create') }}
  </BaseButton>

  <p class="note">{{ t('tags.sideNote') }}</p>

  <hr class="sep">

  <p class="info">
    {{ plural(tags.list.length, TAGS) }}
    <i>{{ t('tags.total') }}</i>
  </p>

  <TagFormModal v-if="creating" @close="creating = false" @show="showTracks" />
</template>

<style scoped lang="scss">
.label {
  margin: 0 0 9px;
  font-size: 11.5px;
  color: var(--muted);
}

.wide {
  width: 100%;
}

.note {
  margin: 10px 0 0;
  font-size: 11.5px;
  line-height: 1.55;
  color: var(--faint);
}

.sep {
  border: 0;
  border-top: 1px solid var(--line-soft);
  margin: 20px 0 12px;
}

.info {
  margin: 0;
  font-size: 12.5px;
  color: var(--dim);

  i {
    display: block;
    margin-top: 3px;
    font-style: normal;
    font-size: 11.5px;
    color: var(--faint);
  }
}
</style>
