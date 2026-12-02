<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TECKEY · Acceso</title>
<link rel="icon" type="image/png" href="<?= BASE ?>/img/FAS-removebg-preview.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE ?>/css/teckey.css">
<link rel="stylesheet" href="<?= BASE ?>/css/style.css">
</head>
<body class="login">

<div class="login-card">
  <!-- Columna izquierda: panel de marca -->
  <section class="lg-l">
    <img src="<?= BASE ?>/img/FAS-removebg-preview.png" alt="TECKEY" class="login-logo">

    <h1 class="login-title">Control de acceso a aulas, en tiempo real</h1>
    <p class="login-sub">Gestiona docentes, huellas y horarios desde un solo lugar.</p>

    <div class="login-features">
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="12" cy="12" r="3"/></svg>
        </span>
        Estado de las aulas en vivo
      </div>
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        </span>
        Solicitudes de recuperación de clase
      </div>
      <div class="login-feat">
        <span class="login-feat-ic" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
        </span>
        Registro seguro de accesos
      </div>
    </div>

    <div class="login-footer">Tecsup Arequipa</div>

    <!-- Huella decorativa -->
    <svg class="login-fp" viewBox="0 0 220 220" fill="none" aria-hidden="true">
      <path d="M110 200 A90 90 0 0 1 20 110" stroke="rgba(255,255,255,.12)" stroke-width="2.5"/>
      <path d="M110 180 A70 70 0 0 1 40 110" stroke="rgba(255,255,255,.10)" stroke-width="2"/>
      <path d="M110 160 A50 50 0 0 1 60 110" stroke="rgba(255,255,255,.08)" stroke-width="1.5"/>
      <path d="M110 140 A30 30 0 0 1 80 110" stroke="rgba(255,255,255,.06)" stroke-width="1.5"/>
    </svg>
  </section>

  <!-- Columna derecha: formulario -->
  <section class="lg-r">
    <h2 class="login-welcome">Bienvenido</h2>
    <p class="login-wsub">Ingresa con tu cuenta institucional para continuar.</p>

    <form method="post" class="login-form">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']??'',ENT_QUOTES,'UTF-8') ?>">
      <div class="field-group">
        <label class="field-label" for="login-user">Usuario</label>
        <div class="field-wrap">
          <svg class="field-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
          <input id="login-user" name="usuario" placeholder="Ingresa tu usuario" required autofocus>
        </div>
      </div>

      <div class="field-group">
        <label class="field-label" for="login-pass">Contraseña</label>
        <div class="field-wrap">
          <svg class="field-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <input id="login-pass" type="password" name="clave" placeholder="Ingresa tu contraseña" required>
          <button type="button" class="field-toggle" aria-label="Mostrar contraseña" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Ver':'Ocultar'">Ver</button>
        </div>
      </div>

      <?php if (!empty($success)): ?><div class="tag CONCEDIDO" style="display:flex;padding:12px 14px;border-radius:12px;font-size:13.5px;margin-bottom:14px;line-height:1.4;background:var(--ok-bg);color:var(--ok);"><?= htmlspecialchars($success) ?></div><?php endif ?>
      <?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif ?>

      <button type="submit" class="login-submit">Iniciar sesión</button>
    </form>

    <a href="<?= BASE ?>/recuperar" class="login-forgot">¿Olvidaste tu contraseña?</a>

  </section>
</div>

</body>
</html>
