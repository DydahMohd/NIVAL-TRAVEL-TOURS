[CmdletBinding()]
param(
    [string]$ConfigPath = (Join-Path $PSScriptRoot 'config.local.php'),
    [string]$PhpPath = 'C:\xampp\php\php.exe'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $ConfigPath -PathType Leaf)) {
    throw "Local configuration file not found: $ConfigPath"
}
if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw "PHP CLI not found: $PhpPath"
}

$resolvedConfigPath = (Resolve-Path -LiteralPath $ConfigPath).Path
$configText = [System.IO.File]::ReadAllText($resolvedConfigPath)
$pattern = '(?m)^([ \t]*''admin_password_hash''[ \t]*=>[ \t]*)''([^'']*)''([ \t]*,?[ \t]*\r?)$'
$configMatches = [regex]::Matches($configText, $pattern)

if ($configMatches.Count -ne 1) {
    throw 'Expected exactly one admin_password_hash setting; no configuration was changed.'
}
if (-not [string]::IsNullOrWhiteSpace($configMatches[0].Groups[2].Value)) {
    throw 'An admin password is already configured. This setup script only handles first-time setup.'
}

$firstPassword = $null
$confirmation = $null
$firstPointer = [IntPtr]::Zero
$confirmationPointer = [IntPtr]::Zero
$plainPassword = $null
$confirmationText = $null
$temporaryPath = $null
$backupPath = $null
$passwordHash = $null
$updatedConfig = $null
$hashOutput = $null

try {
    $firstPassword = Read-Host 'Choose an admin password (minimum 14 characters)' -AsSecureString
    if ($firstPassword.Length -lt 14) {
        throw 'Choose a password with at least 14 characters.'
    }

    $confirmation = Read-Host 'Enter the same password again' -AsSecureString
    if ($confirmation.Length -ne $firstPassword.Length) {
        throw 'The passwords did not match.'
    }

    $firstPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($firstPassword)
    $confirmationPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirmation)
    $plainPassword = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($firstPointer)
    $confirmationText = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmationPointer)

    if ($plainPassword -cne $confirmationText) {
        throw 'The passwords did not match.'
    }

    $hashOutput = $plainPassword | & $PhpPath -r '$value = rtrim(stream_get_contents(STDIN), chr(13).chr(10)); echo password_hash($value, PASSWORD_DEFAULT), PHP_EOL;'
    if ($LASTEXITCODE -ne 0) {
        throw 'PHP could not generate the password hash.'
    }

    $passwordHash = ([string]$hashOutput).Trim()
    if ([string]::IsNullOrWhiteSpace($passwordHash) -or $passwordHash -notmatch '^\$') {
        throw 'PHP returned an invalid password hash.'
    }

    $setting = $configMatches[0]
    $replacement = $setting.Groups[1].Value + "'" + $passwordHash + "'" + $setting.Groups[3].Value
    $updatedConfig = $configText.Substring(0, $setting.Index) +
        $replacement +
        $configText.Substring($setting.Index + $setting.Length)

    $temporaryDirectory = [System.IO.Path]::GetTempPath()
    if ([System.IO.Path]::GetPathRoot($temporaryDirectory) -ne [System.IO.Path]::GetPathRoot($resolvedConfigPath)) {
        throw 'The Windows temp folder and config file must be on the same drive for a safe update.'
    }

    $temporaryName = 'nival-admin-' + [guid]::NewGuid().ToString('N')
    $temporaryPath = Join-Path $temporaryDirectory ($temporaryName + '.tmp')
    $backupPath = Join-Path $temporaryDirectory ($temporaryName + '.bak')
    $utf8WithoutBom = New-Object System.Text.UTF8Encoding -ArgumentList $false
    [System.IO.File]::WriteAllText($temporaryPath, $updatedConfig, $utf8WithoutBom)
    [System.IO.File]::Replace($temporaryPath, $resolvedConfigPath, $backupPath)
    $temporaryPath = $null
    Remove-Item -LiteralPath $backupPath -Force
    $backupPath = $null

    Write-Host 'Admin password configured locally. Reload admin.php and sign in with the password you chose.'
    Write-Host 'Do not share your password or the configuration file.'
} finally {
    if ($firstPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($firstPointer)
    }
    if ($confirmationPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmationPointer)
    }
    if ($firstPassword) {
        $firstPassword.Dispose()
    }
    if ($confirmation) {
        $confirmation.Dispose()
    }
    if ($temporaryPath -and (Test-Path -LiteralPath $temporaryPath)) {
        Remove-Item -LiteralPath $temporaryPath -Force
    }
    if ($backupPath -and (Test-Path -LiteralPath $backupPath)) {
        Remove-Item -LiteralPath $backupPath -Force
    }
    $plainPassword = $null
    $confirmationText = $null
    $passwordHash = $null
    $updatedConfig = $null
    $configText = $null
    $hashOutput = $null
}
