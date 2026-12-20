import { http } from '@/shared/api/http'

function form(file) {
  const data = new FormData()
  data.append('image', file)
  return data
}

export async function setCover(kind, id, file) {
  const response = await http.post(`/my/${kind}/${id}/cover`, form(file))
  return response.data.data.cover_id
}

export async function removeCover(kind, id) {
  const response = await http.delete(`/my/${kind}/${id}/cover`)
  return response.data.data.cover_id
}

export async function setAvatar(file) {
  const response = await http.post('/profile/avatar', form(file))
  return response.data.data.avatar_id
}

export async function removeAvatar() {
  const response = await http.delete('/profile/avatar')
  return response.data.data.avatar_id
}
