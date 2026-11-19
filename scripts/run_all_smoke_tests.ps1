$ErrorActionPreference = 'Continue'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$tests = @(
    @{ Name = 'End-to-end workflow'; Path = (Join-Path $PSScriptRoot 'smoke_test.ps1') }
)

$results = @()

foreach ($test in $tests) {
    Write-Output ('RUNNING=' + $test.Name)

    if (-not (Test-Path $test.Path)) {
        $results += [PSCustomObject]@{
            Name = $test.Name
            Status = 'FAIL'
            ExitCode = 1
            Note = 'Script file not found'
        }
        continue
    }

    $output = & powershell -ExecutionPolicy Bypass -File $test.Path 2>&1
    $exitCode = $LASTEXITCODE

    foreach ($line in $output) {
        Write-Output ('  ' + $line)
    }

    $results += [PSCustomObject]@{
        Name = $test.Name
        Status = $(if ($exitCode -eq 0) { 'PASS' } else { 'FAIL' })
        ExitCode = $exitCode
        Note = ''
    }
}

Write-Output ''
Write-Output 'SMOKE_TEST_SUMMARY'
foreach ($r in $results) {
    Write-Output ('- ' + $r.Name + ': ' + $r.Status + ' (ExitCode=' + $r.ExitCode + ')')
}

$failed = $results | Where-Object { $_.Status -eq 'FAIL' }
if ($failed.Count -gt 0) {
    Write-Output 'FINAL_STATUS=FAIL'
    exit 1
}

Write-Output 'FINAL_STATUS=PASS'
exit 0
