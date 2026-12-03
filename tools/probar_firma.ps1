# Prueba la firma de la web SIN el ESP32. Ejecuta en PowerShell:  .\tools\probar_firma.ps1
param(
  [string]$base    = 'http://localhost/teckey-mvc',
  [string]$secreto = $env:TECKEY_SECRETO
)
if ([string]::IsNullOrWhiteSpace($secreto)) { throw 'Configura TECKEY_SECRETO o pasa -secreto en un entorno de prueba.' }
function Firmar($texto) {
  $h = New-Object System.Security.Cryptography.HMACSHA256
  $h.Key = [Text.Encoding]::UTF8.GetBytes($secreto)
  -join ($h.ComputeHash([Text.Encoding]::UTF8.GetBytes($texto)) | ForEach-Object { $_.ToString('x2') })
}
function Llamar($nonce, $firma) {
  try { Invoke-WebRequest "$base/api/comando?aula=F-201" -Headers @{ 'X-Nonce' = $nonce; 'X-Firma' = $firma } -UseBasicParsing }
  catch { $_.Exception.Response }
}

$nonce = (Invoke-RestMethod "$base/api/nonce").nonce
Write-Host "Nonce recibido: $nonce"
$firma = Firmar "$nonce|comando|aula=F-201"

$r1 = Llamar $nonce $firma
Write-Host "1) Mensaje firmado   -> HTTP $([int]$r1.StatusCode)  (debe ser 200)"
if ($r1.Content) {
  $esperada = Firmar "$nonce|respuesta|$($r1.Content)"
  Write-Host "   Firma del servidor valida: $($r1.Headers['X-Firma'] -eq $esperada)  (debe ser True)"
}
$r2 = Llamar $nonce $firma
Write-Host "2) Mismo mensaje otra vez (repeticion) -> HTTP $([int]$r2.StatusCode)  (debe ser 401)"
$n3 = (Invoke-RestMethod "$base/api/nonce").nonce
$r3 = Llamar $n3 ('0' * 64)
Write-Host "3) Firma falsa       -> HTTP $([int]$r3.StatusCode)  (debe ser 401)"
