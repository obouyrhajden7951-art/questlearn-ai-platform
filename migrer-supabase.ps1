# Migration QuestLearn : schema Laravel sur Postgres Supabase + copie des donnees MySQL.
# A lancer depuis un reseau ou le port 5432 du pooler Supabase est joignable
# (hotspot 4G/5G du telephone par exemple). Mot de passe lu depuis .env
# (SUPABASE_DB_PASSWORD), jamais en clair dans ce script.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

$password = (Select-String -Path .env -Pattern '^SUPABASE_DB_PASSWORD=(.*)$').Matches[0].Groups[1].Value
if (-not $password) {
    Write-Host 'SUPABASE_DB_PASSWORD manquant dans .env — ajoute-le puis relance.' -ForegroundColor Red
    exit 1
}

$env:DB_CONNECTION = 'pgsql'
$env:DB_HOST = 'aws-0-eu-west-2.pooler.supabase.com'
$env:DB_PORT = '5432'
$env:DB_DATABASE = 'postgres'
$env:DB_USERNAME = 'postgres.gqaovftkfqjbrsaneftw'
$env:DB_PASSWORD = $password

Write-Host '== 1) Schema : php artisan migrate --force (Postgres Supabase) ==' -ForegroundColor Cyan
php artisan migrate --force
if ($LASTEXITCODE -ne 0) { Write-Host 'Echec des migrations : rien copie. Verifie le message ci-dessus.' -ForegroundColor Red; exit 1 }

Write-Host '== 2) Donnees : copie MySQL -> Postgres avec verification des comptes ==' -ForegroundColor Cyan
php scripts/migrate-to-supabase.php
if ($LASTEXITCODE -ne 0) { Write-Host 'Copie terminee avec ecarts : voir le detail ci-dessus.' -ForegroundColor Yellow; exit 1 }

Write-Host '== 3) Bascule de l application ==' -ForegroundColor Cyan
Write-Host 'Copie terminee. Pour basculer l application sur Postgres, remplace dans .env :'
Write-Host '  DB_CONNECTION=pgsql'
Write-Host '  DB_HOST=aws-0-eu-west-2.pooler.supabase.com'
Write-Host '  DB_PORT=5432'
Write-Host '  DB_DATABASE=postgres'
Write-Host '  DB_USERNAME=postgres.gqaovftkfqjbrsaneftw'
Write-Host '  DB_PASSWORD=<SUPABASE_DB_PASSWORD> (meme valeur)'
Write-Host 'puis php artisan config:clear et redémarre le serveur. MySQL reste intact en secours.'
