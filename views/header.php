<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>
    window.MONBIS_CONFIG = Object.freeze({
      env: <?= json_encode(defined('APP_ENV') ? APP_ENV : 'custom', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      host: <?= json_encode(defined('APP_HOST') ? APP_HOST : ($_SERVER['HTTP_HOST'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      scheme: <?= json_encode(defined('APP_SCHEME') ? APP_SCHEME : (($_SERVER['HTTPS'] ?? '') !== 'off' ? 'https' : 'http'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      baseUrl: <?= json_encode(defined('BASE_APP') ? BASE_APP : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      authenticated: <?= json_encode(!empty($isLoggedIn)) ?>,
      ssoApiBase: <?= json_encode(function_exists('getSsoApiBase') ? getSsoApiBase() : 'https://devsso.bkkjateng.co.id', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    });
    window.BASE_APP = window.MONBIS_CONFIG.baseUrl;
    try { localStorage.removeItem('dpk_token'); } catch (error) {}
  </script>
  <script src="<?= htmlspecialchars(BASE_APP . '/assets/js/idle-session.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <!-- Swiper CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
  
  <script src="https://cdn.tailwindcss.com"></script>

<link rel="icon" type="image/webp" sizes="32x32" href="./img/monbis-icon.webp?v=1">
<link rel="icon" type="image/webp" sizes="16x16" href="./img/monbis-icon.webp?v=1">

<link rel="apple-touch-icon" sizes="180x180" href="./img/monbis-icon.webp?v=1">



  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.js"></script>
  <style>
    :root { --monbis-scrollbar-thumb:#cbd5e1; --monbis-scrollbar-hover:#94a3b8; }
    :root[data-monbis-theme="dark"] { --monbis-scrollbar-thumb:#475569; --monbis-scrollbar-hover:#64748b; }
    :is(body, #sidebar, main),
    :is(body, #sidebar, main) * {
      scrollbar-width:thin !important;
      scrollbar-color:var(--monbis-scrollbar-thumb) transparent !important;
    }
    :is(body, #sidebar, main)::-webkit-scrollbar,
    :is(body, #sidebar, main) *::-webkit-scrollbar { width:3px !important; height:3px !important; }
    :is(body, #sidebar, main) *::-webkit-scrollbar-track,
    :is(body, #sidebar, main)::-webkit-scrollbar-track { background:transparent !important; }
    :is(body, #sidebar, main) *::-webkit-scrollbar-thumb,
    :is(body, #sidebar, main)::-webkit-scrollbar-thumb {
      border-radius:3px !important;
      background:var(--monbis-scrollbar-thumb) !important;
    }
    :is(body, #sidebar, main) *::-webkit-scrollbar-thumb:hover,
    :is(body, #sidebar, main)::-webkit-scrollbar-thumb:hover { background:var(--monbis-scrollbar-hover) !important; }
    :is(body, #sidebar, main) *::-webkit-scrollbar-corner,
    :is(body, #sidebar, main)::-webkit-scrollbar-corner { background:transparent !important; }
  </style>
  <?php if (($page ?? '') === 'login'): ?>
    <link rel="stylesheet" href="./assets/css/login.css?v=3">
    <script src="./assets/js/login-showcase.js?v=1" defer></script>
  <?php endif; ?>
  <?php if (!in_array(($page ?? ''), ['login', 'tv', 'tv_cabang'], true)) require __DIR__ . '/components/sidebar_behavior.php'; ?>
  <title>MONBIS</title>
</head>
<body class="bg-sky-50<?= !empty($forcePasswordChange) ? ' monbis-force-password-change' : '' ?>">
  <!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
