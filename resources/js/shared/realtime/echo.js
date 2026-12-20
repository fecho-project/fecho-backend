import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { http } from '@/shared/api/http'
import { REVERB_KEY } from '@/shared/lib/config'

export function createEcho() {
  const scheme = import.meta.env.VITE_REVERB_SCHEME || location.protocol.replace(':', '')
  const port = Number(import.meta.env.VITE_REVERB_PORT || location.port || (scheme === 'https' ? 443 : 80))

  return new Echo({
    broadcaster: 'reverb',
    Pusher,
    key: REVERB_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST || location.hostname,
    wsPort: port,
    wssPort: port,
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel) => ({
      authorize: (socketId, callback) => {
        http.post('/broadcasting/auth', { socket_id: socketId, channel_name: channel.name })
          .then((response) => callback(null, response.data))
          .catch((error) => callback(error, null))
      },
    }),
  })
}
