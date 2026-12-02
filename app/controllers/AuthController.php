<?php
/** Inicio y cierre de sesión (admin o docente) y recuperación de contraseña. */
class AuthController extends Controller {
  protected $role = null;

  function login() {
    if (!empty($_SESSION['rol'])) $this->redirect($_SESSION['rol'] == 'admin' ? 'dashboard' : 'docente');
    $error = null;
    $success = null;
    if (isset($_GET['restablecido'])) {
      $success = 'Tu contraseña ha sido actualizada con éxito. Ya puedes iniciar sesión.';
    }
    if (isset($_GET['activada'])) $success='Tu cuenta está activa. Ya puedes iniciar sesión.';
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
      $this->requireCsrf();
      $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
      if(!RateLimiter::allowed('login_ip',$ip)){$error='Demasiados intentos. Espera 15 minutos e inténtalo de nuevo.';return $this->view('auth/login',compact('error','success'),null);}
      $u = User::find(trim($_POST['usuario'] ?? ''));
      if ($u && (int)($u['is_active']??1)===1 && password_verify($_POST['clave'] ?? '', $u['password'])) {
        RateLimiter::clear('login_ip',$ip);
        session_regenerate_id(true);
        $_SESSION = ['uid' => $u['id'], 'rol' => $u['role'], 'nombre' => $u['name'], 'professor_id' => $u['professor_id'], 'csrf' => bin2hex(random_bytes(32))];
        $this->redirect($u['role'] == 'admin' ? 'dashboard' : 'docente');
      }
      RateLimiter::hit('login_ip',$ip);
      $error = 'Usuario o contraseña incorrectos';
    }
    $this->view('auth/login', compact('error', 'success'), null);
  }

  function logout() { session_destroy(); $this->redirect('login'); }

  /**
   * Paso 1: Formulario para ingresar correo/usuario y envío de enlace con token.
   */
  function recuperar() {
    if (!empty($_SESSION['rol'])) $this->redirect($_SESSION['rol'] == 'admin' ? 'dashboard' : 'docente');
    $info = null;
    $error = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $this->requireCsrf();
      $correo = trim($_POST['correo'] ?? '');
      if ($correo === '') {
        $error = 'Por favor ingresa tu correo institucional o nombre de usuario.';
      } else {
        $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');$subject=mb_strtolower($correo,'UTF-8');
        if(!RateLimiter::allowed('reset_ip',$ip)||!RateLimiter::allowed('reset_email',$subject)){
          $info='Si la cuenta indicada está registrada, te hemos enviado un enlace seguro para restablecer tu contraseña. Revisa tu bandeja de entrada o spam.';
          $this->view('auth/forgot',compact('info','error'),null);return;
        }
        RateLimiter::hit('reset_ip',$ip);RateLimiter::hit('reset_email',$subject);
        $u = User::findByEmailOrUsername($correo);

        // Regla de seguridad: Respuesta genérica para no revelar si un correo existe o no
        $info = 'Si la cuenta indicada está registrada, te hemos enviado un enlace seguro para restablecer tu contraseña. Revisa tu bandeja de entrada o spam.';

        if ($u && !empty($u['resolved_email'])) {
          $token = PasswordReset::create((int)$u['id'], 3600);
          $resetUrl = (APP_URL ?: (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8080')))
            . BASE . "/restablecer?token=" . urlencode($token);

          Mailer::sendResetEmail($u['resolved_email'], $u['display_name'], $resetUrl);
        }
      }
    }

    $this->view('auth/forgot', compact('info', 'error'), null);
  }

  /**
   * Paso 2: Validación del token y formulario para registrar la nueva contraseña.
   */
  function restablecer() {
    if (!empty($_SESSION['rol'])) $this->redirect($_SESSION['rol'] == 'admin' ? 'dashboard' : 'docente');
    $token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
    $error = null;
    $tokenError = null;

    if ($token === '') {
      $tokenError = 'El enlace de recuperación es inválido o no contiene un token.';
      return $this->view('auth/reset', compact('token', 'tokenError', 'error'), null);
    }

    $check = PasswordReset::verify($token);
    if (!$check['valid']) {
      $tokenError = match ($check['reason']) {
        'expired' => 'El enlace de recuperación ha expirado (validez máxima de 60 minutos). Por favor solicita uno nuevo.',
        'used' => 'Este enlace de recuperación ya ha sido utilizado anteriormente. Por seguridad no se puede reutilizar.',
        default => 'El enlace de recuperación es inválido o no existe.'
      };
      return $this->view('auth/reset', compact('token', 'tokenError', 'error'), null);
    }

    // Procesar envío de nueva contraseña
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $this->requireCsrf();
      $clave = $_POST['clave'] ?? '';
      $claveConfirmar = $_POST['clave_confirmar'] ?? '';

      if (strlen($clave) < 6) {
        $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
      } elseif ($clave !== $claveConfirmar) {
        $error = 'Las contraseñas ingresadas no coinciden.';
      } else {
        // Token vigente: actualizar contraseña del usuario
        $userId = (int)$check['data']['user_id'];
        User::updatePassword($userId, $clave);

        // Invalidar el token inmediatamente (uso único estricto)
        PasswordReset::consume($token);

        // Redirigir al login con mensaje de éxito
        $this->redirect('login?restablecido=1');
      }
    }

    $this->view('auth/reset', compact('token', 'tokenError', 'error'), null);
  }

  function activar() {
    $token=trim($_GET['token']??($_POST['token']??''));$error=null;$tokenError=null;
    if(!AccountActivation::find($token))$tokenError='El enlace de activación es inválido, expiró o ya fue utilizado.';
    elseif($_SERVER['REQUEST_METHOD']==='POST'){
      $this->requireCsrf();
      $password=$_POST['clave']??'';$confirm=$_POST['clave_confirmar']??'';
      if(strlen($password)<8)$error='Usa una contraseña de al menos 8 caracteres.';
      elseif($password!==$confirm)$error='Las contraseñas no coinciden.';
      elseif(AccountActivation::consume($token,$password))$this->redirect('login?activada=1');
      else $tokenError='El enlace de activación ya no es válido.';
    }
    $this->view('auth/activate',compact('token','error','tokenError'),null);
  }
}
