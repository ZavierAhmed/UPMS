$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
$uat4Evidence = Join-Path $PSScriptRoot '../docs/uat4a-financial-acceptance/evidence/browser'
$uat4Renders = Join-Path $uat4Evidence 'renders'
New-Item -ItemType Directory -Force -Path $uat4Renders | Out-Null
$uat4Pages = @()
foreach ($uat4Pdf in (Get-ChildItem -LiteralPath $uat4Evidence -Filter '*.pdf' | Sort-Object Name)) {
    $uat4Prefix = Join-Path $uat4Renders $uat4Pdf.BaseName
    Get-ChildItem -LiteralPath $uat4Renders -Filter '*.png' | Where-Object { $_.BaseName -match ('^' + [regex]::Escape($uat4Pdf.BaseName) + '-[0-9]+$') } | ForEach-Object { Remove-Item -LiteralPath $_.FullName }
    & pdftoppm -scale-to 900 -png $uat4Pdf.FullName $uat4Prefix 2>$null
    $uat4Pages += Get-ChildItem -LiteralPath $uat4Renders -Filter '*.png' | Where-Object { $_.BaseName -match ('^' + [regex]::Escape($uat4Pdf.BaseName) + '-[0-9]+$') } | Sort-Object Name
}
for ($uat4Index = 0; $uat4Index -lt $uat4Pages.Count; $uat4Index += 4) {
    $uat4Sheet = New-Object System.Drawing.Bitmap 1800, 1900
    $uat4Graphics = [System.Drawing.Graphics]::FromImage($uat4Sheet)
    $uat4Graphics.Clear([System.Drawing.Color]::White)
    for ($uat4Cell = 0; $uat4Cell -lt 4 -and ($uat4Index + $uat4Cell) -lt $uat4Pages.Count; $uat4Cell++) {
        $uat4Page = $uat4Pages[$uat4Index + $uat4Cell]
        $uat4Image = [System.Drawing.Image]::FromFile($uat4Page.FullName)
        $uat4X = ($uat4Cell % 2) * 900
        $uat4Y = [math]::Floor($uat4Cell / 2) * 950
        $uat4Font = New-Object System.Drawing.Font 'Arial', 14
        $uat4Graphics.DrawString($uat4Page.Name, $uat4Font, [System.Drawing.Brushes]::Black, $uat4X, $uat4Y)
        $uat4Graphics.DrawImage($uat4Image, $uat4X, ($uat4Y + 30), $uat4Image.Width, $uat4Image.Height)
        $uat4Font.Dispose()
        $uat4Image.Dispose()
    }
    $uat4Sheet.Save((Join-Path $uat4Renders ('contact-' + ([int]($uat4Index / 4) + 1) + '.png')))
    $uat4Graphics.Dispose()
    $uat4Sheet.Dispose()
}
Write-Output ('Rendered ' + $uat4Pages.Count + ' PDF pages for visual inspection.')
