<script setup>
import { useRoute, useRouter } from 'vue-router'
import TrackList from '@/components/track/TrackList.vue'
import { useLibraryStore } from '@/stores/library'
import { t } from '@/i18n'

const library = useLibraryStore()
const route = useRoute()
const router = useRouter()

const tag = route.query.tag

library.setScope(null, tag ? [tag] : [])

if (tag) router.replace({ name: 'music' })
</script>

<template>
  <TrackList :empty-text="t('music.empty')" />
</template>
