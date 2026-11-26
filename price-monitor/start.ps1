param(
    [ValidateSet('Serve', 'Init', 'Import', 'Refresh', 'Register', 'Check')][string] $Action = 'Serve',
    [string] $Csv,
    [string] $MapFile,
    [ValidateRange(1, 65535)][int] $Port = 8080
)
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
[Console]::OutputEncoding = [Text.UTF8Encoding]::new($false)
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$packageName = 'php-8.4.28-nts-Win32-vs17-x64.zip'
$digest = 'c1f9280588b7b6ad7b518969022f0b0175f106fab9d0639ad0e4ce7cd47ac1ed'
$cache = Join-Path $env:LOCALAPPDATA 'MireaPriceMonitor\runtime'
$runtimeDir = Join-Path $cache 'php-8.4.28'
$phpExe = Join-Path $runtimeDir 'php.exe'
$ready = Join-Path $runtimeDir '.ready'
function Get-ArchiveDigest([string] $Path) {
    $stream = [IO.File]::OpenRead($Path)
    $algorithm = [Security.Cryptography.SHA256]::Create()
    try { return [BitConverter]::ToString($algorithm.ComputeHash($stream)).Replace('-', '') }
    finally { $algorithm.Dispose(); $stream.Dispose() }
}
if (-not (Test-Path -LiteralPath $ready) -or -not (Test-Path -LiteralPath $phpExe)) {
    New-Item -Path $cache -ItemType Directory -Force | Out-Null
    $archive = Join-Path $cache $packageName
    if (-not (Test-Path -LiteralPath $archive) -or (Get-ArchiveDigest $archive) -ne $digest) {
        $download = "https://downloads.php.net/~windows/releases/$packageName"
        try { Invoke-WebRequest -UseBasicParsing $download -OutFile $archive }
        catch { Invoke-WebRequest -UseBasicParsing "https://downloads.php.net/~windows/releases/archives/$packageName" -OutFile $archive }
    }
    if ((Get-ArchiveDigest $archive) -ne $digest) { throw 'PHP archive checksum mismatch.' }
    New-Item -Path $runtimeDir -ItemType Directory -Force | Out-Null
    & tar.exe -xf $archive -C $runtimeDir
    if ($LASTEXITCODE -ne 0) { throw 'Could not unpack the PHP runtime.' }
    Set-Content -LiteralPath $ready -Value $digest -Encoding ASCII
}
$phpOptions = @('-n', '-d', "extension_dir=$runtimeDir\ext", '-d', 'extension=pdo_sqlite', '-d', 'extension=curl')
$console = Join-Path $PSScriptRoot 'bin\console.php'
if ($Action -eq 'Check') {
    & $phpExe @phpOptions (Join-Path $PSScriptRoot 'tests\check.php')
    exit $LASTEXITCODE
}
& $phpExe @phpOptions $console init
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
if ($Action -eq 'Import') {
    if (-not $Csv) { throw 'Provide the file path with -Csv.' }
    & $phpExe @phpOptions $console import $Csv
    exit $LASTEXITCODE
}
if ($Action -eq 'Refresh') {
    & $phpExe @phpOptions $console refresh
    exit $LASTEXITCODE
}
if ($Action -eq 'Register') {
    if (-not $MapFile) { throw 'Provide the mapping file with -MapFile.' }
    & $phpExe @phpOptions $console register $MapFile
    exit $LASTEXITCODE
}
if ($Action -eq 'Serve') {
    Write-Host "http://127.0.0.1:$Port/"
    & $phpExe @phpOptions -S "127.0.0.1:$Port" -t (Join-Path $PSScriptRoot 'public')
    exit $LASTEXITCODE
}
