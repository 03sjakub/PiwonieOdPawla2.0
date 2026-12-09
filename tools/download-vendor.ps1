$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$base = 'https://cdn.jsdelivr.net/npm'

$files = @(
    @('choices.js@11.2.4/public/assets/styles/choices.min.css', 'Public/vendor/choices/choices.min.css'),
    @('choices.js@11.2.4/public/assets/scripts/choices.min.js', 'Public/vendor/choices/choices.min.js'),
    @('toastify-js@1.12.0/src/toastify.min.css', 'Public/vendor/toastify/toastify.min.css'),
    @('toastify-js@1.12.0/src/toastify.js', 'Public/vendor/toastify/toastify.js'),
    @('quill@1.3.7/dist/quill.snow.css', 'Public/vendor/quill/quill.snow.css'),
    @('quill@1.3.7/dist/quill.min.js', 'Public/vendor/quill/quill.min.js'),
    @('nouislider@14.7.0/distribute/nouislider.min.css', 'Public/vendor/nouislider/nouislider.min.css'),
    @('nouislider@14.7.0/distribute/nouislider.min.js', 'Public/vendor/nouislider/nouislider.min.js'),
    @('libphonenumber-js@1.12.27/bundle/libphonenumber-max.js', 'Public/vendor/libphonenumber/libphonenumber-max.js')
)

foreach ($file in $files) {
    $target = Join-Path $root $file[1]
    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $target) | Out-Null
    Invoke-WebRequest -Uri "$base/$($file[0])" -OutFile $target -UseBasicParsing
    Write-Host "OK  $($file[1])"
}