import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import * as playlistsApi from '@/shared/api/playlists'
import * as foldersApi from '@/shared/api/folders'
import { mergeById } from '@/shared/api/sync'
import { useSyncStore } from '@/stores/sync'

const MODE_KEY = 'fecho.playlists-mode'
const VIEW_KEY = 'fecho.playlists-view'

export const usePlaylistsStore = defineStore('playlists', () => {
  const sync = useSyncStore()

  const list = ref([])
  const folders = ref([])
  const loading = computed(() => sync.loading && !sync.loaded)
  const error = computed(() => (sync.loaded ? '' : sync.error))

  const mode = ref(localStorage.getItem(MODE_KEY) === 'flat' ? 'flat' : 'folders')

  watch(mode, (value) => localStorage.setItem(MODE_KEY, value))
  const view = ref(localStorage.getItem(VIEW_KEY) === 'list' ? 'list' : 'grid')
  watch(view, (value) => localStorage.setItem(VIEW_KEY, value))

  const defaultPlaylist = computed(() => list.value.find((p) => p.isDefault) ?? null)

  function load() {
    return sync.ensure()
  }

  function applySync(changedPlaylists, changedFolders, deleted, full) {
    list.value = mergeById(list.value, changedPlaylists, deleted.playlists, full)
    folders.value = mergeById(folders.value, changedFolders, deleted.folders, full)
  }

  function byId(id) {
    return list.value.find((p) => p.id === id)
  }

  function folderById(id) {
    return folders.value.find((f) => f.id === id)
  }

  function playlistsInFolder(folderId) {
    return list.value.filter((p) => p.folderId === folderId)
  }

  function replacePlaylist(fresh) {
    const index = list.value.findIndex((p) => p.id === fresh.id)
    if (index !== -1) list.value[index] = fresh
    sync.recount()
  }

  function patchCover(kind, id, coverId) {
    if (kind === 'folder') {
      folders.value = folders.value.map((f) => (f.id === id ? { ...f, coverId } : f))
    } else {
      list.value = list.value.map((p) => (p.id === id ? { ...p, coverId } : p))
    }
    sync.pullSoon()
  }

  async function createPlaylist(name, folderId = null) {
    const playlist = await playlistsApi.createPlaylist({ name, folderId })
    list.value.push(playlist)
    sync.recount()
    return playlist
  }

  async function renamePlaylist(id, name) {
    replacePlaylist(await playlistsApi.updatePlaylist(id, { name }))
  }

  async function movePlaylist(id, folderId) {
    replacePlaylist(await playlistsApi.updatePlaylist(id, { folderId }))
  }

  async function removePlaylist(id) {
    await playlistsApi.deletePlaylist(id)
    await load()
  }

  async function createFolder(name) {
    const folder = await foldersApi.createFolder(name)
    folders.value.push(folder)
    sync.recount()
    return folder
  }

  async function renameFolder(id, name) {
    const fresh = await foldersApi.updateFolder(id, name)
    const index = folders.value.findIndex((f) => f.id === id)
    if (index !== -1) folders.value[index] = fresh
  }

  async function removeFolder(id) {
    await foldersApi.deleteFolder(id)
    await load()
  }

  return {
    list, folders, loading, error, mode, view, defaultPlaylist,
    load, applySync, patchCover, byId, folderById, playlistsInFolder,
    createPlaylist, renamePlaylist, movePlaylist, removePlaylist,
    createFolder, renameFolder, removeFolder,
  }
})
