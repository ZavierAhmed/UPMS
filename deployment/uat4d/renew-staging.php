<?php
// Explicit owner authorization: renew existing staging UAT for 21 days. No recovery claim changes.
declare(strict_types=1);ini_set('zend.exception_ignore_args','1');ini_set('display_errors','0');umask(0077);
try{
 if(PHP_SAPI!=='cli'||gethostname()!=='sg2plzcpnl508885.prod.sin2.secureserver.net'||getenv('UAT4D_RENEW_AUTHORIZATION')!=='owner-approved-staging-21-days')throw new RuntimeException('EXPLICIT_STAGING_RENEWAL_REQUIRED');
 $d='/home/tsn6az96j3v7/upms-private/p43/stage43';$file=$d.'/runtime.json';$p=json_decode(file_get_contents($file),true,32,JSON_THROW_ON_ERROR);
 if(($p['schema']??'')!=='upms_stage_43'||($p['privateRoot']??'')!==$d||($p['user']??'')!=='upms_r43'||($p['hostedStagingUatApproved']??false)!==true)throw new RuntimeException('STAGING_PROFILE_REJECTED');
 $aFile=$p['activationApprovalFile'];if(dirname($aFile)!==$d||is_link($aFile)||hash_file('sha256',$aFile)!==$p['activationApprovalSha256'])throw new RuntimeException('STAGING_APPROVAL_PIN_REJECTED');
 $a=json_decode(file_get_contents($aFile),true,32,JSON_THROW_ON_ERROR);if(($a['status']??'')!=='EXPLICIT_HOSTED_STAGING_UAT_APPROVED'||($a['scope']??'')!=='DISPOSABLE_CLIENT_UAT'||($a['ownerApproved']??false)!==true||($a['ownerAcceptsUatDataIsDisposable']??false)!==true||$a['validUntilUtc']!==$p['hostedStagingUatExpiresUtc'])throw new RuntimeException('EXISTING_STAGING_APPROVAL_REJECTED');
 $base='/home/tsn6az96j3v7/upms-private/uat4d';$receipt=$base.'/authorization-renewal.json';if(file_exists($receipt))throw new RuntimeException('RENEWAL_ALREADY_RECORDED');
 $expiry=gmdate('Y-m-d\TH:i:s\Z',time()+21*86400);$previous=$a['validUntilUtc'];$a['validUntilUtc']=$expiry;$a['renewedUtc']=gmdate('c');$a['renewalSource']='Owner explicitly approved 21-day renewal during UAT-4D staging deployment';$bytes=json_encode($a,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);$p['hostedStagingUatExpiresUtc']=$expiry;$p['activationApprovalSha256']=hash('sha256',$bytes);
 $write=function($f,$b){if(is_link($f)||file_put_contents($f.'.uat4d-renew',$b)!==strlen($b)||!chmod($f.'.uat4d-renew',0600)||!rename($f.'.uat4d-renew',$f))throw new RuntimeException('PRIVATE_ATOMIC_RENEWAL_FAILED');};
 $write($base.'/runtime-before-renewal.json',file_get_contents($file));$write($base.'/approval-before-renewal.json',file_get_contents($aFile));$write($aFile,$bytes);$write($file,json_encode($p,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
 $r=['passed'=>true,'schema'=>'upms_stage_43','previousExpiryUtc'=>$previous,'validUntilUtc'=>$expiry,'days'=>21,'ownerExplicitlyApproved'=>true,'recoveryEvidenceChanged'=>false,'databaseWrites'=>0,'productionModified'=>false];$write($receipt,json_encode($r,JSON_PRETTY_PRINT));echo json_encode($r,JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){echo json_encode(['passed'=>false,'code'=>preg_match('/^[A-Z][A-Z0-9_]+$/D',$e->getMessage())?$e->getMessage():'STAGING_RENEWAL_FAILED']).PHP_EOL;exit(1);}
