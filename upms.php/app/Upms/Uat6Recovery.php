<?php
declare(strict_types=1);
namespace App\Upms;
use PDO;
use RuntimeException;

/** Explicit extension-aware format. Older backup formats remain unchanged. */
final class Uat6Recovery
{
    public const FORMAT='UPMS_UAT6_BACKUP_V1';
    public static function tables():array {return [...CumulativeProduction::schema()['tables'],...Uat6Schema::plan()];}
    private static function order(?array $definitions=null):array
    {
        $pending=$definitions??self::tables();$ordered=[];while($pending){$changed=false;foreach($pending as$name=>$ddl){preg_match_all('/REFERENCES\s+`?([a-z0-9_]+)/i',$ddl,$m);$deps=array_values(array_diff($m[1],[$name]));if(!array_diff($deps,$ordered)){$ordered[]=$name;unset($pending[$name]);$changed=true;}}if(!$changed)throw new RuntimeException('UAT6_RESTORE_DEPENDENCY_CYCLE');}return$ordered;
    }
    private static function read(PDO $p,string $table):array
    {
        $q=$p->query('SELECT * FROM `'.$table.'`');$rows=$q->fetchAll(PDO::FETCH_ASSOC);
        for($i=0;$i<$q->columnCount();$i++){$meta=$q->getColumnMeta($i);if(($meta['native_type']??'')==='LONGLONG')foreach($rows as&$r)if($r[$meta['name']]!==null)$r[$meta['name']]=(string)$r[$meta['name']];unset($r);}
        return$rows;
    }
    public static function capture(PDO $reader,PDO $guard,string $runtime,array $accounts=[],bool $synthetic=false):array
    {
        if(!Uat6Schema::enabled())throw new RuntimeException('UAT6_RECOVERY_DISABLED');
        Uat6Schema::ready(app(Database::class));$extensionProof=json_decode(file_get_contents(config('upms.uat6_evidence')),true,64,JSON_THROW_ON_ERROR);
        if($synthetic){MoneySchema::assertIsolated($reader);MoneySchema::assertIsolated($guard);ChequeGuards::verify($guard,$runtime);}
        else{CumulativeInitialization::verifyInstalled($reader,$guard,$accounts,(string)$reader->query('SELECT CURRENT_USER()')->fetchColumn());}
        Uat6Schema::verifyGuards($guard,$runtime);
        $names=$reader->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);$wanted=array_keys(self::tables());sort($names);sort($wanted);if($names!==$wanted)throw new RuntimeException('UAT6_BACKUP_TABLE_SET_REJECTED');
        $reader->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
        try{$tables=[];foreach(self::tables()as$name=>$ddl){if(isset(Uat6Schema::plan()[$name])){$actual=$reader->query('SHOW CREATE TABLE `'.$name.'`')->fetch(PDO::FETCH_NUM);if(($extensionProof['tableHashes'][$name]??'')!==hash('sha256',CleanInitialization::normalize($actual[1])))throw new RuntimeException('UAT6_BACKUP_SCHEMA_REJECTED');}else CleanInitialization::verifyTable($reader,['table'=>$name,'sql'=>$ddl]);$tables[$name]=['ddl'=>$ddl,'rows'=>self::read($reader,$name)];}$reader->rollBack();}catch(\Throwable $e){if($reader->inTransaction())$reader->rollBack();throw$e;}
        $assets=[];$documents=new StandaloneDocuments(new Database);$hashes=[config('upms.uat6_signature_sha256')];foreach($tables['uat6_documents']['rows']as$d)$hashes[]=json_decode($d['snapshot'],true,64,JSON_THROW_ON_ERROR)['signatureSha256'];foreach(array_unique($hashes)as$hash)$assets[$hash]=base64_encode(file_get_contents($documents->signaturePath($hash)));
        $identity=$reader->query('SELECT DATABASE() schema_name,@@server_id server_id,@@hostname server_hostname,VERSION() version')->fetch(PDO::FETCH_ASSOC);$identity=array_map('strval',$identity);$transition=null;
        if(!$synthetic){$profile=ProductionProfile::load(config('upms.production_profile'));if(isset($profile['identityTransitionFile'])){$transition=json_decode(file_get_contents($profile['identityTransitionFile']),true,64,JSON_THROW_ON_ERROR);if(!hash_equals($profile['identityTransitionSha256'],hash_file('sha256',$profile['identityTransitionFile'])))throw new RuntimeException('UAT6_BACKUP_TRANSITION_PIN_REJECTED');}}
        $snapshot=['format'=>self::FORMAT,'createdUtc'=>gmdate('c'),'basePlanHash'=>CumulativeInitialization::hash(),'uat6PlanHash'=>Uat6Schema::hash(),'runtime'=>$runtime,'synthetic'=>$synthetic,'currentIdentity'=>$identity,'historicalTransition'=>$transition,'tables'=>$tables,'configuredSignatureSha256'=>config('upms.uat6_signature_sha256'),'privateSignatureAssets'=>$assets,'baseGuards'=>CumulativeProduction::schema()['guards'],'extensionGuards'=>Uat6Schema::guards($runtime)];
        self::validate($snapshot);return$snapshot;
    }
    public static function validate(array $s):array
    {
        if(($s['format']??'')!==self::FORMAT||($s['basePlanHash']??'')!==CumulativeInitialization::hash()||($s['uat6PlanHash']??'')!==Uat6Schema::hash()||!preg_match('/^[a-z0-9_]+$/D',$s['runtime']??'')||array_keys($s['tables']??[])!==array_keys(self::tables())||($s['baseGuards']??[])!==CumulativeProduction::schema()['guards']||($s['extensionGuards']??[])!==Uat6Schema::guards($s['runtime']))throw new RuntimeException('UAT6_BACKUP_MANIFEST_REJECTED');
        $data=[];foreach(self::tables()as$name=>$ddl){if(($s['tables'][$name]['ddl']??'')!==$ddl||!is_array($s['tables'][$name]['rows']??null))throw new RuntimeException('UAT6_BACKUP_DEFINITION_REJECTED');$data[$name]=$s['tables'][$name]['rows'];}
        $receipts=$data['uat6_migrations'];if(count($receipts)!==1||$receipts[0]['version']!==Uat6Schema::VERSION||$receipts[0]['plan_hash']!==Uat6Schema::hash())throw new RuntimeException('UAT6_BACKUP_RECEIPT_REJECTED');
        $original=$data['upms_production_migrations'];$synthetic=($s['synthetic']??false)===true;
        if($synthetic){if($original!==[]||!preg_match('/^upms_test_php_money_[0-9]+$/D',$s['currentIdentity']['schema_name']??'')||($s['currentIdentity']['version']??'')!=='10.11.19-MariaDB')throw new RuntimeException('UAT6_SYNTHETIC_BACKUP_IDENTITY_REJECTED');}
        elseif(count($original)!==1||$original[0]['plan_hash']!==CumulativeInitialization::hash())throw new RuntimeException('UAT6_BACKUP_HISTORICAL_RECEIPT_REJECTED');
        $current=StagingIdentityTransition::fingerprint($s['currentIdentity']??[]);if(!$synthetic&&$original[0]['target_hash']!==$current){$t=$s['historicalTransition']??[];
            if(($s['synthetic']??true)||$s['runtime']!=='upms_r5'||($t['oldTargetHash']??'')!==$original[0]['target_hash']||($t['newTargetHash']??'')!==$current||($t['newIdentity']??[])!==$s['currentIdentity']||($t['oldIdentity']['schema_name']??'')!=='upms_stage_5'||($t['oldIdentity']['version']??'')!=='10.11.19-MariaDB-cll-lve'||($t['newIdentity']['version']??'')!=='10.11.20-MariaDB-cll-lve'||StagingIdentityTransition::fingerprint($t['oldIdentity'])!==$t['oldTargetHash']||strtotime($s['createdUtc'])>strtotime($t['expiresUtc']??''))throw new RuntimeException('UAT6_BACKUP_EXACT_TRANSITION_REJECTED');
        }
        $base=ChequeRecovery::evidence($s,true,$data);$cheques=Uat6VendorCheques::inspect($data);
        $archives=[];foreach($data['v1_commands']as$c){$r=json_decode($c['result']);if(isset($r->documentArchiveVersion))$archives[$r->id]=true;}
        $configured=$s['configuredSignatureSha256']??'';$bytes=base64_decode($s['privateSignatureAssets'][$configured]??'',true);if(!preg_match('/^[a-f0-9]{64}$/D',$configured)||!$bytes||!hash_equals($configured,hash('sha256',$bytes)))throw new RuntimeException('UAT6_BACKUP_CONFIGURED_SIGNATURE_REJECTED');
        foreach($data['uat6_documents']as$d){if(!isset($archives[$d['id']])||!hash_equals($d['snapshot_hash'],hash('sha256',$d['snapshot'])))throw new RuntimeException('UAT6_BACKUP_ARCHIVE_REJECTED');$hash=json_decode($d['snapshot'],true,64,JSON_THROW_ON_ERROR)['signatureSha256'];$bytes=base64_decode($s['privateSignatureAssets'][$hash]??'',true);if(!$bytes||!hash_equals($hash,hash('sha256',$bytes)))throw new RuntimeException('UAT6_BACKUP_PRIVATE_ASSET_REJECTED');}
        if(!$base['matched']||!$cheques['matched'])throw new RuntimeException('UAT6_BACKUP_RECONCILIATION_REJECTED');
        return['matched'=>true,'base'=>$base,'vendorCheques'=>$cheques,'tables'=>count($data),'archives'=>count($data['uat6_documents'])];
    }
    public static function encrypt(array $s,string $recipient):string {self::validate($s);return ExpenseRecovery::encrypt($s,$recipient);}
    public static function decrypt(string $cipher,string $keypair):array {$s=ExpenseRecovery::decrypt($cipher,$keypair);self::validate($s);return$s;}
    public static function restoreSynthetic(PDO $installer,PDO $guard,array $s,string $runtime):array
    {
        self::validate($s);return self::restoreKnownSynthetic($installer,$guard,$s,$runtime,true);
    }
    public static function restorePreUpgradeSynthetic(PDO $installer,PDO $guard,array $s,string $runtime):array
    {
        StagingTransitionRecovery::validate($s);return self::restoreKnownSynthetic($installer,$guard,$s,$runtime,false);
    }
    private static function restoreKnownSynthetic(PDO $installer,PDO $guard,array $s,string $runtime,bool $extension):array
    {
        MoneySchema::assertIsolated($installer);MoneySchema::assertIsolated($guard);if(!preg_match('/^[a-z0-9_]+$/D',$runtime))throw new RuntimeException('UAT6_RESTORE_RUNTIME_REJECTED');
        $name=(string)$installer->query('SELECT DATABASE()')->fetchColumn();if(PHP_SAPI!=='cli'||!preg_match('/^upms_test_php_money_[0-9]+_restore$/D',$name)||$guard->query('SELECT DATABASE()')->fetchColumn()!==$name||$installer->query('SHOW TABLES')->fetchAll())throw new RuntimeException('UAT6_EMPTY_SYNTHETIC_RESTORE_REQUIRED');
        $definitions=$extension?self::tables():CumulativeProduction::schema()['tables'];foreach(self::order($definitions)as$table)$installer->exec($definitions[$table]);
        $installer->beginTransaction();try{foreach(self::order($definitions)as$table){$columns=$installer->query('SHOW COLUMNS FROM `'.$table.'`')->fetchAll(PDO::FETCH_COLUMN);foreach($s['tables'][$table]['rows']as$row){if(array_keys($row)!==$columns)throw new RuntimeException('UAT6_BACKUP_COLUMNS_REJECTED');$installer->prepare('INSERT INTO `'.$table.'` (`'.implode('`,`',$columns).'`) VALUES('.implode(',',array_fill(0,count($columns),'?')).')')->execute(array_values($row));}}$installer->commit();}catch(\Throwable $e){if($installer->inTransaction())$installer->rollBack();throw$e;}
        foreach (CumulativeProduction::schema()['guards'] as $rule) {
            $body = $rule['name'] === 'upms32_money_accounts_insert' && MoneyAccountCreation::enabled()
                ? MoneyAccountCreation::guard($runtime)
                : str_replace('__UPMS_RUNTIME__', $runtime, $rule['body']);
            $guard->prepare('SET SESSION sql_mode=?')->execute([$rule['sqlMode']]);
            $guard->exec('CREATE TRIGGER `'.$rule['name'].'` '.$rule['timing'].' '.$rule['event']
                .' ON `'.$rule['table'].'` FOR EACH ROW '.$body);
        }
        if($extension)foreach(Uat6Schema::guards($runtime)as$name=>$r)$guard->exec('CREATE TRIGGER `'.$name.'` BEFORE '.$r['event'].' ON `'.$r['table'].'` FOR EACH ROW '.$r['body']);
        $enabled=Uat6Schema::enabled();try{config(['upms.uat6_enabled'=>$extension]);ChequeGuards::verify($guard,$runtime);if($extension)Uat6Schema::verifyGuards($guard,$runtime);}finally{config(['upms.uat6_enabled'=>$enabled]);}
        $copy=$s;foreach(array_keys($definitions)as$table){$rows=self::read($installer,$table);$normalize=static function(array $rows):array{$values=array_map(fn($r)=>BusinessCommand::json(array_map(fn($v)=>$v===null?null:(string)$v,$r)),$rows);sort($values);return$values;};if($normalize($rows)!==$normalize($s['tables'][$table]['rows']))throw new RuntimeException('UAT6_RESTORE_ROWS_CHANGED');$copy['tables'][$table]['rows']=$rows;}
        if($extension)self::validate($copy);else StagingTransitionRecovery::validate($copy);return['passed'=>true,'tables'=>count($definitions),'guards'=>133+($extension?count(Uat6Schema::guards($runtime)):0),'allRowsIdentical'=>true,'financialReconciliation'=>true,'signedHistoryRewritten'=>false];
    }
}
