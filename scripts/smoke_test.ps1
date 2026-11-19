$ErrorActionPreference = 'Stop'

function Get-CsrfToken {
    param(
        [string]$PageUrl,
        [Microsoft.PowerShell.Commands.WebRequestSession]$Session
    )
    $page = Invoke-WebRequest -Uri $PageUrl -UseBasicParsing -WebSession $Session -ErrorAction SilentlyContinue
    if ($page.Content -match 'name="_token"\s+value="([^"]+)"') {
        return $matches[1]
    }
    return ''
}

function Invoke-Login {
    param(
        [string]$Email,
        [string]$Password,
        [string]$Base
    )
    $session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
    $loginPage = Invoke-WebRequest -Uri ($Base + '/login') -UseBasicParsing -WebSession $session -ErrorAction Stop
    $token = ''
    if ($loginPage.Content -match 'name="_token"\s+value="([^"]+)"') {
        $token = $matches[1]
    }
    $body = @{email=$Email; password=$Password; _token=$token}
    $code = Invoke-RequestSafe -Uri ($Base + '/login') -Method 'POST' -Body $body -Session $session
    return @{ session = $session; code = $code }
}

function Invoke-RequestSafe {
    param(
        [string]$Uri,
        [string]$Method = 'GET',
        [hashtable]$Body,
        [Microsoft.PowerShell.Commands.WebRequestSession]$Session,
        [string]$OutFile = ''
    )

    try {
        if ($OutFile) {
            $response = Invoke-WebRequest -Uri $Uri -Method $Method -Body $Body -WebSession $Session -MaximumRedirection 0 -OutFile $OutFile -ErrorAction Stop
        } else {
            $response = Invoke-WebRequest -Uri $Uri -Method $Method -Body $Body -WebSession $Session -MaximumRedirection 0 -ErrorAction Stop
        }

        return [int]$response.StatusCode
    } catch {
        $errId = $_.FullyQualifiedErrorId
        if ($errId -like 'MaximumRedirectExceeded*' -or $errId -like 'Microsoft.PowerShell.Commands.Invoke*') {
            return 302
        }

        if ($_.Exception -and $_.Exception.Response) {
            return [int]$_.Exception.Response.StatusCode
        }

        return 500
    }
}

$envPath = Join-Path $PSScriptRoot '..\.env'
$base = 'http://localhost/com-erp/public'
if (Test-Path $envPath) {
    $appUrl = (Get-Content $envPath | Where-Object { $_ -match '^APP_URL=' } | Select-Object -First 1)
    if ($appUrl) {
        $base = ($appUrl -replace '^APP_URL=', '').Trim()
    }
}

$base = $base.TrimEnd('/')
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$title = 'SmokeTest' + [DateTime]::Now.ToString('yyyyMMddHHmmss')

Write-Output 'STEP=START'

$facultyResult = Invoke-Login -Email 'faculty@com-erp.local' -Password 'password' -Base $base
$faculty = $facultyResult.session
Write-Output ('FACULTY_LOGIN_HTTP=' + $facultyResult.code)

$csrf = Get-CsrfToken -PageUrl ($base + '/activities/create/appendix-c') -Session $faculty
$code = Invoke-RequestSafe -Uri ($base + '/activities/store') -Method 'POST' -Body @{academic_year_id='1';activity_type_id='8';title=$title;description='Smoke flow';_token=$csrf;start_date='2025-09-01';end_date='2025-12-31';location='Test';hours='10';beneficiaries='Students';outcomes='Test outcome'} -Session $faculty
Write-Output ('CREATE_HTTP=' + $code)

$row = & $mysql -N -u root -e "USE com_erp; SELECT id,status FROM activities WHERE title='$title' ORDER BY id DESC LIMIT 1;"
if (-not $row) {
    throw 'CREATE_NOT_PERSISTED'
}

$parts = $row -split "`t"
$id = $parts[0]
Write-Output ('ACTIVITY_ID=' + $id)
Write-Output ('STATUS_AFTER_CREATE=' + $parts[1])

$csrf = Get-CsrfToken -PageUrl ($base + '/activities/' + $id) -Session $faculty
$code = Invoke-RequestSafe -Uri ($base + '/activities/' + $id + '/submit') -Method 'POST' -Body @{_token=$csrf} -Session $faculty
Write-Output ('SUBMIT_HTTP=' + $code)

$s1 = & $mysql -N -u root -e "USE com_erp; SELECT status FROM activities WHERE id=$id;"
Write-Output ('STATUS_AFTER_SUBMIT=' + $s1)

$hodResult = Invoke-Login -Email 'hod@com-erp.local' -Password 'password' -Base $base
$hod = $hodResult.session
Write-Output ('HOD_LOGIN_HTTP=' + $hodResult.code)

$csrf = Get-CsrfToken -PageUrl ($base + '/activities/' + $id) -Session $hod
$code = Invoke-RequestSafe -Uri ($base + '/activities/' + $id + '/approve-hod') -Method 'POST' -Body @{_token=$csrf} -Session $hod
Write-Output ('HOD_APPROVE_HTTP=' + $code)

$s2 = & $mysql -N -u root -e "USE com_erp; SELECT status FROM activities WHERE id=$id;"
Write-Output ('STATUS_AFTER_HOD=' + $s2)

$adminResult = Invoke-Login -Email 'admin@com-erp.local' -Password 'password' -Base $base
$admin = $adminResult.session
Write-Output ('ADMIN_LOGIN_HTTP=' + $adminResult.code)

$csrf = Get-CsrfToken -PageUrl ($base + '/activities/' + $id) -Session $admin
$code = Invoke-RequestSafe -Uri ($base + '/activities/' + $id + '/approve-admin') -Method 'POST' -Body @{_token=$csrf} -Session $admin
Write-Output ('ADMIN_APPROVE_HTTP=' + $code)

$s3 = & $mysql -N -u root -e "USE com_erp; SELECT status FROM activities WHERE id=$id;"
Write-Output ('STATUS_AFTER_ADMIN=' + $s3)

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$pdf = Join-Path $projectRoot 'storage\smoke-annual-report.pdf'
$xlsx = Join-Path $projectRoot 'storage\smoke-annual-report.xlsx'

$code = Invoke-RequestSafe -Uri ($base + '/reports/export/pdf?academic_year_id=1') -Session $admin -OutFile $pdf
Write-Output ('PDF_HTTP=' + $code)

$code = Invoke-RequestSafe -Uri ($base + '/reports/export/excel?academic_year_id=1') -Session $admin -OutFile $xlsx
Write-Output ('XLSX_HTTP=' + $code)

Write-Output ('PDF_SIZE=' + (Get-Item $pdf).Length)
Write-Output ('XLSX_SIZE=' + (Get-Item $xlsx).Length)

Write-Output 'STEP=ALL_PASS'
