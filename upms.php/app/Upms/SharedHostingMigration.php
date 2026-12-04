<?php
declare(strict_types=1);
namespace App\Upms;
use PDO;

/** One-time private clone into an empty staging target. Never alters the source. */
final class SharedHostingMigration
{
    public static function snapshot(PDO $pdo): array
    {
        $out=[];
        foreach(array_keys(CumulativeProduction::schema()['tables']) as $table) {
            $rows=$pdo->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);$hashes=[];
            foreach($rows as $r) { if($table==='upms_production_migrations')unset($r['target_hash']);ksort($r);$hashes[]=hash('sha256',serialize($r)); }
            sort($hashes);$out[$table]=['count'=>count($rows),'sha256'=>hash('sha256',implode("\n",$hashes))];
        }
        ksort($out);return $out;
    }
    public static function clone(PDO $source,PDO $installer,PDO $guard,PDO $runtime,array $accounts,string $journal): array
    {
        $from=(string)$source->query('SELECT DATABASE()')->fetchColumn();$to=(string)$installer->query('SELECT DATABASE()')->fetchColumn();
        $hosted=$from==='upms_stage_43'&&$to==='upms_stage_5';
        $local=(bool)preg_match('/^upms_test_php_money_[0-9]+$/D',$from)&&$to===$from.'_restore';
        if(PHP_SAPI!=='cli'||(!$hosted&&!$local)||is_file($journal)||is_link($journal))throw new \RuntimeException('EMPTY_STAGING_MIGRATION_REQUIRED');
        if($local) { MoneySchema::assertIsolated($source);MoneySchema::assertIsolated($installer,true); }
        $target=CleanInitialization::target($installer);
        foreach(['installer'=>$installer,'definer'=>$guard,'runtime'=>$runtime] as $role=>$pdo) {
            if(CleanInitialization::target($pdo)!==$target||$pdo->query('SELECT CURRENT_USER()')->fetchColumn()!==$accounts[$role])throw new \RuntimeException('MIGRATION_TARGET_IDENTITY_REJECTED');
        }
        if($installer->query('SHOW TABLES')->fetchAll()||$guard->query('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()')->fetchAll())throw new \RuntimeException('MIGRATION_TARGET_NOT_EMPTY');
        $sourceNames=$source->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);$expected=array_keys(CumulativeProduction::schema()['tables']);sort($sourceNames);sort($expected);
        if($sourceNames!==$expected)throw new \RuntimeException('MIGRATION_SOURCE_OBJECT_SET_REJECTED');
        if((int)$source->query("SELECT COUNT(*) FROM v1_audit WHERE action='money.account.created'")->fetchColumn()!==0)throw new \RuntimeException('LEGACY_DYNAMIC_ACCOUNT_MIGRATION_REVIEW_REQUIRED');
        CleanInitialization::privateReceipt($journal,['source'=>$from,'target'=>$to,'targetHash'=>$target,'phase'=>'DDL'],true);
        $source->beginTransaction();
        try {
            $source->query('SELECT id FROM identity_guard WHERE id=1 FOR UPDATE')->fetchColumn();
            $before=self::snapshot($source);$remaining=CumulativeProduction::schema()['tables'];$done=[];
            while($remaining) {
                $progress=false;
                foreach($remaining as $table=>$ddl) {
                    preg_match_all('/REFERENCES `([a-z0-9_]+)`/',$ddl,$m);
                    if(array_diff($m[1],[...$done,$table]))continue;
                    $installer->exec($ddl);$done[]=$table;unset($remaining[$table]);$progress=true;
                }
                if(!$progress)throw new \RuntimeException('MIGRATION_TABLE_DEPENDENCY_REJECTED');
            }
            $installer->beginTransaction();
            try {
                foreach($done as $table) {
                    foreach($source->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        if($table==='upms_production_migrations')$row['target_hash']=$target;
                        $columns=implode(',',array_map(fn($k)=>'`'.$k.'`',array_keys($row)));
                        $installer->prepare('INSERT INTO `'.$table.'`('.$columns.') VALUES('.implode(',',array_fill(0,count($row),'?')).')')->execute(array_values($row));
                    }
                }
                $installer->commit();
            }catch(\Throwable $e){if($installer->inTransaction())$installer->rollBack();throw $e;}
            foreach(CumulativeProduction::schema()['guards'] as $g) {
                $body=$g['name']==='upms32_money_accounts_insert'?SharedMoneyAccountCreation::guard(explode('@',$accounts['runtime'])[0]):str_replace('__UPMS_RUNTIME__',explode('@',$accounts['runtime'])[0],$g['body']);
                $guard->prepare('SET SESSION sql_mode=?')->execute([$g['sqlMode']]);
                $guard->exec('CREATE TRIGGER `'.$g['name'].'` '.$g['timing'].' '.$g['event'].' ON `'.$g['table'].'` FOR EACH ROW '.$body);
            }
            $after=self::snapshot($installer);
            if($before!==$after||self::snapshot($source)!==$before)throw new \RuntimeException('MIGRATION_ROWS_DIFFER');
            $proof=CumulativeInitialization::verifyInstalled($installer,$guard,$accounts);
            $source->rollBack();
            $result=['passed'=>true,'sourceSchema'=>$from,'targetSchema'=>$to,'targetHash'=>$target,'tables'=>47,'guards'=>133,'businessRowsIdentical'=>true,'sourceUnchanged'=>true,'sourceSnapshotSha256'=>hash('sha256',json_encode($before)),'targetSnapshotSha256'=>hash('sha256',json_encode($after)),'rowChecks'=>$after,'guardProof'=>$proof];
            CleanInitialization::privateReceipt($journal,$result);return $result;
        }catch(\Throwable $e){if($source->inTransaction())$source->rollBack();throw $e;}
    }
}
