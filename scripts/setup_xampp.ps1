Param(
    [string]$ProjectPath = 'C:\xampp\htdocs\com-erp'
)

Write-Host 'COM-ERP XAMPP setup helper'
Write-Host '1) Copy this project to C:\xampp\htdocs\com-erp'
Write-Host '2) Start Apache and MySQL in XAMPP Control Panel'
Write-Host '3) Import database/schema.sql and database/seed.sql in phpMyAdmin'
Write-Host '4) Open http://localhost/com-erp/public'

if (Test-Path $ProjectPath) {
    Write-Host "Project found at $ProjectPath"
} else {
    Write-Host "Project not found at $ProjectPath"
}
