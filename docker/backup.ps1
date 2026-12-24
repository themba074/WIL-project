param(
    [Parameter(Mandatory = $true)]
    [string] $Destination
)

$ErrorActionPreference = 'Stop'
function Get-BackupSha256([string] $Path) {
    $sha = [System.Security.Cryptography.SHA256]::Create()
    $stream = [IO.File]::OpenRead($Path)
    try { return ([BitConverter]::ToString($sha.ComputeHash($stream))).Replace('-', '').ToLowerInvariant() }
    finally { $stream.Dispose(); $sha.Dispose() }
}
$repoRoot = Split-Path -Parent $PSScriptRoot
$destinationPath = [IO.Path]::GetFullPath($Destination)
if (Test-Path -LiteralPath $destinationPath) {
    throw 'Choose a new destination directory so an existing backup is not overwritten.'
}
New-Item -ItemType Directory -Path $destinationPath | Out-Null
$incompletePath = Join-Path $destinationPath 'INCOMPLETE'
Set-Content -LiteralPath $incompletePath -Value 'Backup is incomplete until this marker is removed and manifest.json is present.' -Encoding UTF8

Push-Location $repoRoot
try {
    $backupId = [guid]::NewGuid().ToString('N')
    $dbBackup = "/tmp/realhome-$backupId.sql"
    $imageBackup = "/tmp/realhome-$backupId.tar"
    try {
        $dumpCommand = 'umask 077; mysqldump --single-transaction --no-tablespaces -uroot -p"$MYSQL_ROOT_PASSWORD" realhome_db > ' + $dbBackup
        docker compose --env-file docker/.env exec -T db sh -c $dumpCommand
        if ($LASTEXITCODE -ne 0) { throw 'Database backup failed.' }
        docker compose --env-file docker/.env cp "db:$dbBackup" (Join-Path $destinationPath 'database.sql')
        if ($LASTEXITCODE -ne 0) { throw 'Database backup copy failed.' }
        docker compose --env-file docker/.env exec -T web sh -c "umask 077; tar -C /var/www/uploads -cf $imageBackup ."
        if ($LASTEXITCODE -ne 0) { throw 'Property image backup failed.' }
        docker compose --env-file docker/.env cp "web:$imageBackup" (Join-Path $destinationPath 'uploads.tar')
        if ($LASTEXITCODE -ne 0) { throw 'Property image backup copy failed.' }
        $files = @(
            foreach ($name in @('database.sql', 'uploads.tar')) {
                $path = Join-Path $destinationPath $name
                $file = Get-Item -LiteralPath $path
                if ($file.Length -eq 0) { throw "Backup file is empty: $name" }
                [ordered]@{
                    name = $name
                    bytes = $file.Length
                    sha256 = Get-BackupSha256 $path
                }
            }
        )
        $manifest = [ordered]@{
            format = 'realhome-backup-v1'
            created_utc = [DateTime]::UtcNow.ToString('o')
            consistency = 'Database and uploads captured sequentially; pause listing and upload changes during backup.'
            files = $files
        }
        $manifestTemp = Join-Path $destinationPath 'manifest.json.tmp'
        $manifest | ConvertTo-Json -Depth 4 | Set-Content -LiteralPath $manifestTemp -Encoding UTF8
        Move-Item -LiteralPath $manifestTemp -Destination (Join-Path $destinationPath 'manifest.json')
        Remove-Item -LiteralPath $incompletePath
        Write-Output "Backup completed at $destinationPath"
    } finally {
        docker compose --env-file docker/.env exec -T db rm -f $dbBackup
        docker compose --env-file docker/.env exec -T web rm -f $imageBackup
    }
} finally {
    Pop-Location
}
