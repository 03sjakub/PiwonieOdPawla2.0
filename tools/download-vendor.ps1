$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$base = 'https://cdn.jsdelivr.net/npm'

$files = @(
    @('choices.js@11.2.4/public/assets/styles/choices.min.css', 'Public/vendor/choices/choices.min.css', 'A5360F4F5DA9DB5BCC5BF5C53673E4B91622AADBE3AC5727A605FF9A6B14DA0B'),
    @('choices.js@11.2.4/public/assets/scripts/choices.min.js', 'Public/vendor/choices/choices.min.js', 'CB6805ADDA4EAF3251FE5ADBDE5F2F62C80EA1C29B7999B158546A77D1E191D6'),
    @('toastify-js@1.12.0/src/toastify.css', 'Public/vendor/toastify/toastify.css', 'DD168487B6E8CA4141EC79F407DEACE9C18EE7DCBD50A06F968FB009E3C89FEC'),
    @('toastify-js@1.12.0/src/toastify.js', 'Public/vendor/toastify/toastify.js', '42DD6D2BFDD7153D1A702B2B45E468B7C85EEC7426BB1E72938397D9A5DB396E'),
    @('quill@2.0.3/dist/quill.snow.css', 'Public/vendor/quill/quill.snow.css', '1C7948CD13AA92FAC6390319BC1E5E461823DA171519D3A768DB56164F871636'),
    @('quill@2.0.3/dist/quill.js', 'Public/vendor/quill/quill.js', 'F6157C72AC9B3F51CDEAD426335688A027B12405D9D6A4DAADD38A676B2D7FF2'),
    @('nouislider@14.7.0/distribute/nouislider.min.css', 'Public/vendor/nouislider/nouislider.min.css', '2741CD9CA6669B5EDE185EC09D508B6CB125E9F1FA77FEDE00AD81AD22FFA336'),
    @('nouislider@14.7.0/distribute/nouislider.min.js', 'Public/vendor/nouislider/nouislider.min.js', 'C072B491A8BB43D6D8B0EAEC0F68679348AA86A36DE7E698FE10A18100CA0748'),
    @('libphonenumber-js@1.12.27/bundle/libphonenumber-max.js', 'Public/vendor/libphonenumber/libphonenumber-max.js', '4D5D9474104B84E7647FAE8D8BF973B381D0718C4268224E38D040E4303C729D')
)

foreach ($file in $files) {
    $target = Join-Path $root $file[1]
    $temp = "$target.download"
    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $target) | Out-Null
    Invoke-WebRequest -Uri "$base/$($file[0])" -OutFile $temp -UseBasicParsing
        $hash = (Get-FileHash -Algorithm SHA256 -Path $temp).Hash

        if ($hash -ne $file[2]) {
            Remove-Item -Force $temp
            throw "Hash mismatch for $($file[0]): expected $($file[2]), got $hash. File not saved."
        }

        Move-Item -Force $temp $target
        Write-Host "OK  $($file[1])"
    }

$oldToastifyCss = Join-Path $root 'Public/vendor/toastify/toastify.min.css'
if (Test-Path $oldToastifyCss) { Remove-Item -Force $oldToastifyCss }

$oldQuillJs = Join-Path $root 'Public/vendor/quill/quill.min.js'
if (Test-Path $oldQuillJs) { Remove-Item -Force $oldQuillJs }