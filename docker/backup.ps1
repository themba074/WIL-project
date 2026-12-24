param(
    [Parameter(Mandatory = $true)]
    [string] $Destination
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$destinationPath = [IO.Path]::GetFullPath($Destination)
if (Test-Path -LiteralPath $destinationPath) {
    throw 'Choose a new destination directory so an existing backup is not overwritten.'
}
New-Item -ItemType Directory -Path $destinationPath | Out-Null

Push-Location $repoRoot
try {
    $backupId = [guid]::NewGuid().ToString('N')
    $dbBackup = "/tmp/realhome-$backupId.sql"
    $imageBackup = "/tmp/realhome-$backupId.tar"
    try {
        $dumpCommand = 'mysqldump --single-transaction --no-tablespaces -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db > ' + $dbBackup
        docker compose --env-file docker/.env exec -T db sh -c $dumpCommand
        if ($LASTEXITCODE -ne 0) { throw 'Database backup failed.' }
        docker compose --env-file docker/.env cp "db:$dbBackup" (Join-Path $destinationPath 'database.sql')
        if ($LASTEXITCODE -ne 0) { throw 'Database backup copy failed.' }
        docker compose --env-file docker/.env exec -T web tar -C /var/www/uploads -cf $imageBackup .
        if ($LASTEXITCODE -ne 0) { throw 'Property image backup failed.' }
        docker compose --env-file docker/.env cp "web:$imageBackup" (Join-Path $destinationPath 'uploads.tar')
        if ($LASTEXITCODE -ne 0) { throw 'Property image backup copy failed.' }
        Write-Output "Backup written to $destinationPath"
    } finally {
        docker compose --env-file docker/.env exec -T db rm -f $dbBackup
        docker compose --env-file docker/.env exec -T web rm -f $imageBackup
    }
} finally {
    Pop-Location
}
