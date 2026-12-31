<?php
declare(strict_types=1);
namespace App\Upms;
use PDO;

/** Additive UAT-6 storage; no changes to original table definitions or original guards. */
final class Uat6Schema
{
    public const VERSION='uat6-v1';
    public static function enabled():bool {return \Illuminate\Container\Container::getInstance()->bound('config')&&(bool)config('upms.uat6_enabled',false);}
    public static function requireWrites():void {if(!self::enabled()||!config('upms.uat6_writes_enabled',true))throw new ApiError(503,'UAT6_WRITES_PAUSED',publicMessage:'UAT-6 entries are temporarily paused. Saved history remains available.');}
    public static function plan():array
    {
        $tail=' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        return[
            'uat6_migrations'=>'CREATE TABLE uat6_migrations (version varchar(32) NOT NULL,plan_hash char(64) NOT NULL,grants_before longtext NOT NULL,created_at datetime(6) NOT NULL,PRIMARY KEY(version),CONSTRAINT uat6_grants_json CHECK(JSON_VALID(grants_before)))'.$tail,
            'uat6_documents'=>"CREATE TABLE uat6_documents (id char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,reference varchar(32) NOT NULL,kind enum('BILL','QUOTATION') NOT NULL,date date NOT NULL,recipient varchar(150) NOT NULL,snapshot longtext NOT NULL,snapshot_hash char(64) NOT NULL,actor_id bigint unsigned NOT NULL,created_at datetime(6) NOT NULL,PRIMARY KEY(id),UNIQUE KEY uat6_document_reference(reference),KEY uat6_document_search(kind,date,recipient),CONSTRAINT uat6_document_json CHECK(JSON_VALID(snapshot)),CONSTRAINT uat6_document_actor FOREIGN KEY(actor_id) REFERENCES users(id))".$tail,
            'uat6_vendor_cheques'=>"CREATE TABLE uat6_vendor_cheques (id bigint unsigned NOT NULL AUTO_INCREMENT,reference varchar(100) NOT NULL,mode enum('ISSUED','FORWARDED') NOT NULL,vendor_id bigint unsigned NOT NULL,client_cheque_id bigint unsigned DEFAULT NULL,bank_account_id bigint unsigned DEFAULT NULL,cheque_number varchar(30) NOT NULL,cheque_date date NOT NULL,issued_date date NOT NULL,amount decimal(18,2) NOT NULL,ledger_type enum('GST','NON_GST','UNCLASSIFIED') NOT NULL,client_ledger_type enum('GST','NON_GST','UNCLASSIFIED') NOT NULL,snapshot longtext NOT NULL,actor_id bigint unsigned NOT NULL,created_at datetime(6) NOT NULL,PRIMARY KEY(id),UNIQUE KEY uat6_vendor_cheque_reference(reference),UNIQUE KEY uat6_forwarded_instrument(client_cheque_id),UNIQUE KEY uat6_company_instrument(bank_account_id,cheque_number),CONSTRAINT uat6_vendor_cheque_amount CHECK(amount>0),CONSTRAINT uat6_vendor_cheque_json CHECK(JSON_VALID(snapshot)),CONSTRAINT uat6_vendor_party FOREIGN KEY(vendor_id) REFERENCES v1_parties(id),CONSTRAINT uat6_source_cheque FOREIGN KEY(client_cheque_id) REFERENCES cheque_instruments(id),CONSTRAINT uat6_cheque_bank FOREIGN KEY(bank_account_id) REFERENCES money_accounts(id),CONSTRAINT uat6_vendor_cheque_actor FOREIGN KEY(actor_id) REFERENCES users(id))".$tail,
            'uat6_vendor_cheque_events'=>"CREATE TABLE uat6_vendor_cheque_events (id bigint unsigned NOT NULL AUTO_INCREMENT,cheque_id bigint unsigned NOT NULL,type enum('PENDING','CLEARED','RETURNED') NOT NULL,date date NOT NULL,reason varchar(500) NOT NULL,evidence varchar(1000) NOT NULL,vendor_document_id bigint unsigned DEFAULT NULL,client_document_id bigint unsigned DEFAULT NULL,actor_id bigint unsigned NOT NULL,previous_hash char(64) NOT NULL,payload_hash char(64) NOT NULL,created_at datetime(6) NOT NULL,PRIMARY KEY(id),UNIQUE KEY uat6_cheque_once(cheque_id,type),UNIQUE KEY uat6_vendor_settlement(vendor_document_id),UNIQUE KEY uat6_client_settlement(client_document_id),CONSTRAINT uat6_vendor_event_cheque FOREIGN KEY(cheque_id) REFERENCES uat6_vendor_cheques(id),CONSTRAINT uat6_vendor_event_actor FOREIGN KEY(actor_id) REFERENCES users(id),CONSTRAINT uat6_vendor_doc FOREIGN KEY(vendor_document_id) REFERENCES v1_documents(id),CONSTRAINT uat6_client_doc FOREIGN KEY(client_document_id) REFERENCES v1_documents(id))".$tail,
        ];
    }
    public static function hash():string {return hash('sha256',BusinessCommand::json(['tables'=>self::plan(),'roleGrants'=>Uat6Access::GRANTS,'guards'=>self::guards('uat6_runtime'),'version'=>self::VERSION]));}
    public static function guards(string $runtime):array
    {
        if(!preg_match('/^[a-z0-9_]+$/D',$runtime))throw new \RuntimeException('UAT6_RUNTIME_INVALID');$rules=[];
        foreach(self::plan()as$table=>$ddl)foreach(['INSERT','UPDATE','DELETE']as$event){
            $bad='TRUE';
            if($event==='INSERT'&&$table==='uat6_documents')$bad="NEW.snapshot_hash NOT REGEXP '^[a-f0-9]{64}$' OR NOT EXISTS(SELECT 1 FROM users u JOIN user_roles r ON r.user_id=u.id WHERE u.id=NEW.actor_id AND u.enabled=1 AND r.role_code IN('administrator','sales_dispatch','accounts'))";
            if($event==='INSERT'&&$table==='uat6_vendor_cheques')$bad="NEW.amount<=0 OR NOT EXISTS(SELECT 1 FROM users u JOIN user_roles r ON r.user_id=u.id WHERE u.id=NEW.actor_id AND u.enabled=1 AND r.role_code IN('administrator','accounts')) OR NOT EXISTS(SELECT 1 FROM v1_parties p WHERE p.id=NEW.vendor_id AND p.kind='VENDOR' AND p.active=1) OR NOT ((NEW.mode='ISSUED' AND NEW.client_cheque_id IS NULL AND EXISTS(SELECT 1 FROM money_accounts a WHERE a.id=NEW.bank_account_id AND a.type='BANK')) OR (NEW.mode='FORWARDED' AND NEW.bank_account_id IS NULL AND EXISTS(SELECT 1 FROM cheque_instruments c WHERE c.id=NEW.client_cheque_id AND c.amount=NEW.amount AND (SELECT e.type FROM cheque_events e WHERE e.cheque_id=c.id ORDER BY e.ordinal DESC LIMIT 1)='RECEIVED')))";
            if($event==='INSERT'&&$table==='uat6_vendor_cheque_events')$bad="NEW.payload_hash NOT REGEXP '^[a-f0-9]{64}$' OR NEW.previous_hash<>COALESCE((SELECT e.payload_hash FROM uat6_vendor_cheque_events e WHERE e.cheque_id=NEW.cheque_id ORDER BY e.id DESC LIMIT 1),REPEAT('0',64)) OR NEW.date<(SELECT c.issued_date FROM uat6_vendor_cheques c WHERE c.id=NEW.cheque_id) OR NEW.date<COALESCE((SELECT MAX(e.date) FROM uat6_vendor_cheque_events e WHERE e.cheque_id=NEW.cheque_id),NEW.date) OR NOT EXISTS(SELECT 1 FROM users u JOIN user_roles r ON r.user_id=u.id WHERE u.id=NEW.actor_id AND u.enabled=1 AND r.role_code IN('administrator','accounts')) OR NOT COALESCE((NEW.type='PENDING' AND NOT EXISTS(SELECT 1 FROM uat6_vendor_cheque_events e WHERE e.cheque_id=NEW.cheque_id) AND NEW.vendor_document_id IS NULL AND NEW.client_document_id IS NULL) OR (NEW.type='CLEARED' AND (SELECT e.type FROM uat6_vendor_cheque_events e WHERE e.cheque_id=NEW.cheque_id ORDER BY e.id DESC LIMIT 1)='PENDING' AND NEW.vendor_document_id IS NOT NULL) OR (NEW.type='RETURNED' AND (SELECT e.type FROM uat6_vendor_cheque_events e WHERE e.cheque_id=NEW.cheque_id ORDER BY e.id DESC LIMIT 1) IN('PENDING','CLEARED')),FALSE)";
            $rules['upms_uat6_'.$table.'_'.strtolower($event)]=['table'=>$table,'event'=>$event,'body'=>"BEGIN IF SUBSTRING_INDEX(USER(),'@',1)='$runtime' AND ($bad) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='UPMS_UAT6_PROTECTED'; END IF; END"];
        }
        $source="EXISTS(SELECT 1 FROM uat6_vendor_cheques c JOIN uat6_vendor_cheque_events e ON e.cheque_id=c.id WHERE BINARY CAST(c.id AS CHAR)=BINARY JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.vendorChequeSource.id')) AND e.id=(SELECT MAX(x.id) FROM uat6_vendor_cheque_events x WHERE x.cheque_id=c.id) AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.vendorChequeVersion'))='uat6-v1' AND CAST(JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.amount')) AS DECIMAL(18,2))=c.amount AND NEW.date>=c.cheque_date AND NEW.date>=e.date AND ((c.mode='ISSUED' AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.method'))='CHEQUE_ISSUED' AND BINARY JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.moneyAccountId'))=BINARY CAST(c.bank_account_id AS CHAR)) OR (c.mode='FORWARDED' AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.method'))='CHEQUE_FORWARDED' AND JSON_EXTRACT(NEW.payload,'$.moneyAccountId') IS NULL)) AND ((NEW.kind IN('VENDOR_PAYMENT','VENDOR_CHEQUE_RETURN') AND NEW.party_id=c.vendor_id AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.ledgerType'))=c.ledger_type) OR (c.mode='FORWARDED' AND NEW.kind IN('CLIENT_PAYMENT','CLIENT_CHEQUE_RETURN') AND NEW.party_id=(SELECT q.client_id FROM cheque_instruments q WHERE q.id=c.client_cheque_id) AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.ledgerType'))=c.client_ledger_type)) AND ((NEW.kind IN('CLIENT_PAYMENT','VENDOR_PAYMENT') AND e.type='PENDING' AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.vendorChequeSource.stage'))='CLEAR') OR (NEW.kind IN('CLIENT_CHEQUE_RETURN','VENDOR_CHEQUE_RETURN') AND e.type='CLEARED' AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.vendorChequeSource.stage'))='RETURN' AND JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.correctsId'))=CAST(IF(NEW.kind='CLIENT_CHEQUE_RETURN',e.client_document_id,e.vendor_document_id) AS CHAR))))";
        $otherReversal="NEW.kind IN('FINANCIAL_REFUND','PAYMENT_REVERSAL') AND EXISTS(SELECT 1 FROM v1_documents d WHERE d.id=COALESCE(NEW.corrects_id,CAST(JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.originalId')) AS UNSIGNED)) AND JSON_UNQUOTE(JSON_EXTRACT(d.payload,'$.vendorChequeVersion'))='uat6-v1')";
        foreach(['INSERT','UPDATE']as$event)$rules['upms_uat6_document_settlement_'.strtolower($event)]=['table'=>'v1_documents','event'=>$event,'body'=>"BEGIN IF SUBSTRING_INDEX(USER(),'@',1)='$runtime' AND (((NEW.kind IN('CLIENT_CHEQUE_RETURN','VENDOR_CHEQUE_RETURN') OR JSON_UNQUOTE(JSON_EXTRACT(NEW.payload,'$.method')) IN('CHEQUE_ISSUED','CHEQUE_FORWARDED')) AND NOT ($source)) OR ($otherReversal)) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='UPMS_UAT6_SETTLEMENT_PROTECTED'; END IF; END"];
        $rules['upms_uat6_custody_insert']=['table'=>'cheque_events','event'=>'INSERT','body'=>"BEGIN IF SUBSTRING_INDEX(USER(),'@',1)='$runtime' AND EXISTS(SELECT 1 FROM uat6_vendor_cheques c WHERE c.client_cheque_id=NEW.cheque_id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='UPMS_UAT6_CUSTODY_PROTECTED'; END IF; END"];
        return$rules;
    }
    public static function ready(Database $db):void
    {
        self::verify($db->pdo());
    }
    public static function verify(PDO $p):void
    {
        if(!self::enabled())throw new ApiError(503,'UAT6_DISABLED');$file=config('upms.uat6_evidence');$pin=config('upms.uat6_evidence_sha256');
        if(!is_string($file)||!is_file($file)||is_link($file)||!is_string($pin)||!hash_equals($pin,hash_file('sha256',$file)))throw new ApiError(503,'UAT6_EVIDENCE_REQUIRED');
        if(config('upms.production_profile')){$profile=json_decode(file_get_contents(config('upms.production_profile')),true,64,JSON_THROW_ON_ERROR);$root=realpath($profile['privateRoot']);if(!$root||!str_starts_with(realpath($file),$root.DIRECTORY_SEPARATOR)||(PHP_OS_FAMILY!=='Windows'&&(fileperms($file)&0077)))throw new ApiError(503,'UAT6_PRIVATE_EVIDENCE_REQUIRED');Uat6Release::verify($profile);}
        $g=json_decode(file_get_contents($file),true,64,JSON_THROW_ON_ERROR);$identity=$p->query('SELECT DATABASE() schema_name,@@server_id server_id,@@hostname server_hostname,VERSION() version')->fetch(PDO::FETCH_ASSOC);
        if(config('upms.production_profile')&&($g['releaseManifestSha256']??'')!==config('upms.uat6_release_manifest_sha256'))throw new ApiError(503,'UAT6_RELEASE_EVIDENCE_REJECTED');
        if(($g['version']??'')!==self::VERSION||($g['planHash']??'')!==self::hash()||($g['targetActualHash']??'')!==StagingIdentityTransition::fingerprint($identity)||($g['runtime']??'')!==$p->query('SELECT CURRENT_USER()')->fetchColumn())throw new ApiError(503,'UAT6_IDENTITY_REJECTED');
        foreach(self::plan()as$t=>$ddl){$actual=$p->query('SHOW CREATE TABLE `'.$t.'`')->fetch(PDO::FETCH_NUM);if(($g['tableHashes'][$t]??'')!==hash('sha256',CleanInitialization::normalize($actual[1])))throw new ApiError(503,'UAT6_SCHEMA_REJECTED');}
        $receipt=$p->query('SELECT plan_hash FROM uat6_migrations WHERE version=\'uat6-v1\'')->fetchColumn();if($receipt!==self::hash())throw new ApiError(503,'UAT6_MIGRATION_RECEIPT_REJECTED');
        $runtime=explode('@',$g['runtime'])[0];if(($g['guardHash']??'')!==hash('sha256',BusinessCommand::json(self::guards($runtime))))throw new ApiError(503,'UAT6_GUARDS_REJECTED');
    }
    public static function verifyGuards(PDO $definer,string $runtime):void
    {
        $rules=self::guards($runtime);$rows=$definer->query("SELECT TRIGGER_NAME,EVENT_OBJECT_TABLE,EVENT_MANIPULATION,ACTION_STATEMENT,ACTION_TIMING,DEFINER FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND LEFT(TRIGGER_NAME,10)='upms_uat6_'")->fetchAll(PDO::FETCH_ASSOC);
        if(count($rows)!==count($rules))throw new \RuntimeException('UAT6_GUARD_SET_REJECTED');
        foreach($rows as$r){$e=$rules[$r['TRIGGER_NAME']]??null;if(!$e||$e['table']!==$r['EVENT_OBJECT_TABLE']||$e['event']!==$r['EVENT_MANIPULATION']||$e['body']!==$r['ACTION_STATEMENT']||$r['ACTION_TIMING']!=='BEFORE'||$r['DEFINER']!==$definer->query('SELECT CURRENT_USER()')->fetchColumn())throw new \RuntimeException('UAT6_GUARD_DEFINITION_REJECTED');}
    }
    public static function migrate(PDO $installer,PDO $definer,string $runtime,string $action,?array $production = null):array
    {
        $schema=(string)$installer->query('SELECT DATABASE()')->fetchColumn();
        if(PHP_SAPI!=='cli'||!in_array($action,['up','down'],true))throw new \RuntimeException('UAT6_MIGRATION_SCOPE_REJECTED');
        if ($schema === Uat6Release::PRODUCTION_SCHEMA) {
            if ($action !== 'up' || $production === null || self::enabled()) {
                throw new \RuntimeException('UAT6_PRODUCTION_MIGRATION_SCOPE_REJECTED');
            }
            Uat6Release::verifyProduction($production);
            $proof = CumulativeProduction::privateEvidence($production, 'cumulativeEvidence');
            if ($runtime.'@localhost' !== $proof['accounts']['runtime']
                || ($production['account'] ?? null) !== $proof['accounts']['runtime']
                || CleanInitialization::target($installer) !== $proof['targetHash']
                || CleanInitialization::target($definer) !== $proof['targetHash']
                || $installer->query('SELECT state FROM upms_production_migrations WHERE id=1')->fetchColumn() !== CumulativeProduction::READY
                || !MoneyAccountCreation::enabled() || !SharedMoneyAccountCreation::enabled()) {
                throw new \RuntimeException('UAT6_PRODUCTION_BASE_REJECTED');
            }
            CumulativeInitialization::verifyInstalled($installer, $definer, $proof['accounts']);
        } elseif ($production !== null || !preg_match('/^(?:upms_test_php_money_[0-9]+(?:_restore)?|upms_stage_[56])$/D',$schema)) {
            throw new \RuntimeException('UAT6_MIGRATION_SCOPE_REJECTED');
        }
        if($definer->query('SELECT DATABASE()')->fetchColumn()!==$schema)throw new \RuntimeException('UAT6_DEFINER_SCOPE_REJECTED');
        if($action==='down'){
            if($installer->query("SELECT COUNT(*) FROM v1_documents WHERE kind IN('STOCK_SCRAP','CLIENT_CHEQUE_RETURN','VENDOR_CHEQUE_RETURN') OR JSON_UNQUOTE(JSON_EXTRACT(payload,'$.vendorChequeVersion'))='uat6-v1'")->fetchColumn())throw new \RuntimeException('UAT6_DOWN_REQUIRES_NO_EXTENSION_POSTINGS');
            foreach(array_keys(self::plan())as$t)if($t!=='uat6_migrations'&&(int)$installer->query('SELECT COUNT(*) FROM `'.$t.'`')->fetchColumn()!==0)throw new \RuntimeException('UAT6_DOWN_REQUIRES_EMPTY_EXTENSION');
            $prior=json_decode($installer->query("SELECT grants_before FROM uat6_migrations WHERE version='uat6-v1'")->fetchColumn(),true,32,JSON_THROW_ON_ERROR);
            foreach(Uat6Access::GRANTS as$role=>$permissions)foreach($permissions as$permission)if(!in_array([$role,$permission],$prior,true))$installer->prepare('DELETE FROM role_permissions WHERE role_code=? AND permission_code=?')->execute([$role,$permission]);
            foreach(Uat6Access::permissions()as$permission){$installer->prepare('DELETE FROM role_permissions WHERE role_code=\'administrator\' AND permission_code=?')->execute([$permission]);$installer->prepare('DELETE FROM permissions WHERE code=?')->execute([$permission]);}
            foreach(self::guards($runtime)as$name=>$r)$definer->exec('DROP TRIGGER `'.$name.'`');foreach(array_reverse(array_keys(self::plan()))as$t)$installer->exec('DROP TABLE `'.$t.'`');return['passed'=>true,'action'=>'down'];
        }
        foreach(array_keys(self::plan())as$t){$q=$installer->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$q->execute([$t]);if($q->fetchColumn())throw new \RuntimeException('UAT6_PARTIAL_MIGRATION_REVIEW_REQUIRED');}
        foreach(self::plan()as$ddl)$installer->exec($ddl);
        $prior=$installer->query('SELECT role_code,permission_code FROM role_permissions ORDER BY role_code,permission_code')->fetchAll(PDO::FETCH_NUM);
        foreach(Uat6Access::permissions()as$permission){$installer->prepare('INSERT INTO permissions(code) VALUES(?)')->execute([$permission]);$installer->prepare('INSERT INTO role_permissions VALUES(\'administrator\',?)')->execute([$permission]);}
        foreach(Uat6Access::GRANTS as$role=>$permissions)foreach($permissions as$permission)$installer->prepare('INSERT IGNORE INTO role_permissions VALUES(?,?)')->execute([$role,$permission]);
        foreach(self::guards($runtime)as$name=>$r)$definer->exec('CREATE TRIGGER `'.$name.'` BEFORE '.$r['event'].' ON `'.$r['table'].'` FOR EACH ROW '.$r['body']);
        self::verifyGuards($definer,$runtime);
        $installer->prepare('INSERT INTO uat6_migrations VALUES(?,?,?,UTC_TIMESTAMP(6))')->execute([self::VERSION,self::hash(),BusinessCommand::json($prior)]);
        $identity=$installer->query('SELECT DATABASE() schema_name,@@server_id server_id,@@hostname server_hostname,VERSION() version')->fetch(PDO::FETCH_ASSOC);$hashes=[];foreach(self::plan()as$t=>$ddl)$hashes[$t]=hash('sha256',CleanInitialization::normalize($installer->query('SHOW CREATE TABLE `'.$t.'`')->fetch(PDO::FETCH_NUM)[1]));
        return['passed'=>true,'version'=>self::VERSION,'planHash'=>self::hash(),'targetActualHash'=>StagingIdentityTransition::fingerprint($identity),'runtime'=>$runtime.'@localhost','tableHashes'=>$hashes,'guardHash'=>hash('sha256',BusinessCommand::json(self::guards($runtime))),'tables'=>count(self::plan()),'guards'=>count(self::guards($runtime))];
    }
}
