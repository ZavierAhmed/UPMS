<?php
declare(strict_types=1);
use App\Upms\ApiError;
use App\Upms\StagingIdentityTransition as Transition;
use App\Upms\CleanInitialization;
use PHPUnit\Framework\TestCase;

final class TransitionStatement extends PDOStatement
{
    public function __construct(private array $row) {}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed {return $this->row;}
}
final class TransitionConnection extends PDO
{
    public function __construct(public array $row) {}
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false {
        $row=$this->row;if(!str_contains($query,'CURRENT_USER'))unset($row['account']);return new TransitionStatement($row);
    }
}
final class StagingIdentityTransitionTest extends TestCase
{
    private function fixture():array {
        $old=['schema_name'=>'upms_stage_5','server_id'=>'1','server_hostname'=>'sg2plzcpnl508885.prod.sin2.secureserver.net','version'=>'10.11.19-MariaDB-cll-lve'];
        $new=array_replace($old,['version'=>'10.11.20-MariaDB-cll-lve']);$expiry=gmdate('Y-m-d\TH:i:s\Z',time()+86400);
        $p=['schema'=>'upms_stage_5','account'=>'upms_r5@localhost','user'=>'upms_r5','origin'=>'https://app.unique-plastic.com','transport'=>'unix_socket','serverVersion'=>$new['version'],'serverId'=>'1','serverHostname'=>$new['server_hostname'],'mode'=>'approved-production-runtime','hostedStagingUatApproved'=>true,'sharedHostingMigrationApproved'=>true,'reference'=>'reference-uat5b','releaseSha'=>str_repeat('a',40),'hostedStagingUatExpiresUtc'=>$expiry];
        $t=['format'=>'UPMS_UAT5B_EXACT_PATCH_TRANSITION_V1','oldIdentity'=>$old,'newIdentity'=>$new,'account'=>$p['account'],'reference'=>$p['reference'],'releaseSha'=>$p['releaseSha'],'expiresUtc'=>$expiry,'oldTargetHash'=>Transition::fingerprint($old),'newTargetHash'=>Transition::fingerprint($new)];
        $e=[];foreach(['migrationReceiptSha256','cumulativeEvidenceSha256','migrationAuthorizationSha256','accountEvidenceSha256']as$k){$t[$k]=hash('sha256',$k);$e[$k]=$t[$k];}
        foreach(['receiptTarget','cumulativeTarget','migrationTarget','accountTarget']as$k)$e[$k]=$t['oldTargetHash'];return[$p,$new,$t,$e];
    }
    private function rejected(array $args):void {
        try {Transition::validate(...$args);$this->fail('Unsafe transition accepted');}
        catch(ApiError $e){$this->assertSame('STAGING_IDENTITY_TRANSITION_REJECTED',$e->apiCode);$this->assertSame(503,$e->status);}
    }
    public function test_exact_current_identity_preserves_original_signed_target():void {
        [$p,$actual,$t,$e]=$this->fixture();$this->assertSame($t['oldTargetHash'],Transition::validate($p,$actual,$t,$e));$this->assertNotSame($t['newTargetHash'],$t['oldTargetHash']);
    }
    public function test_production_other_accounts_hosts_versions_and_authorization_are_rejected():void {
        $f=$this->fixture();
        foreach(['schema'=>'upms_v2','account'=>'upms_r43@localhost','user'=>'upms_r43','origin'=>'https://unique-plastic.com','transport'=>'tls','serverVersion'=>'10.11.21-MariaDB-cll-lve','serverId'=>'2','serverHostname'=>'other.invalid','mode'=>'read-only-transport-verification','hostedStagingUatApproved'=>false,'sharedHostingMigrationApproved'=>false,'reference'=>'other','releaseSha'=>str_repeat('b',40),'hostedStagingUatExpiresUtc'=>'2020-01-01T00:00:00Z']as$k=>$v){$bad=$f;$bad[0][$k]=$v;$this->rejected($bad);}
        foreach(array_keys($f[1])as$k){$bad=$f;$bad[1][$k]='different';$this->rejected($bad);}
        $bad=$f;$bad[1]['version']='10.11.21-MariaDB-cll-lve';$bad[0]['serverVersion']=$bad[1]['version'];$this->rejected($bad);
    }
    public function test_modified_missing_or_expired_evidence_is_rejected():void {
        $f=$this->fixture();foreach(array_keys($f[2])as$k){$bad=$f;unset($bad[2][$k]);$this->rejected($bad);}
        foreach(array_keys($f[3])as$k){$bad=$f;$bad[3][$k]=str_repeat('0',64);$this->rejected($bad);}
        $bad=$f;$bad[0]['hostedStagingUatExpiresUtc']=$bad[2]['expiresUtc']='2020-01-01T00:00:00Z';$this->rejected($bad);
        $bad=$f;$bad[2]['oldIdentity']['schema_name']='upms_v2';$this->rejected($bad);
    }
    public function test_unbound_connections_keep_original_target_algorithm():void {
        $f=$this->fixture();$pdo=new TransitionConnection($f[1]+['account'=>'upms_r5@localhost']);$this->assertSame($f[2]['newTargetHash'],CleanInitialization::target($pdo));
    }
    public function test_bound_connection_rechecks_schema_version_account_and_expiry():void {
        $f=$this->fixture();$pdo=new TransitionConnection($f[1]+['account'=>'upms_r5@localhost']);$map=new WeakMap();$binding=['historical'=>$f[2]['oldTargetHash'],'current'=>$f[1],'account'=>'upms_r5@localhost','expires'=>time()+60];$map[$pdo]=$binding;$prop=new ReflectionProperty(Transition::class,'connections');$prop->setValue(null,$map);
        $this->assertSame($f[2]['oldTargetHash'],CleanInitialization::target($pdo));
        foreach(['schema_name','version','account','server_id','server_hostname']as$key){$original=$pdo->row[$key];$pdo->row[$key]='changed';try{CleanInitialization::target($pdo);$this->fail('Connection change accepted');}catch(ApiError $e){$this->assertSame('STAGING_IDENTITY_TRANSITION_CONNECTION_CHANGED',$e->apiCode);}$pdo->row[$key]=$original;}
        $binding['expires']=time()-1;$map[$pdo]=$binding;try{CleanInitialization::target($pdo);$this->fail('Expired binding accepted');}catch(ApiError $e){$this->assertSame('STAGING_IDENTITY_TRANSITION_CONNECTION_CHANGED',$e->apiCode);}finally{$prop->setValue(null,null);}
    }
}
