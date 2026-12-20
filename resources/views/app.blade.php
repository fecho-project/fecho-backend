<!DOCTYPE html>
<html lang="ru">
  <head>
    <meta charset="UTF-8">
    <link rel="icon" href="/favicon.ico?v=3" sizes="16x16 32x32 48x48">
    <link rel="icon" href="/icons/fecho-v3.svg" type="image/svg+xml" sizes="any">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon-v3.png">
    <meta name="theme-color" content="#0c0c0d">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="fecho">
    <title>fecho</title>
    <script>
      window.fecho = @json([
        'reverbKey' => config('broadcasting.connections.reverb.key'),
      ]);

      try {
        var a = JSON.parse(localStorage.getItem('fecho.appearance') || '{}')
        if (a.theme) document.documentElement.dataset.theme = a.theme
        if (a.accent) document.documentElement.style.setProperty('--accent', a.accent)
      } catch (e) {}
</script>
    @vite('resources/js/main.js')
  </head>
  <body>
    <div id="app"></div>
  </body>
</html>
