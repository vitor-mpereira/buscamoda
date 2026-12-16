$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$path = Join-Path $root '.env'
if (Test-Path -LiteralPath $path) {
    throw 'O arquivo .env ja existe. Nenhum valor foi alterado.'
}
$content = [IO.File]::ReadAllText((Join-Path $root '.env.example'))
$rng = [Security.Cryptography.RandomNumberGenerator]::Create()
try {
    foreach ($key in 'DB_PASSWORD', 'POSTGRES_PASSWORD') {
        $bytes = New-Object byte[] 32
        $rng.GetBytes($bytes)
        $value = [BitConverter]::ToString($bytes).Replace('-', '')
        $content = $content -replace "(?m)^$key=(?=\r?$)", "$key=$value"
    }
    $stream = [IO.File]::Open($path, [IO.FileMode]::CreateNew)
    try {
        $data = [Text.Encoding]::UTF8.GetBytes($content)
        $stream.Write($data, 0, $data.Length)
    } finally {
        $stream.Dispose()
    }
} finally {
    $rng.Dispose()
}
