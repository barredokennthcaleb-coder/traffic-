<#
.SYNOPSIS
    Safely replaces the Google OAuth client secret in .env and verifies it.

.DESCRIPTION
    Run this from the project root after copying or resetting the OAuth
    client secret in Google Cloud Console. The secret is entered as a secure
    prompt, written only to .env, and never printed.

    The verification calls Google's token endpoint with a dummy code. A valid
    client returns invalid_grant (the code is fake), which proves the client
    id/secret pair is accepted. An invalid secret returns invalid_client.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools\fix-google-oauth.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools\fix-google-oauth.ps1 `
        -ClientId 'new-id.apps.googleusercontent.com' `
        -RedirectUri 'http://localhost:8080/auth/google/callback'
#>
param(
    [string]$ClientId = '',
    [string]$RedirectUri = ''
)

$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$envPath     = Join-Path $projectRoot '.env'

if (-not (Test-Path -LiteralPath $envPath)) {
    throw "Could not find .env at $envPath"
}

$content = [System.IO.File]::ReadAllText($envPath)

function Get-EnvValue {
    param([string]$Text, [string]$Name)

    $match = [regex]::Match($Text, '(?m)^[ \t]*' + [regex]::Escape($Name) + '[ \t]*=[ \t]*(.+?)[ \t]*$')
    if (-not $match.Success) {
        return ''
    }

    return $match.Groups[1].Value.Trim().Trim("'").Trim('"')
}

function Set-EnvValue {
    param([string]$Text, [string]$Name, [string]$Value)

    $pattern = '(?m)^[ \t]*' + [regex]::Escape($Name) + '[ \t]*=[ \t]*.*$'
    $regex   = [regex]::new($pattern)
    $line    = "$Name = '$Value'"

    if ($regex.IsMatch($Text)) {
        return $regex.Replace($Text, $line)
    }

    return $Text.TrimEnd() + [Environment]::NewLine + $line + [Environment]::NewLine
}

if ($ClientId -eq '') {
    $ClientId = Get-EnvValue -Text $content -Name 'GOOGLE_CLIENT_ID'
}

if ($RedirectUri -eq '') {
    $RedirectUri = Get-EnvValue -Text $content -Name 'GOOGLE_REDIRECT_URI'
}

if ($ClientId -eq '') {
    throw 'GOOGLE_CLIENT_ID is empty in .env.'
}

if ($RedirectUri -eq '') {
    throw 'GOOGLE_REDIRECT_URI is empty in .env.'
}

Write-Host ''
Write-Host 'Google OAuth configuration' -ForegroundColor Cyan
Write-Host ("  Client ID    : {0}..." -f $ClientId.Substring(0, [Math]::Min(24, $ClientId.Length)))
Write-Host ("  Redirect URI : {0}" -f $RedirectUri)
Write-Host ''
Write-Host 'Open Google Cloud Console -> APIs & Services -> Credentials,'
Write-Host 'select the Web application client above, then copy or reset its secret.'
Write-Host ''

$secureSecret = Read-Host 'Paste the Google Client Secret' -AsSecureString
$bstr         = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureSecret)

try {
    $secret = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
}

$secret = $secret.Trim().Trim("'").Trim('"')

if ($secret -eq '') {
    throw 'No secret was entered. Nothing was changed.'
}

if ($secret -match '\s') {
    throw 'The secret contains whitespace. Copy it again without spaces.'
}

if ($secret.Contains("'")) {
    throw "The secret contains a single quote, which cannot be written safely to .env."
}

# Only update the client id / redirect uri when the caller explicitly passed
# new values, so a routine secret rotation keeps the current configuration.
if ($ClientId -ne (Get-EnvValue -Text $content -Name 'GOOGLE_CLIENT_ID')) {
    $content = Set-EnvValue -Text $content -Name 'GOOGLE_CLIENT_ID' -Value $ClientId
}

if ($RedirectUri -ne (Get-EnvValue -Text $content -Name 'GOOGLE_REDIRECT_URI')) {
    $content = Set-EnvValue -Text $content -Name 'GOOGLE_REDIRECT_URI' -Value $RedirectUri
}

$content = Set-EnvValue -Text $content -Name 'GOOGLE_CLIENT_SECRET' -Value $secret
$content = Set-EnvValue -Text $content -Name 'GOOGLE_LOGIN_ENABLED' -Value 'true'

[System.IO.File]::WriteAllText($envPath, $content, (New-Object System.Text.UTF8Encoding($false)))

Write-Host ''
Write-Host 'Secret saved to .env. Verifying with Google...' -ForegroundColor Cyan

$body = @{
    client_id     = $ClientId
    client_secret = $secret
    redirect_uri  = $RedirectUri
    grant_type    = 'authorization_code'
    code          = 'setup-verification-not-a-real-code'
}

try {
    Invoke-RestMethod -Method Post `
        -Uri 'https://oauth2.googleapis.com/token' `
        -Body $body `
        -ContentType 'application/x-www-form-urlencoded' | Out-Null

    # A real code is required, so this should not succeed.
    Write-Host 'Unexpected response from Google.' -ForegroundColor Yellow
} catch {
    $response = $_.Exception.Response

    if ($null -eq $response) {
        Write-Host 'Could not reach Google. Check the internet connection.' -ForegroundColor Red
        exit 1
    }

    $reader = New-Object System.IO.StreamReader($response.GetResponseStream())
    $raw    = $reader.ReadToEnd()
    $reader.Dispose()

    $json = $null
    try { $json = $raw | ConvertFrom-Json } catch { }

    $errorCode = if ($json -and $json.error) { [string]$json.error } else { 'unknown_error' }

    if ($errorCode -eq 'invalid_grant') {
        Write-Host ''
        Write-Host 'SUCCESS: Google accepted the Client ID and Client Secret.' -ForegroundColor Green
        Write-Host 'Restart the PHP server, then try Continue with Google.' -ForegroundColor Green
        exit 0
    }

    if ($errorCode -eq 'invalid_client') {
        Write-Host ''
        Write-Host 'FAILED: Google still reports invalid_client.' -ForegroundColor Red
        Write-Host 'Make sure the secret belongs to the same Web application client id,' -ForegroundColor Yellow
        Write-Host 'and that the client was not deleted. Reset the secret and run this again.' -ForegroundColor Yellow
        exit 1
    }

    Write-Host ''
    Write-Host ("FAILED: Google returned {0}." -f $errorCode) -ForegroundColor Red
    Write-Host 'Check the Client ID, secret, and redirect URI in Google Cloud Console.' -ForegroundColor Yellow
    exit 1
}
