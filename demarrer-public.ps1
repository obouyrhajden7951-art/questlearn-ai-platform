# QuestLearn AI — liens publics via localtunnel (port 443, contourne le blocage 7844/Cloudflare)
# A lancer depuis TON terminal PowerShell (interactif) :
#   powershell -ExecutionPolicy Bypass -File .\demarrer-public.ps1
# Les URLs loca.lt changent a chaque lancement et meurent a l'arret du script.
# Premiere visite : page d'avertissement localtunnel -> mot de passe = ton IP publique (affichee ci-dessous).
$ErrorActionPreference = 'Continue'
$root = $PSScriptRoot
$tmp = Join-Path ([System.IO.Path]::GetTempPath()) 'questlearn-public'
New-Item -ItemType Directory -Force -Path $tmp | Out-Null
$started = @()

function Wait-Curl($url, $seconds) {
    $deadline = (Get-Date).AddSeconds($seconds)
    while ((Get-Date) -lt $deadline) {
        $code = curl.exe -s -o NUL -w "%{http_code}" --max-time 4 $url 2>$null
        if ($code -match '^[1-5][0-9][0-9]$' -and $code -ne '000') { return $code }
        Start-Sleep -Seconds 2
    }
    return '000'
}

function Wait-LocalUrl($outLog, $seconds) {
    $deadline = (Get-Date).AddSeconds($seconds)
    while ((Get-Date) -lt $deadline) {
        if (Test-Path $outLog) {
            $m = Select-String -Path $outLog -Pattern 'https://[a-z0-9-]+\.loca\.lt' | Select-Object -First 1
            if ($m -and $m.Matches.Count -gt 0) { return $m.Matches[0].Value }
        }
        Start-Sleep -Seconds 2
    }
    return $null
}

Write-Host '== 1) Laravel (API) sur le port 8001 ==' -ForegroundColor Cyan
if ((Wait-Curl 'http://127.0.0.1:8001/api/utilisateur/me' 3) -eq '000') {
    $started += Start-Process php -ArgumentList 'artisan serve --host=127.0.0.1 --port=8001' -WorkingDirectory $root -RedirectStandardOutput (Join-Path $tmp 'api.out.log') -RedirectStandardError (Join-Path $tmp 'api.err.log') -WindowStyle Hidden -PassThru
    Write-Host "API demarree (code HTTP : $(Wait-Curl 'http://127.0.0.1:8001/api/utilisateur/me' 30))"
} else { Write-Host 'API deja en marche sur 8001.' }

Write-Host '== 2) Tunnel public de l API (localtunnel, port 443) ==' -ForegroundColor Cyan
$started += Start-Process cmd -ArgumentList '/c npx -y localtunnel --port 8001' -RedirectStandardOutput (Join-Path $tmp 'api-lt.out.log') -RedirectStandardError (Join-Path $tmp 'api-lt.err.log') -WindowStyle Hidden -PassThru
$apiUrl = Wait-LocalUrl (Join-Path $tmp 'api-lt.out.log') 120
Write-Host "API publique : $apiUrl/api"

Write-Host '== 3) Frontend Vite (port 5174) branche sur cette API ==' -ForegroundColor Cyan
$env:VITE_API_URL = "$apiUrl/api"
$started += Start-Process node -ArgumentList 'node_modules/vite/bin/vite.js --port 5174 --host 127.0.0.1 --bypass-lock' -WorkingDirectory (Join-Path $root 'frontend') -RedirectStandardOutput (Join-Path $tmp 'vite.out.log') -RedirectStandardError (Join-Path $tmp 'vite.err.log') -WindowStyle Hidden -PassThru
Write-Host "Frontend local : $(Wait-Curl 'http://127.0.0.1:5174/' 45)"

Write-Host '== 4) Tunnel public du frontend ==' -ForegroundColor Cyan
$started += Start-Process cmd -ArgumentList '/c npx -y localtunnel --port 5174' -RedirectStandardOutput (Join-Path $tmp 'fe-lt.out.log') -RedirectStandardError (Join-Path $tmp 'fe-lt.err.log') -WindowStyle Hidden -PassThru
$feUrl = Wait-LocalUrl (Join-Path $tmp 'fe-lt.out.log') 120

Write-Host '== 5) Autoriser l origine frontend dans CORS (.env) ==' -ForegroundColor Cyan
$envPath = Join-Path $root '.env'
$lines = [System.IO.File]::ReadAllLines($envPath)
for ($i = 0; $i -lt $lines.Count; $i++) {
    if ($lines[$i] -match '^CORS_ALLOWED_ORIGINS=' -and $lines[$i] -notmatch [regex]::Escape($feUrl)) {
        $lines[$i] = ($lines[$i] + ',' + $feUrl)
    }
}
[System.IO.File]::WriteAllLines($envPath, $lines)
Write-Host 'CORS mis a jour.'

$publicIp = curl.exe -s --max-time 10 https://api.ipify.org 2>$null
Write-Host ''
Write-Host '================ LIENS PUBLICS (nouvelle version) ================' -ForegroundColor Green
Write-Host "Application : $feUrl"
Write-Host "API Laravel : $apiUrl/api"
Write-Host "Mot de passe localtunnel (page d'avertissement, 1re visite) : $publicIp"
Write-Host '====================================================================' -ForegroundColor Green
Write-Host ''
Read-Host 'Appuie sur Entree pour arreter les tunnels et les serveurs demarres par ce script'
$started | ForEach-Object { Stop-Process -Id $_.Id -Force -ErrorAction SilentlyContinue }
Get-CimInstance Win32_Process -Filter "Name='node.exe'" | Where-Object { $_.CommandLine -match 'localtunnel' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
Write-Host 'Arrete.'
