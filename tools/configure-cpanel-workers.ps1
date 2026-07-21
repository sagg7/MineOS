param(
    [string]$HostName = "shared20.accountservergroup.com",
    [string]$UserName = "codeshor",
    [int]$Port = 22,
    [string]$IdentityFile = "$HOME\.ssh\id_ed25519_site5",
    [string]$AppPath = "/home3/codeshor/mineos-app"
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path -LiteralPath $IdentityFile)) {
    throw "No se encontro la llave SSH: $IdentityFile"
}

$remoteScript = @'
set -eu
APP_PATH="__APP_PATH__"
PHP_BIN="$(command -v php)"
MARKER="# MineOS managed jobs"
CURRENT="$(crontab -l 2>/dev/null || true)"
CLEAN="$(printf '%s\n' "$CURRENT" | sed '/# MineOS managed jobs/,/# End MineOS managed jobs/d')"

{
    printf '%s\n' "$CLEAN"
    printf '%s\n' "$MARKER"
    printf '%s\n' "* * * * * cd $APP_PATH && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
    printf '%s\n' "* * * * * cd $APP_PATH && $PHP_BIN artisan queue:work --stop-when-empty --tries=3 --timeout=90 >> storage/logs/queue-cron.log 2>&1"
    printf '%s\n' "# End MineOS managed jobs"
} | awk 'NF || previous { print } { previous = NF }' | crontab -

crontab -l
'@

$remoteScript = $remoteScript.Replace("__APP_PATH__", $AppPath)
$remoteScript = $remoteScript.Replace("`r`n", "`n")
$encodedScript = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($remoteScript))
ssh -T -p $Port -i $IdentityFile "$UserName@$HostName" "printf '%s' '$encodedScript' | base64 -d | sh"

if ($LASTEXITCODE -ne 0) {
    throw "No se pudieron configurar los procesos programados."
}

Write-Host "Scheduler y cola de MineOS configurados."
