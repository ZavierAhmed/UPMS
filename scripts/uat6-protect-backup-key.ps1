[CmdletBinding()]
param()
$ErrorActionPreference='Stop'
$taskRepo=(Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$taskReceipt=Get-Content -LiteralPath (Join-Path $taskRepo 'tmp/uat6/evidence/host-backup.json') -Raw | ConvertFrom-Json
if(!$taskReceipt.passed -or !$taskReceipt.authenticatedDecryption){throw 'VERIFIED_STAGING_BACKUP_REQUIRED'}
$taskDestination=Join-Path $taskRepo 'tmp/uat6/private/host-backup/staging-recipient.dpapi'
if(Test-Path -LiteralPath $taskDestination){throw 'EXISTING_PROTECTED_KEY_PRESERVED'}
$taskSource=@'
<?php
if(PHP_SAPI!=='cli'||gethostname()!=='sg2plzcpnl508885.prod.sin2.secureserver.net')exit(1);
$p=json_decode(file_get_contents('/home/tsn6az96j3v7/upms-private/uat5b/stage5/runtime-identity20.json'),true);
if(($p['schema']??'')!=='upms_stage_5'||($p['account']??'')!=='upms_r5@localhost')exit(1);
$key=file_get_contents('/home/tsn6az96j3v7/upms-private/p43/stage43/synthetic-backup.key');
if(strlen($key)!==SODIUM_CRYPTO_BOX_KEYPAIRBYTES)exit(1);
echo json_encode(['keyPair'=>base64_encode($key),'recipientSha256'=>hash('sha256',sodium_crypto_box_publickey($key))]);
sodium_memzero($key);
'@
$taskStart=[Diagnostics.ProcessStartInfo]::new();$taskStart.FileName=Join-Path $env:WINDIR 'System32/OpenSSH/ssh.exe';$taskStart.UseShellExecute=$false;$taskStart.CreateNoWindow=$true;$taskStart.RedirectStandardInput=$true;$taskStart.RedirectStandardOutput=$true;$taskStart.RedirectStandardError=$true
foreach($taskArgument in @('-T','-i',(Join-Path $env:USERPROFILE '.ssh/upms_godaddy'),'-o','BatchMode=yes','-o','StrictHostKeyChecking=yes','-o','ConnectTimeout=15','tsn6az96j3v7@unique-plastic.com','/opt/alt/php83/usr/bin/php')){$taskStart.ArgumentList.Add($taskArgument)}
$taskProcess=[Diagnostics.Process]::new();$taskProcess.StartInfo=$taskStart
try{[void]$taskProcess.Start();$taskOutput=$taskProcess.StandardOutput.ReadToEndAsync();$taskError=$taskProcess.StandardError.ReadToEndAsync();$taskProcess.StandardInput.Write($taskSource);$taskProcess.StandardInput.Close();if(!$taskProcess.WaitForExit(60000)){$taskProcess.Kill();throw 'STAGING_KEY_EXPORT_TIMEOUT'};if($taskProcess.ExitCode -ne 0){throw 'STAGING_KEY_EXPORT_FAILED'};$taskExport=$taskOutput.Result|ConvertFrom-Json;$taskKey=[Convert]::FromBase64String($taskExport.keyPair);if($taskKey.Length -ne 64){throw 'STAGING_KEY_LENGTH_REJECTED'}
 Add-Type -AssemblyName System.Security.Cryptography.ProtectedData
 $taskEntropy=[Text.Encoding]::UTF8.GetBytes('Unique Plastic Industry UPMS UAT6 staging backup v1')
 try{$taskProtected=[Security.Cryptography.ProtectedData]::Protect($taskKey,$taskEntropy,[Security.Cryptography.DataProtectionScope]::CurrentUser);[IO.File]::WriteAllBytes($taskDestination,$taskProtected);$taskRoundtrip=[Security.Cryptography.ProtectedData]::Unprotect($taskProtected,$taskEntropy,[Security.Cryptography.DataProtectionScope]::CurrentUser);if([Convert]::ToBase64String($taskRoundtrip) -cne $taskExport.keyPair){throw 'STAGING_DPAPI_ROUNDTRIP_FAILED'};[Array]::Clear($taskRoundtrip,0,$taskRoundtrip.Length)}finally{[Array]::Clear($taskKey,0,$taskKey.Length);$taskExport.keyPair=$null;$taskOutput=$null}
 $taskProof=[ordered]@{passed=$true;schema='upms_stage_5';recipientSha256=$taskExport.recipientSha256;protection='Windows DPAPI CurrentUser';roundtripVerified=$true;plaintextKeyWritten=$false;productionModified=$false}
 $taskProof|ConvertTo-Json|Set-Content -LiteralPath (Join-Path $taskRepo 'tmp/uat6/evidence/backup-key-custody.json') -Encoding utf8
 $taskProof|ConvertTo-Json -Compress
}finally{$taskProcess.Dispose()}
