<script setup>
import { ref, computed, watch, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import ProfileModal from '@/components/ProfileModal.vue'
import PlayerBar from '@/components/player/PlayerBar.vue'
import BaseMenu from '@/shared/ui/BaseMenu.vue'
import MenuItem from '@/shared/ui/MenuItem.vue'
import MenuDivider from '@/shared/ui/MenuDivider.vue'
import Icon from '@/shared/ui/Icon.vue'
import CoverImage from '@/shared/ui/CoverImage.vue'
import AppLogo from '@/shared/ui/AppLogo.vue'
import SettingsModal from '@/components/SettingsModal.vue'
import SpectrumBackground from '@/features/spectrum/SpectrumBackground.vue'
import ToastHost from '@/components/ToastHost.vue'
import { useRealtimeStore } from '@/stores/realtime'
import { useSyncStore } from '@/stores/sync'
import { usePlayerStore } from '@/stores/player'
import { useLibraryStore } from '@/stores/library'
import { usePlaylistsStore } from '@/stores/playlists'
import { useTagsStore } from '@/stores/tags'
import { t } from '@/i18n'

const auth = useAuthStore()
const realtime = useRealtimeStore()
const sync = useSyncStore()
const player = usePlayerStore()
const route = useRoute()
const router = useRouter()

const NAV = [
  { section: 'add', to: { path: '/add' }, label: 'nav.add', icon: 'plus' },
  { section: 'music', to: { name: 'music' }, label: 'nav.music', icon: 'music' },
  { section: 'playlists', to: { name: 'playlists' }, label: 'nav.playlists', icon: 'list-music' },
  { section: 'tags', to: { name: 'tags' }, label: 'nav.tags', icon: 'tag' },
  { section: 'queue', to: { name: 'queue' }, label: 'nav.queue', icon: 'list-ordered' },
]

const library = useLibraryStore()
const playlists = usePlaylistsStore()
const tags = useTagsStore()

const counts = computed(() => ({
  music: library.all.length || '',
  playlists: playlists.list.length ? `${playlists.folders.length}/${playlists.list.length}` : '',
  tags: tags.list.length || '',
  queue: player.queue.length ? `${player.index + 1}/${player.queue.length}` : '',
}))

const hasSide = computed(() => route.matched.some((r) => r.components?.side))

const SIDE_ICONS = { filters: 'list-filter', playlists: 'folder-tree', tags: 'tags', add: 'layout-list', queue: 'list-ordered' }
const sideIcon = computed(() => SIDE_ICONS[route.meta.side] ?? 'panel-right')

const sideOpen = ref(false)
watch(() => route.fullPath, () => { sideOpen.value = false })

const profileOpen = ref(false)
const settingsOpen = ref(false)
const userMenu = ref(null)

auth.fetchProfile()
  .then(() => realtime.connect(auth.user?.id))
  .catch(() => {})

onUnmounted(() => realtime.disconnect())
sync.pull().then(() => player.restore())

function openUserMenu(event) {
  if (userMenu.value) {
    userMenu.value = null
    return
  }

  const rect = event.currentTarget.getBoundingClientRect()
  userMenu.value = { x: rect.right, y: rect.bottom + 8 }
}

function editProfile() {
  userMenu.value = null
  profileOpen.value = true
}

function openSettings() {
  userMenu.value = null
  settingsOpen.value = true
}

async function logout() {
  userMenu.value = null
  realtime.disconnect()
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <SpectrumBackground />

  <div class="layout">
    <header class="top">
      <AppLogo :text="auth.user?.logo_text || 'fecho'" />

      <button v-if="hasSide" class="side-toggle" :title="t('nav.sidePanel')" @click="sideOpen = !sideOpen">
        <Icon :name="sideIcon" :size="18" stroke-width="1.8" />
      </button>

      <button class="me" @pointerdown.stop @click="openUserMenu">
        <span class="ava"><CoverImage :id="auth.user?.avatar_id" /></span>
        <span class="name">{{ auth.user?.nickname ?? auth.user?.login ?? '…' }}</span>
        <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m6 9 6 6 6-6" />
        </svg>
      </button>
    </header>

    <div class="body">
      <nav class="nav">
        <RouterLink
          v-for="item in NAV"
          :key="item.section"
          :to="item.to"
          :class="[item.section, { active: route.meta.section === item.section }]"
        >
          <Icon :name="item.icon" :size="16" stroke-width="1.7" />
          <span class="label">{{ t(item.label) }}</span>
          <span v-if="counts[item.section]" class="count">{{ counts[item.section] }}</span>
        </RouterLink>
      </nav>

      <main class="main">
        <RouterView v-slot="{ Component, route: current }">
          <Transition name="page" mode="out-in">
            <div :key="current.path" class="page">
              <component :is="Component" />
            </div>
          </Transition>
        </RouterView>
      </main>

      <div v-if="sideOpen" class="side-backdrop" @click="sideOpen = false" />

      <aside class="side" :class="{ open: sideOpen }">
        <span class="grabber" @click="sideOpen = false" />
        <RouterView v-slot="{ Component, route: current }" name="side">
          <Transition name="page" mode="out-in">
            <div :key="current.meta.side" class="page">
              <component :is="Component" />
            </div>
          </Transition>
        </RouterView>
      </aside>
    </div>

    <PlayerBar class="player" />

    <BaseMenu
      v-if="userMenu"
      :x="userMenu.x"
      :y="userMenu.y"
      align="end"
      @close="userMenu = null"
    >
      <MenuItem @click="editProfile">
        <template #icon>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 20h4l10-10a2.5 2.5 0 0 0-3.5-3.5L4.5 16.5z" />
          </svg>
</template>
        {{ t('nav.editProfile') }}
      </MenuItem>

      <MenuItem @click="openSettings">
        <template #icon>
<Icon name="settings" />
</template>
        {{ t('nav.settings') }}
      </MenuItem>

      <MenuDivider />

      <MenuItem danger @click="logout">
        <template #icon>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="m16 17 5-5-5-5M21 12H9" />
          </svg>
</template>
        {{ t('nav.logout') }}
      </MenuItem>
    </BaseMenu>

    <ProfileModal v-if="profileOpen" @close="profileOpen = false" />
    <SettingsModal v-if="settingsOpen" @close="settingsOpen = false" />
    <ToastHost />
  </div>
</template>

<style scoped lang="scss">
.layout {
  position: relative;
  z-index: 1;
  max-width: 1180px;
  height: 100vh;
  margin: 0 auto;
  padding: 0 22px;
  display: grid;
  grid-template-rows: auto minmax(0, 1fr) auto;
}

.top {
  height: 62px;
  padding: 0 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.me {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 40px;
  padding: 0 10px 0 6px;
  border: 1px solid transparent;
  border-radius: 9px;
  color: var(--dim);
  font-size: 12.5px;

  &:hover {
    background: var(--control);
    border-color: var(--line);
    color: var(--text);
  }
}

.ava {
  position: relative;
  overflow: hidden;
  width: 30px;
  height: 30px;
  flex: none;
  border-radius: 50%;
  background: var(--raise-2);
  border: 1px solid var(--line);
}

.chevron {
  width: 14px;
  height: 14px;
  flex: none;
  opacity: .7;
}

.body::before {
  content: '';
  position: absolute;
  top: 0;
  left: -30px;
  right: -30px;
  height: 2px;
  background: linear-gradient(90deg, transparent, var(--divider) 30px, var(--divider) calc(100% - 30px), transparent);
  pointer-events: none;
}

.body {
  padding-top: 2px;
  display: grid;
  grid-template-columns: 250px minmax(0, 1fr) 250px;
  position: relative;
  min-height: 0;
}

.nav {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 14px 14px 0 0;

  a {
    height: 36px;
    padding: 0 12px;
    display: flex;
    align-items: center;
    gap: 11px;
    border-radius: var(--radius);
    color: var(--dim);
    text-decoration: none;
    font-size: 12.5px;

    svg {
      flex: none;
      margin: 0;
      opacity: .85;
    }

    transition: background-color .12s, color .12s;

    &:hover {
      background: var(--control);
      color: var(--text);
    }

    &.active {
      background: var(--accent-soft);
      color: var(--accent);

      svg { opacity: 1; }

      .count { color: var(--accent-text); opacity: .8; }
    }

    &.add { margin-bottom: 10px; }
    &.queue { margin-top: 10px; }
  }

  .label {
    flex: 1;
    min-width: 0;
    color: inherit;
  }

  .count {
    font-size: 11px;
    color: var(--muted);
    font-variant-numeric: tabular-nums;
  }
}

.main {
  min-width: 0;
  padding: 14px 16px 28px;
  overflow: auto;
  border-left: 2px solid var(--divider);
  border-right: 2px solid var(--divider);
}

.page {
  position: relative;
  min-height: 100%;
}

.side {
  min-width: 0;
  padding: 16px 0 24px 14px;
  overflow: auto;
}

.side-toggle,
.side-backdrop,
.grabber { display: none; }

@media (max-width: 760px) {
  .layout {
    height: 100dvh;
    padding: 0 0 env(safe-area-inset-bottom);
    grid-template-rows: auto minmax(0, 1fr) auto auto;
    grid-template-areas: 'top' 'main' 'player' 'nav';
  }

  .top {
    grid-area: top;
    height: 54px;
    padding: 0 8px 0 14px;
    padding-top: env(safe-area-inset-top);
    gap: 4px;
    border-bottom: 2px solid var(--divider);

    :deep(.logo) { font-size: 22px; margin-right: auto; }
  }

  .me {
    padding: 0 4px;

    .name, .chevron { display: none; }
  }

  .side-toggle {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 9px;
    color: var(--dim);

    svg { margin: 0; }
  }

  .body { display: contents; }
  .body::before { display: none; }

  .main {
    grid-area: main;
    padding: 10px 10px 20px;
    border: 0;
  }

  .player { grid-area: player; }

  .nav {
    grid-area: nav;
    flex-direction: row;
    gap: 0;
    padding: 4px 4px 2px;
    border-top: 2px solid var(--divider);

    a {
      flex: 1;
      min-width: 0;
      height: 52px;
      padding: 0;
      flex-direction: column;
      justify-content: center;
      gap: 4px;
      font-size: 10.5px;

      &.add, &.queue { margin: 0; }

      &.active { background: none; }

      &:hover { background: none; }
    }

    .label {
      flex: none;
      max-width: 100%;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .count { display: none; }
  }

  .side-backdrop {
    display: block;
    position: fixed;
    inset: 0;
    z-index: 40;
    background: var(--backdrop);
    animation: fade-in .2s ease-out;
  }

  .side {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 41;
    max-height: 82dvh;
    padding: 6px 16px calc(20px + env(safe-area-inset-bottom));
    background: var(--glass);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border-top: 1px solid var(--line);
    border-radius: 16px 16px 0 0;
    box-shadow: 0 -20px 50px var(--shadow);
    transform: translateY(105%);
    visibility: hidden;
    transition: transform .26s var(--ease-out), visibility 0s .26s;

    &.open {
      transform: none;
      visibility: visible;
      transition: transform .26s var(--ease-out);
    }
  }

  .grabber {
    display: block;
    width: 38px;
    height: 4px;
    margin: 0 auto 12px;
    border-radius: 2px;
    background: var(--line-light);
  }
}

@keyframes fade-in {
  from { opacity: 0; }
}

.page-enter-active {
  transition: opacity .16s ease-out, transform .16s var(--ease-out);
}

.page-leave-active {
  transition: opacity .08s ease-in;
}

.page-enter-from {
  opacity: 0;
  transform: translateY(4px);
}

.page-leave-to {
  opacity: 0;
}
</style>
