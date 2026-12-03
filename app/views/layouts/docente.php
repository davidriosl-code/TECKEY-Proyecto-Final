<?php
$ic = [
  'inicio' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
  'recuperar' => '<path d="M12 5v14M5 12h14"/>',
  'mis' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>'
];
$items = [
  ['inicio', 'Mi horario', 'docente'],
  ['recuperar', 'Solicitar recuperación', 'docente/recuperar'],
  ['mis', 'Mis solicitudes', 'docente/solicitudes']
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
      <a href="<?= BASE ?>/<?= $i[2] ?>" class="<?= $i[0] == $nav ? 'on' : '' ?>">
        <?= $svg($ic[$i[0]], 19) ?>
        <span><?= $i[1] ?></span>
      </a>
    <?php endforeach ?>
  </div>

  <div class="profcard">
    <a class="pout" href="<?= BASE ?>/logout" title="Cerrar sesión">
      <?= $svg('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>', 18) ?>
    </a>
    <div class="pavatar">
      <?= $svg('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>', 40) ?>
    </div>
    <b><?= htmlspecialchars(($prof['first_name'] ?? '') . ' ' . ($prof['last_name'] ?? '')) ?></b>
    <small><?= htmlspecialchars(function_exists('mb_strtoupper') ? mb_strtoupper($prof['career'] ?? '') : strtoupper($prof['career'] ?? '')) ?></small>
    <div class="profcard-badges">
      <span class="vig"><i></i>VIGENTE</span>
      <span class="fpst"><?= !empty($prof['fingerprint_id']) ? 'Huella registrada' : 'Huella pendiente' ?></span>
    </div>
  </div>
</nav>

<main>
  <header>
    <div>
      <h1><?= htmlspecialchars($titulo) ?></h1>
      <div class="sub">
        <span class="live"></span>Portal docente · Tecsup Arequipa
      </div>
    </div>
    <div class="hdr">
      <div class="clock-wrap">
        <div class="clock" id="clk"></div>
        <div class="sub" id="dt"></div>
      </div>
    </div>
  </header>

  <?= $content ?>
</main>

<script>const BASE = '<?= BASE ?>'; const CSRF = '<?= htmlspecialchars($_SESSION['csrf']??'',ENT_QUOTES,'UTF-8') ?>'; const NAME = <?= json_encode(($prof['first_name'] ?? '') . ' ' . ($prof['last_name'] ?? '')) ?>;</script>
<script src="<?= BASE ?>/js/core/core.js"></script>
<script src="<?= BASE ?>/js/core/ui.js"></script>
<script src="<?= BASE ?>/js/docente/<?= $js ?>.js"></script>
</body>
</html>
