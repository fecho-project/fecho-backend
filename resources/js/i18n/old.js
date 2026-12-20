import ru from './ru'

const CONSONANTS = 'бвгджзклмнпрстфхцчшщ'
const VOWELS = 'аеёиоуыэюяй'

const YAT_ROOTS = [
  ['цвет', 'цвѣт'], ['свет', 'свѣт'], ['мест', 'мѣст'], ['дел', 'дѣл'], ['след', 'слѣд'],
  ['измен', 'измѣн'], ['извест', 'извѣст'], ['размер', 'размѣр'], ['совет', 'совѣт'],
  ['ответ', 'отвѣт'], ['песн', 'пѣсн'], ['успе', 'успѣ'], ['имет', 'имѣт'],
]

const YAT_WORDS = {
  нет: 'нѣт', где: 'гдѣ', нигде: 'нигдѣ', все: 'всѣ', всех: 'всѣх', всем: 'всѣм',
  здесь: 'здѣсь', две: 'двѣ', мне: 'мнѣ', тебе: 'тебѣ', себе: 'себѣ', после: 'послѣ',
}

const PREPOSITIONS = new Set(['в', 'во', 'на', 'о', 'об', 'при'])

function keepCase(source, word) {
  return source[0] === source[0].toUpperCase() ? word[0].toUpperCase() + word.slice(1) : word
}

function convertWord(word, prev) {
  if (word.length > 1 && word === word.toUpperCase()) return word

  let w = word.toLowerCase().replace(/ё/g, 'е')

  if (YAT_WORDS[w]) w = YAT_WORDS[w]
  else for (const [from, to] of YAT_ROOTS) w = w.replace(from, to)

  if (prev && PREPOSITIONS.has(prev) && w.length > 3 && w.endsWith('е')) w = w.slice(0, -1) + 'ѣ'

  w = w.replace(new RegExp(`и(?=[${VOWELS}])`, 'g'), 'і')

  if (CONSONANTS.includes(w[w.length - 1])) w += 'ъ'

  return keepCase(word, w)
}

export function toOld(text) {
  let prev = null
  return text.replace(/[А-Яа-яЁё]+|[^А-Яа-яЁё]+/g, (part) => {
    if (!/[А-Яа-яЁё]/.test(part)) {
      if (!/^\s+$/.test(part)) prev = null
      return part
    }
    const out = convertWord(part, prev)
    prev = part.toLowerCase()
    return out
  })
}

function convert(node) {
  if (typeof node === 'string') return toOld(node)
  return Object.fromEntries(Object.entries(node).map(([k, v]) => [k, convert(v)]))
}

function merge(base, extra) {
  const out = { ...base }
  for (const [k, v] of Object.entries(extra)) {
    out[k] = typeof v === 'object' ? merge(base[k] ?? {}, v) : v
  }
  return out
}

const FLAVOUR = {
  common: {
    cancel: 'Отмѣнить',
    done: 'Извольте',
    loading: 'Извольте обождать…',
    wait: 'Извольте обождать…',
    saveFailed: 'Сохранить не удалось, не взыщите',
    serverError: 'Неполадки на телеграфѣ',
  },
  nav: {
    music: 'Граммофонъ',
    playlists: 'Альбомы',
    queue: 'Очередность',
    logout: 'Откланяться',
    editProfile: 'Визитная карточка',
  },
  plural: {
    playlists: { one: 'альбомъ', few: 'альбома', many: 'альбомовъ' },
  },
  login: {
    submit: 'Отворить',
    submitting: 'Отворяемъ...',
  },
  player: {
    nothing: 'Граммофонъ безмолвствуетъ',
    pickTrack: 'Извольте выбрать пѣсню',
  },
  playlist: {
    title: 'Альбомы',
  },
  list: {
    music: 'Граммофонъ',
  },
}

export default merge(convert(ru), FLAVOUR)
