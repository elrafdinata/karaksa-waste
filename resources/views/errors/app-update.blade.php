<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Perbarui aplikasi</title>
<style>
  :root{color-scheme:dark}
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(120% 90% at 50% 0%,#1d4a2a 0%,#0c1f13 60%);color:#eef5df;font:16px/1.5 system-ui,sans-serif}
  main{max-width:420px;text-align:center}
  .ic{width:84px;height:84px;margin:0 auto 20px;border-radius:26px;background:rgba(200,226,138,.14);display:grid;place-items:center;font-size:40px}
  h1{margin:0 0 8px;font-size:24px}
  p{margin:0 0 14px;opacity:.85}
  a.btn{display:inline-block;margin-top:6px;padding:14px 26px;border-radius:14px;background:#c8e28a;color:#10230f;font-weight:700;text-decoration:none}
  ol{text-align:left;margin:20px auto 0;padding-left:22px;opacity:.9;font-size:14px}
  code{display:block;margin-top:6px;padding:10px 12px;border-radius:10px;background:rgba(255,255,255,.08);word-break:break-all;font-size:12px;user-select:all}
</style>
</head>
<body>
<main>
  <div class="ic">⬇</div>
  <h1>Perbarui aplikasi dulu</h1>
  <p>Versi aplikasi KARAKSA WASTE di HP ini sudah terlalu lama dan tidak bisa dipakai lagi. Pasang versi terbaru, data kamu tetap aman.</p>
  <a class="btn" href="{{ $apkUrl }}" target="_blank" rel="noopener">Unduh versi terbaru</a>
  <ol>
    <li>Kalau tombol di atas tidak membuka unduhan, buka <b>Chrome</b> di HP dan ketik alamat ini:
      <code>{{ $apkUrl }}</code></li>
    <li>Pasang APK yang terunduh di atas aplikasi lama.</li>
    <li>Buka aplikasi dan masuk seperti biasa.</li>
  </ol>
</main>
</body>
</html>
