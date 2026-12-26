[CmdletBinding()]
param([switch]$After)
$ErrorActionPreference='Stop'
$taskRepo=(Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$taskFixture=Get-Content -LiteralPath (Join-Path $taskRepo 'tmp/php-runtime/uat6-current.json') -Raw|ConvertFrom-Json
$taskEngine=Get-Content -LiteralPath (Join-Path $taskRepo 'tmp/php-runtime/php2-engine.json') -Raw|ConvertFrom-Json
Add-Type -AssemblyName System.Security.Cryptography.ProtectedData
$taskEntropy=[Text.Encoding]::UTF8.GetBytes('Unique Plastic Industry UPMS UAT6 staging backup v1')
$taskKey=[Security.Cryptography.ProtectedData]::Unprotect([IO.File]::ReadAllBytes((Join-Path $taskRepo 'tmp/uat6/private/host-backup/staging-recipient.dpapi')),$taskEntropy,[Security.Cryptography.DataProtectionScope]::CurrentUser)
$taskStart=[Diagnostics.ProcessStartInfo]::new();$taskStart.FileName=Join-Path $taskRepo 'tmp/php-runtime/bin/php.exe';$taskStart.ArgumentList.Add((Join-Path $taskRepo 'upms.php/tests/Support/uat6-host-restore.php'));$taskStart.UseShellExecute=$false;$taskStart.CreateNoWindow=$true;$taskStart.RedirectStandardInput=$true;$taskStart.RedirectStandardOutput=$true;$taskStart.RedirectStandardError=$true
$taskProcess=[Diagnostics.Process]::new();$taskProcess.StartInfo=$taskStart
try{[void]$taskProcess.Start();$taskOutput=$taskProcess.StandardOutput.ReadToEndAsync();$taskError=$taskProcess.StandardError.ReadToEndAsync();$taskInput=@{envPath=$taskFixture.envPath;password=$taskEngine.password;after=[bool]$After;keyPair=[Convert]::ToBase64String($taskKey)}|ConvertTo-Json -Compress;$taskProcess.StandardInput.Write($taskInput);$taskProcess.StandardInput.Close();$taskInput=$null;if(!$taskProcess.WaitForExit(60000)){$taskProcess.Kill();throw 'LOCAL_RESTORE_TIMEOUT'};$taskResult=$taskOutput.Result|ConvertFrom-Json;if($taskProcess.ExitCode -ne 0 -or !$taskResult.passed){$taskOutput.Result|Set-Content -LiteralPath (Join-Path $taskRepo ('tmp/uat6/evidence/'+$(if($After){'host-postrestore-failure.json'}else{'host-restore-failure.json'})));throw 'HOST_BACKUP_LOCAL_RESTORE_FAILED'};$taskResult|ConvertTo-Json|Set-Content -LiteralPath (Join-Path $taskRepo ('tmp/uat6/evidence/'+$(if($After){'host-postrestore.json'}else{'host-restore.json'}))) -Encoding utf8;$taskResult|ConvertTo-Json -Compress
}finally{[Array]::Clear($taskKey,0,$taskKey.Length);$taskEngine.password=$null;$taskProcess.Dispose()}
