import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const ADD_TAB_KEY = 'fecho.add-tab'

const router = createRouter({
  history: createWebHistory('/'),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/pages/LoginPage.vue'),
      meta: { public: true },
    },
    {
      path: '/',
      component: () => import('@/pages/MainLayout.vue'),
      children: [
        { path: '', redirect: { name: 'music' } },

        {
          path: 'music',
          name: 'music',
          meta: { section: 'music', side: 'filters' },
          components: {
            default: () => import('@/pages/MusicPage.vue'),
            side: () => import('@/components/track/TrackFilters.vue'),
          },
        },

        {
          path: 'playlists',
          name: 'playlists',
          meta: { section: 'playlists', side: 'playlists' },
          components: {
            default: () => import('@/pages/playlists/PlaylistsPage.vue'),
            side: () => import('@/components/playlist/PlaylistsSide.vue'),
          },
        },
        {
          path: 'playlists/folders/:folderId',
          name: 'folder',
          meta: { section: 'playlists', side: 'playlists' },
          components: {
            default: () => import('@/pages/playlists/PlaylistsPage.vue'),
            side: () => import('@/components/playlist/PlaylistsSide.vue'),
          },
        },
        {
          path: 'playlists/:playlistId',
          name: 'playlist',
          meta: { section: 'playlists', side: 'filters' },
          components: {
            default: () => import('@/pages/playlists/PlaylistPage.vue'),
            side: () => import('@/components/track/TrackFilters.vue'),
          },
        },

        {
          path: 'queue',
          name: 'queue',
          meta: { section: 'queue', side: 'queue' },
          components: {
            default: () => import('@/pages/QueuePage.vue'),
            side: () => import('@/components/player/QueueSide.vue'),
          },
        },

        {
          path: 'tags',
          name: 'tags',
          meta: { section: 'tags', side: 'tags' },
          components: {
            default: () => import('@/pages/tags/TagsPage.vue'),
            side: () => import('@/components/tag/TagsSide.vue'),
          },
        },

        { path: 'add', redirect: () => ({ name: localStorage.getItem(ADD_TAB_KEY) === 'add-search' ? 'add-search' : 'add-files' }) },
        {
          path: 'add/files',
          name: 'add-files',
          meta: { section: 'add', side: 'add' },
          components: {
            default: () => import('@/pages/add/AddFilesPage.vue'),
            side: () => import('@/components/add/AddSideNav.vue'),
          },
        },
        {
          path: 'add/search',
          name: 'add-search',
          meta: { section: 'add', side: 'add' },
          components: {
            default: () => import('@/pages/add/AddSearchPage.vue'),
            side: () => import('@/components/add/AddSideNav.vue'),
          },
        },
      ],
    },
  ],
})

router.afterEach((to) => {
  if (to.name === 'add-files' || to.name === 'add-search') {
    try { localStorage.setItem(ADD_TAB_KEY, to.name) } catch { }
  }
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (!to.meta.public && !auth.isLoggedIn) {
    return { name: 'login' }
  }

  if (to.meta.public && auth.isLoggedIn) {
    return { name: 'music' }
  }
})

export default router
