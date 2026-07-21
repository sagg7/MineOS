param(
    [string]$HostName = "shared20.accountservergroup.com",
    [string]$UserName = "codeshor",
    [int]$Port = 22,
    [string]$IdentityFile = "$HOME\.ssh\id_ed25519_site5",
    [string]$RemoteBase = "/home3/codeshor",
    [string]$PublicUrl = "https://mine.codeshore.net",
    [switch]$SkipTests,
    [switch]$AllowDirty
)

$ErrorActionPreference = "Stop"
$repoRoot = Split-Path -Parent $PSScriptRoot
$backendPath = Join-Path $repoRoot "mining-erp-backend"
$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$archive = Join-Path $env:TEMP "mineos-$timestamp.tar.gz"
$remoteArchive = "$RemoteBase/mineos-release-$timestamp.tar.gz"

if (-not (Test-Path -LiteralPath $IdentityFile)) {
    throw "No se encontro la llave SSH: $IdentityFile"
}

if (-not $AllowDirty -and (git -C $repoRoot status --porcelain)) {
    throw "El repositorio tiene cambios sin commit. Confirma el alcance y usa -AllowDirty solo para una prueba deliberada."
}

if (-not $SkipTests) {
    Push-Location $backendPath
    try {
        php artisan test --compact
    }
    finally {
        Pop-Location
    }
}

git -C $repoRoot archive --format=tar.gz --output=$archive HEAD:mining-erp-backend
if ($LASTEXITCODE -ne 0) {
    throw "No se pudo crear el artefacto desde Git."
}

$sshTarget = "$UserName@$HostName"
scp -q -P $Port -i $IdentityFile $archive "${sshTarget}:$remoteArchive"
if ($LASTEXITCODE -ne 0) {
    throw "No se pudo subir el artefacto al servidor."
}

$remoteScript = @'
set -eu
REMOTE_BASE="__REMOTE_BASE__"
TIMESTAMP="__TIMESTAMP__"
ARCHIVE="__REMOTE_ARCHIVE__"
CURRENT="$REMOTE_BASE/mineos-app"
RELEASES="$REMOTE_BASE/mineos-releases"
SHARED="$REMOTE_BASE/mineos-shared"
RELEASE="$RELEASES/$TIMESTAMP"
BACKUPS="$REMOTE_BASE/mineos-backups"
COMPOSER_BIN="$(command -v composer || true)"
if [ -z "$COMPOSER_BIN" ]; then
    for candidate in "$REMOTE_BASE/bin/composer" /opt/cpanel/composer/bin/composer; do
        if [ -x "$candidate" ]; then
            COMPOSER_BIN="$candidate"
            break
        fi
    done
fi
[ -n "$COMPOSER_BIN" ] || { echo "Composer no disponible" >&2; exit 1; }

mkdir -p "$RELEASES" "$SHARED" "$BACKUPS"

if [ ! -f "$SHARED/.env" ]; then
    cp "$CURRENT/.env" "$SHARED/.env"
fi

if [ ! -d "$SHARED/storage" ]; then
    cp -a "$CURRENT/storage" "$SHARED/storage"
fi

mkdir -p "$RELEASE"
tar -xzf "$ARCHIVE" -C "$RELEASE"
mkdir -p "$RELEASE/bootstrap/cache"
chmod ug+rwx "$RELEASE/bootstrap/cache"
ln -s "$SHARED/.env" "$RELEASE/.env"
rm -rf "$RELEASE/storage"
ln -s "$SHARED/storage" "$RELEASE/storage"

cd "$RELEASE"
"$COMPOSER_BIN" install --no-dev --prefer-dist --no-interaction --optimize-autoloader
php artisan migrate --force
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize

if [ -e "$CURRENT" ] && [ ! -L "$CURRENT" ]; then
    mv "$CURRENT" "$BACKUPS/mineos-app-$TIMESTAMP"
fi

ln -sfn "$RELEASE" "$CURRENT.next"
mv -Tf "$CURRENT.next" "$CURRENT"
rm -f "$ARCHIVE"

find "$RELEASES" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' \
    | sort -nr \
    | tail -n +6 \
    | cut -d' ' -f2- \
    | xargs -r rm -rf

php artisan queue:restart
php artisan about --only=environment
'@

$remoteScript = $remoteScript.Replace("__REMOTE_BASE__", $RemoteBase)
$remoteScript = $remoteScript.Replace("__TIMESTAMP__", $timestamp)
$remoteScript = $remoteScript.Replace("__REMOTE_ARCHIVE__", $remoteArchive)
$remoteScript = $remoteScript.Replace("`r`n", "`n")

$encodedScript = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($remoteScript))
ssh -T -p $Port -i $IdentityFile $sshTarget "printf '%s' '$encodedScript' | base64 -d | sh"
if ($LASTEXITCODE -ne 0) {
    throw "El despliegue remoto fallo. El enlace actual no se modifica hasta completar la preparacion del release."
}

$health = Invoke-RestMethod -Uri "$PublicUrl/api/v1/health" -TimeoutSec 20
if ($health.status -ne "ok") {
    throw "El health check no devolvio estado ok."
}

Remove-Item -LiteralPath $archive -Force -ErrorAction SilentlyContinue
Write-Host "Deploy estable completado: $timestamp"
Write-Host "Health: $($health.status) / $($health.service)"
