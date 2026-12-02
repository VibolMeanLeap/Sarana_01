$ErrorActionPreference = 'Stop'

# Run this script from the Laravel project root.
$projectRoot = (Get-Location).Path
if (-not (Test-Path (Join-Path $projectRoot 'artisan'))) {
    throw "Run this script from the Laravel project root (the folder containing artisan). Current folder: $projectRoot"
}

$partialSource = Join-Path $PSScriptRoot 'resources/views/partials/telegram-support-widget.blade.php'
$cssSource = Join-Path $PSScriptRoot 'public/assets/css/telegram-support-widget.css'
$partialTarget = Join-Path $projectRoot 'resources/views/partials/telegram-support-widget.blade.php'
$cssTarget = Join-Path $projectRoot 'public/assets/css/telegram-support-widget.css'

foreach ($directory in @((Split-Path $partialTarget), (Split-Path $cssTarget))) {
    if (-not (Test-Path $directory)) {
        New-Item -ItemType Directory -Path $directory -Force | Out-Null
    }
}

if (-not (Test-Path -LiteralPath $partialTarget)) {
    Copy-Item -LiteralPath $partialSource -Destination $partialTarget
    Write-Host 'Installed missing Telegram widget Blade partial.' -ForegroundColor Green
} else {
    Write-Host 'Preserved existing Telegram widget Blade partial.' -ForegroundColor Cyan
}

if (-not (Test-Path -LiteralPath $cssTarget)) {
    Copy-Item -LiteralPath $cssSource -Destination $cssTarget
    Write-Host 'Installed missing Telegram widget stylesheet.' -ForegroundColor Green
} else {
    Write-Host 'Preserved existing Telegram widget stylesheet.' -ForegroundColor Cyan
}

function Add-WidgetToLayout([string]$RelativePath) {
    $path = Join-Path $projectRoot $RelativePath
    if (-not (Test-Path -LiteralPath $path)) {
        Write-Host "Skipped missing layout: $RelativePath" -ForegroundColor Yellow
        return
    }

    $content = [System.IO.File]::ReadAllText($path)
    $changed = $false

    $cssMarker = 'telegram-support-widget.css'
    if (-not $content.Contains($cssMarker)) {
        $headClose = [regex]::Match($content, '(?i)</head>')
        if (-not $headClose.Success) {
            throw "Could not find </head> in $RelativePath"
        }
        $link = '<link rel="stylesheet" href="{{ asset(''assets/css/telegram-support-widget.css'') }}">' + "`r`n    "
        $content = $content.Insert($headClose.Index, $link)
        $changed = $true
    }

    $includeMarker = "@include('partials.telegram-support-widget')"
    if (-not $content.Contains($includeMarker)) {
        $bodyClose = [regex]::Match($content, '(?i)</body>')
        if (-not $bodyClose.Success) {
            throw "Could not find </body> in $RelativePath"
        }
        $include = "    @include('partials.telegram-support-widget')`r`n"
        $content = $content.Insert($bodyClose.Index, $include)
        $changed = $true
    }

    if ($changed) {
        $utf8NoBom = New-Object System.Text.UTF8Encoding($false)
        [System.IO.File]::WriteAllText($path, $content, $utf8NoBom)
        Write-Host "Updated: $RelativePath" -ForegroundColor Green
    } else {
        Write-Host "Already integrated: $RelativePath" -ForegroundColor Cyan
    }
}

Add-WidgetToLayout 'resources/views/layout/web.blade.php'
Add-WidgetToLayout 'resources/views/website/component/master.blade.php'

Write-Host ''
Write-Host 'Telegram support widget files installed and storefront layouts integrated.' -ForegroundColor Green
Write-Host 'Next run: php artisan view:clear' -ForegroundColor Yellow
