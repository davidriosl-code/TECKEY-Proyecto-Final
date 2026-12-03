<?php
$items = [
  ['dashboard', 'Panel', '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>'],
  ['aulas', 'Aulas y pabellones', '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
  ['profesores', 'Profesores', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
  ['solicitudes', 'Solicitudes', '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
  ['logs', 'Registro de accesos', '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>'],
  ['dispositivos', 'Lectores de huella', '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/>']
];
$svg = fn($p, $s = 20) => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TECKEY · <?= htmlspecialchars($titulo) ?></title>
<link rel="icon" type="image/png" href="<?= BASE ?>/img/FAS-removebg-preview.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE ?>/css/teckey.css">
<link rel="stylesheet" href="<?= BASE ?>/css/style.css">
<link rel="stylesheet" href="<?= BASE ?>/css/ui.css">
</head>
<body>

<nav>
  <div class="nav-header">
    <img src="<?= BASE ?>/img/FAS-removebg-preview.png" alt="TECKEY" class="nav-logo">
  </div>
  <div class="nav-menu">
    <?php foreach ($items as $i): ?>
      <a href="<?= BASE ?>/<?= $i[0] ?>" class="<?= $i[0] == $nav ? 'on' : '' ?>">
        <?= $svg($i[2], 19) ?>
        <span><?= $i[1] ?></span>
        <?php if ($i[0] == 'solicitudes'): ?><b id="nb" hidden></b><?php endif ?>
      </a>
    <?php endforeach ?>
  </div>
  <a href="<?= BASE ?>/logout" class="nav-logout">
    <?= $svg('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>', 19) ?>
    <span>Cerrar sesión</span>
  </a>
</nav>

<main>
  <header>
    <div>
      <h1><?= htmlspecialchars($titulo) ?></h1>
      <div class="sub">
        <span class="live"></span>Actualizado en vivo · Administrador
      </div>
    </div>
    <div class="hdr">
      <div class="clock-wrap">
        <div class="clock" id="clk"></div>
        <div class="sub" id="dt"></div>
      </div>

      <div class="hdr-divider"></div>

      <div class="bellw">
        <button id="bell" aria-label="Notificaciones">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>
          </svg>
          <b id="bell-n" hidden>0</b>
        </button>
        <div id="bell-box" class="bellbox">
          <div class="bh">
            <span>Notificaciones</span>
            <span class="bh-badge" id="bell-badge-total">0 nuevas</span>
          </div>
          <div id="bell-list"></div>
          <div class="bell-footer">
            <a href="<?= BASE ?>/solicitudes">Ver todas las solicitudes →</a>
          </div>
        </div>
      </div>

      <div class="user-chip">
        <div class="user-chip-avatar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
          </svg>
        </div>
        <div class="user-chip-info">
          <span class="user-chip-name"><?= htmlspecialchars($_SESSION['nombre'] ?? 'Administrador') ?></span>
          <span class="user-chip-sub">Campus Arequipa</span>
        </div>
      </div>
    </div>
  </header>

  <?= $content ?>
</main>

<script>const BASE = '<?= BASE ?>'; const CSRF = '<?= htmlspecialchars($_SESSION['csrf']??'',ENT_QUOTES,'UTF-8') ?>';</script>
<script src="<?= BASE ?>/js/core/core.js"></script>
<script src="<?= BASE ?>/js/core/ui.js"></script>
<script src="<?= BASE ?>/js/admin/<?= $js ?>.js"></script>
</body>
</html>
