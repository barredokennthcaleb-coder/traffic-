#requires -Version 5.1
<#
.SYNOPSIS
Registers the Windows Scheduled Task for the application's own automatic
database backup ZIP generator.

.DESCRIPTION
The task runs `php spark backup:database --auto` once a day. The Spark command
checks the automatic schedule saved in Settings > Backup and only creates a
backup when that schedule is due (daily or weekly). This keeps the Windows task
simple while letting the administrator change the frequency from the web UI.

The task is registered DISABLED by default. Pass -Enable after the settings and
signing key have been verified and the owner has approved database access.

.PARAMETER Enable
Activates the task immediately after registering it.

.PARAMETER Time
Daily check time in 24-hour HH:mm format. Defaults to 03:00.

.PARAMETER PhpPath
Full path to php.exe. Auto-detected from PATH and common XAMPP locations.

.PARAMETER TaskName
Scheduled task name. The default starts with "Traffic System" so it sits next
to the older "Traffic Auto Backup" tasks.

.EXAMPLE
.\install-app-backup-task.ps1
Registers the task disabled.

.EXAMPLE
.\install-app-backup-task.ps1 -Enable
Registers and activates the task.
#>
[CmdletBinding()]
param(
    [switch]$Enable,
    [string]$Time = '03:00',
    [string]$PhpPath = '',
    [string]$TaskName = 'Traffic System - Automatic Database Backup'
)

$ErrorActionPreference = 'Stop'

$Root  = Split-Path -Parent $MyInvocation.MyCommand.Path
$Spark = Join-Path $Root 'spark'

if (-not (Test-Path -LiteralPath $Spark)) {
    throw "Missing Spark entry point: $Spark"
}

try {
    $At = [datetime]::ParseExact($Time, 'HH:mm', [System.Globalization.CultureInfo]::InvariantCulture)
}
catch {
    throw "Time must use 24-hour HH:mm format, for example 03:00 or 23:30."
}

if (-not $PhpPath) {
    $candidates = @()

    $phpCommand = Get-Command 'php.exe' -ErrorAction SilentlyContinue
    if ($phpCommand) {
        $candidates += $phpCommand.Source
    }

    $candidates += (Join-Path (Split-Path -Parent (Split-Path -Parent $Root)) 'php\php.exe')
    $candidates += 'C:\xampp\php\php.exe'
    $candidates += 'C:\php\php.exe'
    $candidates += 'C:\Program Files\PHP\php.exe'

    foreach ($candidate in $candidates) {
        if ($candidate -and (Test-Path -LiteralPath $candidate)) {
            $PhpPath = (Resolve-Path -LiteralPath $candidate).Path
            break
        }
    }
}

if (-not $PhpPath -or -not (Test-Path -LiteralPath $PhpPath)) {
    throw 'PHP CLI was not found. Pass -PhpPath "C:\xampp\php\php.exe" explicitly.'
}

$PhpPath = (Resolve-Path -LiteralPath $PhpPath).Path
$user    = "$env:USERDOMAIN\$env:USERNAME"

Write-Host "PHP:   $PhpPath"
Write-Host "Spark: $Spark"
Write-Host "User:  $user"

$arguments = '"{0}" backup:database --auto' -f $Spark
$action = New-ScheduledTaskAction -Execute $PhpPath -Argument $arguments -WorkingDirectory $Root
$trigger = New-ScheduledTaskTrigger -Daily -At $At
$settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -StartWhenAvailable `
    -ExecutionTimeLimit (New-TimeSpan -Hours 1) `
    -MultipleInstances IgnoreNew

try {
    $principal = New-ScheduledTaskPrincipal -UserId $user -LogonType S4U -RunLevel Limited
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings `
        -Principal $principal -Force `
        -Description 'Runs php spark backup:database --auto. The app decides whether the schedule saved in Settings > Backup is due.' | Out-Null
}
catch {
    Write-Warning "S4U registration failed ($($_.Exception.Message)); using the Interactive fallback."
    $principal = New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Limited
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings `
        -Principal $principal -Force `
        -Description 'Runs php spark backup:database --auto. The app decides whether the schedule saved in Settings > Backup is due.' | Out-Null
}

if ($Enable) {
    Enable-ScheduledTask -TaskName $TaskName | Out-Null
} else {
    Disable-ScheduledTask -TaskName $TaskName | Out-Null
}

$task = Get-ScheduledTask -TaskName $TaskName
Write-Host ''
Write-Host ("{0}: {1}" -f $TaskName, $task.State)
Write-Host "Daily check time: $($At.ToString('HH:mm'))"
Write-Host ''

if ($Enable) {
    Write-Host 'The task is active. In Settings > Backup, turn on automatic backups and save the schedule.'
} else {
    Write-Host 'The task is registered but disabled. Review Settings > Backup first, then run:'
    Write-Host '  .\install-app-backup-task.ps1 -Enable'
}
Write-Host ''
Write-Host 'Monitor it with:'
Write-Host ('  Get-ScheduledTask -TaskName "{0}" | Get-ScheduledTaskInfo' -f $TaskName)
