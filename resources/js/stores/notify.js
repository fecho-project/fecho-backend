import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useNotifyStore = defineStore('notify', () => {
  const items = ref([])
  let nextId = 1

  function push(text, kind = 'info', timeout = 4000) {
    const id = nextId++
    items.value.push({ id, text, kind })

    if (items.value.length > 4) items.value.shift()

    setTimeout(() => dismiss(id), timeout)
    return id
  }

  function dismiss(id) {
    items.value = items.value.filter((i) => i.id !== id)
  }

  return {
    items,
    push,
    dismiss,
    info: (text) => push(text, 'info'),
    success: (text) => push(text, 'success'),
    error: (text) => push(text, 'error', 6000),
  }
})
