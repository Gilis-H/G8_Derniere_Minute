$ErrorActionPreference = 'Stop'
$public = (Resolve-Path "$PSScriptRoot/../../../app/public").Path.Replace('\','/')
$runtime = (New-Item -ItemType Directory -Path (Join-Path $env:TEMP ("atelier-"+[guid]::NewGuid()))).FullName.Replace('\','/')
$config = (Get-Content "$PSScriptRoot/apache.conf" -Raw).Replace('__PUBLIC__',$public).Replace('__TEMP__',$runtime)
[IO.File]::WriteAllText("$runtime/apache.conf",$config)
$httpd = 'C:/xampp/apache/bin/httpd.exe'
& $httpd -t -d "$runtime" -f apache.conf
if ($LASTEXITCODE) {throw "Configuration incorrecte. Voir $runtime/error.log"}
try {
    Write-Host "Choisis un mot de passe temporaire pour atelier. Ne reutilise pas ton mot de passe AD."
    & C:/xampp/apache/bin/htpasswd.exe -cB "$runtime/users" atelier
    if ($LASTEXITCODE) {throw 'Creation du compte impossible'}
    Write-Host "Choisis un autre mot de passe temporaire pour responsable."
    & C:/xampp/apache/bin/htpasswd.exe -B "$runtime/users" responsable
    if ($LASTEXITCODE) {throw 'Creation du compte responsable impossible'}
    Write-Host "http://127.0.0.1:8081/preparation.php - atelier"
    Write-Host "http://127.0.0.1:8081/responsable.php - responsable (fenetre privee)"
    Write-Host "Base reelle, premier employe de chaque role par id_employe. Ctrl+C pour quitter."
    Write-Host "Journal dans $runtime/error.log"
    & $httpd -d "$runtime" -f apache.conf
} finally {
    Remove-Item -LiteralPath "$runtime/users" -ErrorAction SilentlyContinue
}

