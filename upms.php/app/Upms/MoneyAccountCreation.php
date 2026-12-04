<?php

declare(strict_types=1);
namespace App\Upms;
use PDO;

/** One definer operation. No new account DML or DDL grants are added to runtime. */
final class MoneyAccountCreation
{
    public const ROUTINE='upms_create_money_account';
    public static function enabled(): bool { return \Illuminate\Container\Container::getInstance()->bound('config') && (bool)config('upms.money_account_creation_enabled',false); }
    public static function available(): bool { return self::enabled() && (bool)config('upms.money_account_creation_writes_enabled',true); }
    public static function body(string $runtime): string
    {
        if (!preg_match('/^[a-z0-9_]+$/D',$runtime)) { throw new \RuntimeException('ACCOUNT_RUNTIME_INVALID'); }
        return trim(str_replace('{{runtime}}',$runtime,str_replace("\r\n","\n",file_get_contents(dirname(__DIR__,2).'/resources/money-account-create.sql'))));
    }
    public static function guard(string $runtime): string
    {
        if (SharedMoneyAccountCreation::enabled()) { return SharedMoneyAccountCreation::guard($runtime); }
        self::body($runtime);
        return "BEGIN DECLARE allowed INT DEFAULT 0; DECLARE CONTINUE HANDLER FOR SQLSTATE '42S02' SET allowed=0; IF SUBSTRING_INDEX(USER(),'@',1)='$runtime' THEN SELECT COUNT(*) INTO allowed FROM upms_money_account_capability c WHERE c.id=NEW.id AND BINARY c.code=BINARY NEW.code AND BINARY c.name=BINARY NEW.name AND BINARY c.type=BINARY NEW.type; IF allowed<>1 OR NOT EXISTS(SELECT 1 FROM v1_audit e WHERE e.action='money.account.created' AND e.reference=CONCAT('MA-CREATE:',NEW.id) AND JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.id'))=CAST(NEW.id AS CHAR) AND BINARY JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.code'))=BINARY NEW.code AND BINARY JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.name'))=BINARY NEW.name AND BINARY JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.type'))=BINARY NEW.type) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='UPMS_MONEY_PROTECTED'; END IF; END IF; END";
    }
    public static function input(object $input): array
    {
        if (array_diff(array_keys(get_object_vars($input)),['name','type']) || !is_string($input->name??null) || !is_string($input->type??null)) { throw new ApiError(400,'ACCOUNT_INPUT_INVALID'); }
        $name=V1Input::trim($input->name);
        if ($name===''||mb_strlen($name)>150||preg_match('/[\x00-\x1f\x7f]/u',$name)) { V1Input::field('name','Enter an account name of 1–150 characters.'); }
        if (!in_array($input->type,['CASH_HOLDER','BANK','CHEQUE_CUSTODY'],true)) { V1Input::field('type','Choose an existing account type.'); }
        return ['name'=>$name,'type'=>$input->type];
    }
    public static function create(Database $db,object $input,array $user,string $key,string $session): array
    {
        if (!self::available()) { throw new ApiError(503,'ACCOUNT_CREATION_NOT_ENABLED'); }
        if (!in_array('administrator',$user['roles'],true)) { throw new ApiError(403,'ACCOUNT_ADMIN_REQUIRED'); }
        if (SharedMoneyAccountCreation::enabled()) { return SharedMoneyAccountCreation::create($db,$input,$user,$key,$session); }
        $p=self::input($input);self::verify($db->pdo());
        try {
            $q=$db->pdo()->prepare('CALL '.self::ROUTINE.'(?,?,?,?,?)');$q->execute([strtolower($key),$user['id'],$session,$p['name'],$p['type']]);$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(),'ACCOUNT_DUPLICATE')) { throw new ApiError(409,'ACCOUNT_DUPLICATE',['name'=>'An account with this name and type already exists.'],'An account with this name and type already exists.'); }
            throw $e;
        }
        self::baseline($db->pdo(),$db->rows('SELECT code,name,type FROM money_accounts ORDER BY id'));
        return ['id'=>(string)$row['id'],'created'=>true,'openingVerified'=>false];
    }
    public static function validReceipt(object $r,array $command,array $audit): bool
    {
        $keys=array_keys(get_object_vars($r));sort($keys);
        if ($keys!==['created','id','openingVerified']||($r->created??null)!==true||($r->openingVerified??null)!==false||!is_string($r->id??null)||!preg_match('/^[1-9][0-9]{0,19}$/D',$r->id)) { return false; }
        $events=array_values(array_filter($audit,fn($e)=>$e['action']==='money.account.created'&&$e['reference']==='MA-CREATE:'.$r->id&&(string)$e['actor_id']===(string)$command['actor_id']));
        if (count($events)!==1) { return false; }
        try { $a=json_decode($events[0]['reason'],true,32,JSON_THROW_ON_ERROR);return ($a['id']??null)===$r->id&&($a['key']??null)===strtolower($command['key']); } catch(\Throwable) { return false; }
    }
    /** Private CLI migration; caller supplies the already authorized installer connection. */
    public static function install(PDO $pdo,string $runtime,string $definer,?array $previous = null): array
    {
        if (PHP_SAPI!=='cli'||!preg_match('/^[a-z0-9_]{1,32}$/D',$definer)) { throw new \RuntimeException('ACCOUNT_INSTALLER_REQUIRED'); }
        self::body($runtime);
        $schema=(string)$pdo->query('SELECT DATABASE()')->fetchColumn();
        if (!preg_match('/^[a-zA-Z0-9_]+$/D',$schema)) { throw new \RuntimeException('ACCOUNT_SCHEMA_INVALID'); }
        $guards=$pdo->query('SELECT TRIGGER_NAME,ACTION_STATEMENT,DEFINER FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() ORDER BY TRIGGER_NAME')->fetchAll(PDO::FETCH_ASSOC);
        $original=array_values(array_filter($guards,fn($r)=>$r['TRIGGER_NAME']==='upms32_money_accounts_insert'))[0]??null;
        if (!$original||!in_array($original['ACTION_STATEMENT'],[MoneyGuards::plan($runtime,false)['upms32_money_accounts_insert']['body'],self::guard($runtime)],true)) { throw new \RuntimeException('ACCOUNT_BASE_GUARD_REQUIRED'); }
        $installed=$original['ACTION_STATEMENT']===self::guard($runtime);
        if (!$installed && $pdo->query("SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_NAME='".self::ROUTINE."'")->fetchColumn()) { throw new \RuntimeException('ACCOUNT_PARTIAL_INSTALL_REVIEW_REQUIRED'); }
        $account="`$definer`@`localhost`";$scope='`'.str_replace('_','\\_',$schema).'`';
        if (!$installed) {
        $pdo->exec("CREATE USER $account IDENTIFIED BY '".bin2hex(random_bytes(32))."' ACCOUNT LOCK");
        $pdo->exec("GRANT CREATE TEMPORARY TABLES ON $scope.* TO $account");
        foreach (['users','user_roles','sessions','identity_guard','v1_control','money_accounts','v1_audit'] as $table) { $pdo->exec("GRANT SELECT ON `$schema`.`$table` TO $account"); }
        foreach (['money_accounts','v1_audit'] as $table) { $pdo->exec("GRANT INSERT ON `$schema`.`$table` TO $account"); }
        $pdo->exec("CREATE DEFINER=$account PROCEDURE ".self::ROUTINE."(IN p_key VARCHAR(36),IN p_actor BIGINT UNSIGNED,IN p_session CHAR(64),IN p_name VARCHAR(151),IN p_type VARCHAR(32)) MODIFIES SQL DATA SQL SECURITY DEFINER ".self::body($runtime));
        [$guardUser,$guardHost]=explode('@',$original['DEFINER'],2);
        foreach ([$guardUser,$guardHost] as $v) { if (!preg_match('/^[a-zA-Z0-9_.%]+$/D',$v)) { throw new \RuntimeException('ACCOUNT_GUARD_DEFINER_INVALID'); } }
        $pdo->exec("CREATE OR REPLACE DEFINER=`$guardUser`@`$guardHost` TRIGGER upms32_money_accounts_insert BEFORE INSERT ON money_accounts FOR EACH ROW ".self::guard($runtime));
        $pdo->exec("GRANT EXECUTE ON PROCEDURE `$schema`.".self::ROUTINE." TO `$runtime`@`localhost`");
        }
        if ($installed) {
            $current=$pdo->query('SHOW CREATE PROCEDURE '.self::ROUTINE)->fetch(PDO::FETCH_ASSOC)['Create Procedure'];$current=trim(str_replace("\r\n","\n",$current));
            if (!str_ends_with($current,self::body($runtime))) {
                $start=strpos($current,'BEGIN');$old=$start===false?'':substr($current,$start);
                if (!$previous||($previous['passed']??false)!==true||$previous['targetHash']!==CleanInitialization::target($pdo)||$previous['runtime']!==$runtime.'@localhost'||$previous['definer']!==$definer.'@localhost'||$previous['bodyHash']!==hash('sha256',$old)||$previous['guardHash']!==hash('sha256',self::guard($runtime))) { throw new \RuntimeException('ACCOUNT_ROUTINE_UPGRADE_PROOF_REQUIRED'); }
                $pdo->exec("CREATE OR REPLACE DEFINER=$account PROCEDURE ".self::ROUTINE."(IN p_key VARCHAR(36),IN p_actor BIGINT UNSIGNED,IN p_session CHAR(64),IN p_name VARCHAR(151),IN p_type VARCHAR(32)) MODIFIES SQL DATA SQL SECURITY DEFINER ".self::body($runtime));
                $pdo->exec("GRANT EXECUTE ON PROCEDURE `$schema`.".self::ROUTINE." TO `$runtime`@`localhost`");
            }
        }
        $pdo->exec("GRANT EXECUTE ON PROCEDURE `$schema`.".self::ROUTINE." TO $account");
        $after=$pdo->query('SELECT TRIGGER_NAME,ACTION_STATEMENT,DEFINER FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() ORDER BY TRIGGER_NAME')->fetchAll(PDO::FETCH_ASSOC);
        if (count($after)!==count($guards)) { throw new \RuntimeException('ACCOUNT_GUARD_COUNT_CHANGED'); }
        foreach ($after as $i=>$g) { if ($g['TRIGGER_NAME']==='upms32_money_accounts_insert') { if ($g['ACTION_STATEMENT']!==self::guard($runtime)||$g['DEFINER']!==$original['DEFINER']) { throw new \RuntimeException('ACCOUNT_INSERT_GUARD_INVALID'); } } elseif ($g!==$guards[$i]) { throw new \RuntimeException('ACCOUNT_UNRELATED_GUARD_CHANGED'); } }
        $q=$pdo->query('SHOW CREATE PROCEDURE '.self::ROUTINE)->fetch(PDO::FETCH_ASSOC);$definition=$q['Create Procedure'];
        if (!str_ends_with(trim(str_replace("\r\n","\n",$definition)),self::body($runtime))) { throw new \RuntimeException('ACCOUNT_ROUTINE_BODY_INVALID'); }
        $user=$pdo->query("SHOW CREATE USER $account")->fetch(PDO::FETCH_NUM);
        if (!str_contains($user[0],'ACCOUNT LOCK')) { throw new \RuntimeException('ACCOUNT_DEFINER_NOT_LOCKED'); }
        $heads=array_map(fn($g)=>explode(' TO ',$g)[0],$pdo->query("SHOW GRANTS FOR $account")->fetchAll(PDO::FETCH_COLUMN));sort($heads);
        if ($heads!==self::definerGrants($schema)) { throw new \RuntimeException('ACCOUNT_DEFINER_PRIVILEGES_REJECTED'); }
        return ['passed'=>true,'targetHash'=>CleanInitialization::target($pdo),'runtime'=>$runtime.'@localhost','definer'=>$definer.'@localhost','definerLocked'=>true,'definerPrivileges'=>$heads,'bodyHash'=>hash('sha256',self::body($runtime)),'guardHash'=>hash('sha256',self::guard($runtime)),'originalGuardHash'=>hash('sha256',MoneyGuards::plan($runtime,false)['upms32_money_accounts_insert']['body']),'guardDefiner'=>$original['DEFINER'],'totalGuards'=>count($after),'unrelatedGuardsUnchanged'=>true];
    }
    private static function definerGrants(string $schema): array
    {
        $heads=['GRANT USAGE ON *.*','GRANT CREATE TEMPORARY TABLES ON `'.str_replace('_','\\_',$schema).'`.*','GRANT EXECUTE ON PROCEDURE `'.$schema.'`.`'.self::ROUTINE.'`'];
        foreach (['users','user_roles','sessions','identity_guard','v1_control','money_accounts','v1_audit'] as $table) { $heads[]='GRANT SELECT'.(in_array($table,['money_accounts','v1_audit'],true)?', INSERT':'').' ON `'.$schema.'`.`'.$table.'`'; }
        sort($heads);return $heads;
    }
    // Maintenance readers validate the same proof; writes must use the bound runtime identity.
    public static function verify(PDO $pdo, bool $reader = false): array
    {
        if (SharedMoneyAccountCreation::enabled()) { return SharedMoneyAccountCreation::proof($pdo,$reader); }
        $path=config('upms.money_account_creation_evidence');$pin=config('upms.money_account_creation_evidence_sha256');
        if (!self::enabled()||!is_string($path)||!is_file($path)||is_link($path)||!is_string($pin)||!hash_equals($pin,hash_file('sha256',$path))) { throw new \RuntimeException('ACCOUNT_CREATION_PROOF_REQUIRED'); }
        $p=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);$actual=(string)$pdo->query('SELECT CURRENT_USER()')->fetchColumn();$runtime=$reader?($p['runtime']??''):$actual;$name=explode('@',$runtime)[0];
        if (($p['passed']??false)!==true||$p['targetHash']!==CleanInitialization::target($pdo)||$p['runtime']!==$runtime||$p['bodyHash']!==hash('sha256',self::body($name))||$p['guardHash']!==hash('sha256',self::guard($name))||($p['definerLocked']??false)!==true) { throw new \RuntimeException('ACCOUNT_CREATION_PROOF_REJECTED'); }
        $q=$pdo->prepare('SELECT DEFINER,SECURITY_TYPE,SQL_DATA_ACCESS,ROUTINE_DEFINITION FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_NAME=? AND ROUTINE_TYPE=\'PROCEDURE\'');$q->execute([self::ROUTINE]);$r=$q->fetch(PDO::FETCH_ASSOC);
        if (!$r||($r['ROUTINE_DEFINITION']!==null&&trim(str_replace("\r\n","\n",$r['ROUTINE_DEFINITION']))!==self::body($name))||$r['DEFINER']!==$p['definer']||$r['SECURITY_TYPE']!=='DEFINER'||$r['SQL_DATA_ACCESS']!=='MODIFIES SQL DATA') { throw new \RuntimeException('ACCOUNT_ROUTINE_REQUIRED'); }
        if (($p['definerPrivileges']??[])!==self::definerGrants((string)$pdo->query('SELECT DATABASE()')->fetchColumn())) { throw new \RuntimeException('ACCOUNT_DEFINER_PROOF_REJECTED'); }
        if (!$reader||$actual===$runtime) foreach ($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) { if (str_contains($grant,'CREATE TEMPORARY TABLES')||str_contains($grant,'ALL PRIVILEGES')||str_contains($grant,'WITH GRANT OPTION')) { throw new \RuntimeException('ACCOUNT_RUNTIME_PRIVILEGES_REJECTED'); } }
        return $p;
    }
    /** Keep the provisioned set hash; validate every new identity against immutable creation audit. */
    public static function baseline(PDO $pdo,array $accounts): array
    {
        if (!self::enabled()) { return $accounts; }
        if (SharedMoneyAccountCreation::enabled()) { return SharedMoneyAccountCreation::baseline($pdo,$accounts); }
        self::verify($pdo,true);$created=[];$keys=[];
        foreach ($pdo->query("SELECT * FROM v1_audit WHERE action='money.account.created' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $event) {
            $a=json_decode($event['reason'],true,32,JSON_THROW_ON_ERROR);
            if (array_keys($a)!==['id','code','name','type','key']||!preg_match('/^[a-f0-9-]{36}$/D',$a['key'])||$a['code']!=='AC_'.strtoupper(str_replace('-','',$a['key']))||$event['reference']!=='MA-CREATE:'.$a['id']||isset($created[$a['code']])||isset($keys[$a['key']])) { throw new \RuntimeException('ACCOUNT_AUDIT_REJECTED'); }
            self::input((object)['name'=>$a['name'],'type'=>$a['type']]);
            $q=$pdo->prepare('SELECT id,code,name,type FROM money_accounts WHERE id=?');$q->execute([$a['id']]);$row=$q->fetch(PDO::FETCH_ASSOC);
            if (!$row||(string)$row['id']!==$a['id']||$row['code']!==$a['code']||$row['name']!==$a['name']||$row['type']!==$a['type']) { throw new \RuntimeException('ACCOUNT_AUDIT_IDENTITY_REJECTED'); }
            $created[$a['code']]=true;$keys[$a['key']]=true;
        }
        return array_values(array_filter($accounts,fn($a)=>!isset($created[$a['code']])));
    }
}
