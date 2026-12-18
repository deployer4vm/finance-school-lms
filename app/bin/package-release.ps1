param(
    [Parameter(Mandatory)]
    [string] $Output
)

$ErrorActionPreference = 'Stop'
$project = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../..')).Path
$outputFile = $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($Output)
if ((Test-Path -LiteralPath $outputFile) -or !$outputFile.EndsWith('.tar.gz', [StringComparison]::OrdinalIgnoreCase)) {
    throw 'Choose a new .tar.gz output path.'
}
if (!(Test-Path -LiteralPath (Join-Path $project 'app/public/build/manifest.json') -PathType Leaf)) {
    throw 'Build the frontend with Node 22 before packaging.'
}

$lock = Get-Content -LiteralPath (Join-Path $project 'app/package-lock.json') -Raw | ConvertFrom-Json -AsHashtable
$editorPath = Join-Path $project 'app/public/build/tinymce/tinymce'
foreach ($asset in 'package.json', 'tinymce.min.js', 'license.md', 'plugins/media/plugin.min.js') {
    if (!(Test-Path -LiteralPath (Join-Path $editorPath $asset) -PathType Leaf)) {
        throw "Missing TinyMCE build file: $asset. Rebuild before packaging."
    }
}
$editor = Get-Content -LiteralPath (Join-Path $editorPath 'package.json') -Raw | ConvertFrom-Json
if (!$editor.version -or $editor.version -ne $lock.packages['node_modules/tinymce'].version) {
    throw 'The built TinyMCE version differs from the lockfile. Rebuild before packaging.'
}

$roots = @(
    'app/app', 'app/config', 'app/database/factories', 'app/database/migrations', 'app/database/seeders',
    'app/lang', 'app/public/assets', 'app/public/build', 'app/resources', 'app/routes',
    'app/synapps/config', 'app/synapps/modules', 'app/synapps/resources',
    'base/src', 'base/database', 'base/lang', 'base/resources', 'base/stubs', 'base/bin'
)
$files = @(
    'README.md', 'docs/06-roadmap-dan-delivery.md', 'app/artisan', 'app/composer.json', 'app/composer.lock',
    'app/.env.example', 'app/package.json', 'app/package-lock.json', 'app/vite.config.js', 'app/bootstrap/app.php', 'app/bootstrap/providers.php', 'app/bootstrap/cache/.gitignore',
    'app/public/index.php', 'app/public/.htaccess', 'app/public/robots.txt', 'app/public/livewire-reload.css',
    'app/public/favicon.ico', 'app/public/favicon.svg', 'app/public/apple-touch-icon.png',
    'app/storage/app/.gitignore', 'app/storage/app/private/.gitignore', 'app/storage/app/public/.gitignore',
    'app/storage/framework/cache/.gitignore', 'app/storage/framework/cache/data/.gitignore',
    'app/storage/framework/sessions/.gitignore', 'app/storage/framework/views/.gitignore', 'app/storage/logs/.gitignore',
    'base/composer.json', 'base/config.json'
)

foreach ($name in 'synapps-auth', 'synapps-fallback', 'synmod-cms', 'synmod-fm') {
    $path = "module/$name"
    foreach ($dir in 'src', 'database', 'resources', 'routes', 'lang', 'config') {
        if (Test-Path -LiteralPath (Join-Path $project "$path/$dir") -PathType Container) {
            $roots += "$path/$dir"
        }
    }
    $files += "$path/composer.json", "$path/module.json"
}

foreach ($dir in $roots) {
    $path = Join-Path $project $dir
    if (!(Test-Path -LiteralPath $path -PathType Container)) {
        throw "Missing release directory: $dir"
    }

    $files += Get-ChildItem -LiteralPath $path -Recurse -File -Force |
        Where-Object { !$_.Attributes.HasFlag([IO.FileAttributes]::ReparsePoint) } |
        ForEach-Object { [IO.Path]::GetRelativePath($project, $_.FullName).Replace('\', '/') } |
        Where-Object {
            $_ -notmatch '(^|/)(?:\.env[^/]*|\.git|\.DS_Store|\.codex|node_modules|vendor|compiled|storage)(/|$)' -and
            $_ -notmatch '(?:\.dev\.json|\.sqlite(?:3|-wal|-shm)?|\.log|\.pem|\.key|\.p12|\.pfx)$'
        }
}

$files = $files | Sort-Object -Unique
foreach ($file in $files) {
    $resolvedFile = Join-Path $project $file
    if (!(Test-Path -LiteralPath $resolvedFile -PathType Leaf)) {
        throw "Missing release file: $file"
    }
    if ((Get-Item -LiteralPath $resolvedFile -Force).Attributes.HasFlag([IO.FileAttributes]::ReparsePoint)) {
        throw "A release file must be a regular file: $file"
    }
}

$manifest = [IO.Path]::GetTempFileName()
try {
    [IO.File]::WriteAllLines($manifest, [string[]] $files, [Text.UTF8Encoding]::new($false))
    & tar -czf $outputFile -C $project -T $manifest
    if ($LASTEXITCODE -ne 0) {
        throw 'Archive creation failed.'
    }
    $archived = @(& tar -tzf $outputFile | Sort-Object -Unique)
    if ($LASTEXITCODE -ne 0 -or (Compare-Object $files $archived)) {
        throw 'Archive contents differ from the source manifest.'
    }

    Get-FileHash -LiteralPath $outputFile -Algorithm SHA256
} finally {
    Remove-Item -LiteralPath $manifest
}
