Add-Type -AssemblyName System.Net.HttpListener
$h = New-Object System.Net.HttpListener
$h.Prefixes.Add("http://localhost:8000/")
$h.Start()
Write-Host "Server listening on http://localhost:8000/"
while ($true) {
    $ctx = $h.GetContext()
    $req = $ctx.Request
    $relPath = $req.Url.AbsolutePath.TrimStart('/')
    if ($relPath -eq '') { $relPath = 'breakout.html' }
    $path = Join-Path "d:\Breakout Game" $relPath
    if (Test-Path $path -PathType Container) {
        $path = Join-Path $path 'index.html'
    }
    if (-not (Test-Path $path -PathType Leaf)) {
        $ctx.Response.StatusCode = 404
        $writer = New-Object System.IO.StreamWriter($ctx.Response.OutputStream)
        $writer.Write("Not Found")
        $writer.Flush()
        $ctx.Response.Close()
        continue
    }
    $bytes = [System.IO.File]::ReadAllBytes($path)
    $contentType = "text/html"
    switch ([System.IO.Path]::GetExtension($path).ToLower()) {
        ".html" { $contentType = "text/html" }
        ".htm" { $contentType = "text/html" }
        ".css" { $contentType = "text/css" }
        ".js" { $contentType = "application/javascript" }
        ".png" { $contentType = "image/png" }
        ".gif" { $contentType = "image/gif" }
        ".jpg" { $contentType = "image/jpeg" }
        ".jpeg" { $contentType = "image/jpeg" }
        ".avif" { $contentType = "image/avif" }
    }
    $ctx.Response.ContentType = $contentType
    $ctx.Response.OutputStream.Write($bytes, 0, $bytes.Length)
    $ctx.Response.Close()
}