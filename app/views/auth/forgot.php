<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TECKEY · Recuperar contraseña</title>
<link rel="icon" type="image/png" href="<?= BASE ?>/img/FAS-removebg-preview.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE ?>/css/teckey.css">
<link rel="stylesheet" href="<?= BASE ?>/css/style.css">
</head>
<body class="login">

<div class="login-card">
  <!-- Columna izquierda: panel de marca institucional -->
  <section class="lg-l">
    <img src="<?= BASE ?>/img/FAS-removebg-preview.png" alt="TECKEY" class="login-logo">

    <h1 class="login-title">Control de acceso a aulas, en tiempo real</h1>
    <p class="login-sub">Recupera el acceso a tu cuenta institucional de forma segura.</p>

    <div class="login-features">
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </span>
        Token seguro de un solo uso
      </div>
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </span>
        Expiración automática en 60 minutos
      </div>
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
        </span>
        Protección de datos y cifrado
      </div>
    </div>

    <div class="login-footer">Tecsup Arequipa</div>

    <svg class="login-fp" viewBox="0 0 220 220" fill="none" aria-hidden="true">
      <path d="M110 200 A90 90 0 0 1 20 110" stroke="rgba(255,255,255,.12)" stroke-width="2.5"/>
      <path d="M110 180 A70 70 0 0 1 40 110" stroke="rgba(255,255,255,.10)" stroke-width="2"/>
      <path d="M110 160 A50 50 0 0 1 60 110" stroke="rgba(255,255,255,.08)" stroke-width="1.5"/>
      <path d="M110 140 A30 30 0 0 1 80 110" stroke="rgba(255,255,255,.06)" stroke-width="1.5"/>
    </svg>
  </section>

  <!-- Columna derecha: formulario de solicitud -->
  <section class="lg-r">
    <h2 class="login-welcome">Recuperar contraseña</h2>
    <p class="login-wsub">Ingresa tu correo institucional o usuario para recibir las instrucciones.</p>

    <?php if (!empty($info)): ?>
      <div style="background:var(--ok-bg);color:var(--ok);border:1px solid #C3E6D3;border-radius:14px;padding:16px 18px;font-size:13.5px;line-height:1.5;margin-bottom:20px;">
        <?= htmlspecialchars($info) ?>
      </div>
    <?php endif ?>

    <?php if (!empty($error)): ?>
      <p class="err"><?= htmlspecialchars($error) ?></p>
    <?php endif ?>

    <form method="post" class="login-form">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']??'',ENT_QUOTES,'UTF-8') ?>">
      <div class="field-group">
        <label class="field-label" for="recover-email">Correo institucional o usuario</label>
        <div class="field-wrap">
          <svg class="field-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          <input id="recover-email" type="text" name="correo" placeholder="ejemplo@tecsup.edu.pe o usuario" required autofocus>
        </div>
      </div>

      <button type="submit" class="login-submit">Enviar enlace de recuperación</button>
    </form>

    <div style="margin-top:24px;text-align:center;">
      <a href="<?= BASE ?>/login" class="login-forgot" style="display:inline-flex;align-items:center;gap:6px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Volver al inicio de sesión
      </a>
    </div>
  </section>
</div>

</body>
</html>
