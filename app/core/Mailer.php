<?php
/** Cliente SMTP nativo y formateador de correos institucionales para TECKEY. */
class Mailer {

  /**
   * Envía un correo con el enlace seguro de restablecimiento de contraseña.
   *
   * @param string $to Correo de destino.
   * @param string $name Nombre del usuario.
   * @param string $resetUrl Enlace con token criptográfico.
   * @return array ['ok' => bool, 'error' => string|null]
   */
  static function sendResetEmail($to, $name, $resetUrl) {
    $subject = 'Recuperación de contraseña · TECKEY Tecsup';
    $html = self::buildResetEmailBody($name, $resetUrl);
    return self::send($to, $name, $subject, $html);
  }

  static function sendActivationEmail($to,$name,$activationUrl) {
    $safeName=htmlspecialchars($name,ENT_QUOTES,'UTF-8');$safeUrl=htmlspecialchars($activationUrl,ENT_QUOTES,'UTF-8');
    $html="<!doctype html><html lang=\"es\"><meta charset=\"utf-8\"><body style=\"font-family:Arial,sans-serif;color:#0b2545\"><h2>Activa tu cuenta TecKey</h2><p>Hola {$safeName}, establece tu contraseña con este enlace (válido por 24 horas):</p><p><a href=\"{$safeUrl}\">Activar cuenta y crear contraseña</a></p><p>Si no esperabas este mensaje, puedes ignorarlo.</p></body></html>";
    return self::send($to,$name,'Activa tu cuenta · TECKEY',$html);
  }

  /**
   * Envía un correo a través de SMTP utilizando sockets de PHP.
   *
   * @param string $to
   * @param string $toName
   * @param string $subject
   * @param string $htmlBody
   * @param array $options Opciones para sobrescribir host, port, etc. en pruebas.
   */
  static function send($to, $toName, $subject, $htmlBody, $options = []) {
    $host = $options['host'] ?? SMTP_HOST;
    $port = (int)($options['port'] ?? SMTP_PORT);
    $user = $options['user'] ?? SMTP_USER;
    $pass = $options['pass'] ?? SMTP_PASS;
    $secure = $options['secure'] ?? SMTP_SECURE;
    $from = $options['from'] ?? SMTP_FROM;
    $fromName = $options['from_name'] ?? SMTP_FROM_NAME;

    // Si no hay host SMTP configurado, retornar error explicativo
    if (empty($host)) {
      return [
        'ok' => false,
        'error' => 'SMTP_NOT_CONFIGURED',
        'message' => 'El servidor SMTP no está configurado en las variables de entorno.'
      ];
    }

    try {
      $timeout = 8;
      $errno = 0;
      $errstr = '';

      $connectHost = ($secure === 'ssl') ? 'ssl://' . $host : $host;
      $socket = @stream_socket_client("$connectHost:$port", $errno, $errstr, $timeout);

      if (!$socket) {
        throw new Exception("No se pudo conectar al servidor SMTP ($host:$port): $errstr (código $errno)");
      }

      stream_set_timeout($socket, $timeout);

      // 1. Leer saludo inicial
      self::expectResponse($socket, '220');

      // 2. Enviar EHLO
      self::sendCommand($socket, 'EHLO teckey.tecsup.edu.pe', '250');

      // 3. Iniciar TLS si está configurado
      if ($secure === 'tls') {
        self::sendCommand($socket, 'STARTTLS', '220');
        $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        if (!stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
          throw new Exception('Falló la negociación TLS con el servidor SMTP.');
        }
        self::sendCommand($socket, 'EHLO teckey.tecsup.edu.pe', '250');
      }

      // 4. Autenticación AUTH LOGIN si hay credenciales
      if (!empty($user) && !empty($pass)) {
        self::sendCommand($socket, 'AUTH LOGIN', '334');
        self::sendCommand($socket, base64_encode($user), '334');
        self::sendCommand($socket, base64_encode($pass), '235');
      }

      // 5. Remitente y Destinatario
      self::sendCommand($socket, "MAIL FROM:<$from>", '250');
      self::sendCommand($socket, "RCPT TO:<$to>", '250');

      // 6. Enviar contenido
      self::sendCommand($socket, 'DATA', '354');

      $headers = [
        "Date: " . date('r'),
        "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>",
        "To: =?UTF-8?B?" . base64_encode($toName) . "?= <$to>",
        "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
        "MIME-Version: 1.0",
        "Content-Type: text/html; charset=UTF-8",
        "Content-Transfer-Encoding: 8bit",
        "X-Mailer: TECKEY-Mailer"
      ];

      $payload = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.";
      self::sendCommand($socket, $payload, '250');

      // 7. Cerrar sesión
      self::sendCommand($socket, 'QUIT', '221');
      fclose($socket);

      return ['ok' => true];
    } catch (Exception $e) {
      if (isset($socket) && is_resource($socket)) {
        @fclose($socket);
      }
      return [
        'ok' => false,
        'error' => 'SMTP_ERROR',
        'message' => $e->getMessage()
      ];
    }
  }

  private static function sendCommand($socket, $cmd, $expectedCode) {
    fwrite($socket, $cmd . "\r\n");
    self::expectResponse($socket, $expectedCode);
  }

  private static function expectResponse($socket, $expectedCode) {
    $response = '';
    while ($line = fgets($socket, 512)) {
      $response .= $line;
      if (isset($line[3]) && $line[3] === ' ') break;
    }
    $code = substr($response, 0, 3);
    if ($code !== $expectedCode) {
      throw new Exception("Respuesta SMTP inesperada: $response (se esperaba código $expectedCode)");
    }
  }

  /**
   * Maqueta HTML institucional para el correo de recuperación.
   */
  private static function buildResetEmailBody($name, $resetUrl) {
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
  body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background-color: #F3F6FB; margin: 0; padding: 24px; color: #0B2545; }
  .box { max-width: 540px; margin: 0 auto; background: #FFFFFF; border-radius: 20px; border: 1px solid #E3E8EF; padding: 36px 32px; box-shadow: 0 4px 16px rgba(11,37,69,.05); }
  .header { border-bottom: 1px solid #EDF1F6; padding-bottom: 20px; margin-bottom: 24px; }
  .logo { font-size: 24px; font-weight: 800; color: #0B2545; letter-spacing: -0.02em; }
  .logo span { color: #1D5FA8; font-weight: 500; font-size: 14px; margin-left: 8px; }
  h1 { font-size: 20px; font-weight: 700; color: #0B2545; margin: 0 0 12px; }
  p { font-size: 14.5px; line-height: 1.6; color: #4A5B73; margin: 0 0 18px; }
  .btn { display: inline-block; background-color: #0B2545; color: #FFFFFF !important; text-decoration: none; font-weight: 600; font-size: 14.5px; padding: 14px 28px; border-radius: 12px; margin: 12px 0 24px; }
  .note { font-size: 12.5px; color: #718096; background: #F8FAFD; border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px 14px; margin-top: 24px; }
  .footer { font-size: 11.5px; color: #A0AEC0; margin-top: 28px; text-align: center; border-top: 1px solid #EDF1F6; padding-top: 18px; }
</style>
</head>
<body>
  <div class="box">
    <div class="header">
      <div class="logo">TECKEY <span>Tecsup Arequipa</span></div>
    </div>
    <h1>Hola, {$safeName}</h1>
    <p>Hemos recibido una solicitud para restablecer la contraseña de tu cuenta en el sistema de control de acceso a aulas <strong>TECKEY</strong>.</p>
    <p>Para registrar tu nueva contraseña, haz clic en el siguiente botón:</p>
    <div style="text-align: center;">
      <a href="{$safeUrl}" class="btn">Restablecer mi contraseña</a>
    </div>
    <p style="font-size: 13px; color: #718096; word-break: break-all;">
      Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
      <a href="{$safeUrl}" style="color: #1D5FA8;">{$safeUrl}</a>
    </p>
    <div class="note">
      <strong>Información de seguridad:</strong>
      <ul style="margin: 6px 0 0; padding-left: 18px;">
        <li>Este enlace expira en <strong>60 minutos</strong>.</li>
        <li>Solo puede utilizarse una vez.</li>
        <li>Si tú no realizaste esta solicitud, puedes ignorar este mensaje; tu contraseña actual se mantendrá segura.</li>
      </ul>
    </div>
    <div class="footer">
      Tecsup Arequipa · Sistema de Control de Acceso TECKEY<br>
      Este es un correo automático, por favor no respondas a este mensaje.
    </div>
  </div>
</body>
</html>
HTML;
  }
}
