const DB_NAME = 'fecho'
const STORE = 'kv'

let dbPromise = null

function open() {
  if (!dbPromise) {
    dbPromise = new Promise((resolve, reject) => {
      const request = indexedDB.open(DB_NAME, 1)
      request.onupgradeneeded = () => request.result.createObjectStore(STORE)
      request.onsuccess = () => resolve(request.result)
      request.onerror = () => reject(request.error)
    })
  }
  return dbPromise
}

function run(mode, action) {
  return open().then((db) => new Promise((resolve, reject) => {
    const tx = db.transaction(STORE, mode)
    const request = action(tx.objectStore(STORE))
    tx.oncomplete = () => resolve(request?.result)
    tx.onerror = () => reject(tx.error)
  }))
}

export function idbGet(key) {
  return run('readonly', (store) => store.get(key)).catch(() => undefined)
}

export function idbSet(key, value) {
  return run('readwrite', (store) => store.put(value, key)).catch(() => {})
}

export function idbDelete(key) {
  return run('readwrite', (store) => store.delete(key)).catch(() => {})
}
