<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TECKEY · Restablecer contraseña</title>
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
    <p class="login-sub">Crea una nueva clave segura para continuar usando el sistema.</p>

    <div class="login-features">
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </span>
        Mínimo 6 caracteres
      </div>
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
        </span>
        Cifrado con bcrypt de alta seguridad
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

  <!-- Columna derecha: formulario o mensaje de error de token -->
  <section class="lg-r">
    <h2 class="login-welcome">Nueva contraseña</h2>
    <p class="login-wsub">Registra una contraseña segura para tu cuenta institucional.</p>

    <?php if (!empty($tokenError)): ?>
      <div style="background:var(--danger-bg);color:var(--danger);border:1px solid #F5C6CB;border-radius:14px;padding:16px 18px;font-size:13.5px;line-height:1.5;margin-bottom:20px;">
        <strong>Enlace no disponible</strong><br>
        <?= htmlspecialchars($tokenError) ?>
      </div>

      <div style="margin-top:20px;">
        <a href="<?= BASE ?>/recuperar" class="login-submit" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">
          Solicitar un nuevo enlace
        </a>
      </div>

      <div style="margin-top:20px;text-align:center;">
        <a href="<?= BASE ?>/login" class="login-forgot">← Volver al inicio de sesión</a>
      </div>

    <?php else: ?>

      <?php if (!empty($error)): ?>
        <p class="err"><?= htmlspecialchars($error) ?></p>
      <?php endif ?>

      <form method="post" class="login-form">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']??'',ENT_QUOTES,'UTF-8') ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="field-group">
          <label class="field-label" for="new-pass">Nueva contraseña</label>
          <div class="field-wrap">
            <svg class="field-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input id="new-pass" type="password" name="clave" placeholder="Mínimo 6 caracteres" minlength="6" required autofocus>
            <button type="button" class="field-toggle" aria-label="Mostrar contraseña" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Ver':'Ocultar'">Ver</button>
          </div>
        </div>

        <div class="field-group">
          <label class="field-label" for="confirm-pass">Confirmar nueva contraseña</label>
          <div class="field-wrap">
            <svg class="field-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input id="confirm-pass" type="password" name="clave_confirmar" placeholder="Repite la contraseña" minlength="6" required>
            <button type="button" class="field-toggle" aria-label="Mostrar contraseña" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Ver':'Ocultar'">Ver</button>
          </div>
        </div>

        <button type="submit" class="login-submit">Actualizar contraseña</button>
      </form>

      <div style="margin-top:24px;text-align:center;">
        <a href="<?= BASE ?>/login" class="login-forgot">← Volver al inicio de sesión</a>
      </div>

    <?php endif ?>
  </section>
</div>

</body>
</html>
