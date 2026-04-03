# Run full visible test output for this project (Laravel UI + Python NLP/API).
# Do not remove test suites; they are part of the deliverable.

$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $root

Write-Host ""
Write-Host "========== Python: NLP + FastAPI (unittest, verbose) ==========" -ForegroundColor Cyan
python -m unittest discover -s tests -v
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host ""
Write-Host "========== Laravel: Feature + Unit (phpunit --testdox) ==========" -ForegroundColor Cyan
Set-Location (Join-Path $root "fake-news-laravel")
php vendor/bin/phpunit --testdox --colors=always
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host ""
Write-Host "All test runs completed successfully." -ForegroundColor Green
Set-Location $root
