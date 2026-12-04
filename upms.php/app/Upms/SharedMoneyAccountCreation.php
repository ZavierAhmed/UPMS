<?php
declare(strict_types=1);
namespace App\Upms;
use PDO;

/** Shared-hosting workflow. HMAC evidence is application integrity, not SQL authorization. */
final class SharedMoneyAccountCreation
{
    public static function enabled(): bool { return config('upms.money_account_creation_driver','routine') === 'php'; }
    public static function guard(string $runtime): string
    {
        if (!preg_match('/^[a-z0-9_]+$/D',$runtime)) { throw new \RuntimeException('ACCOUNT_RUNTIME_INVALID'); }
        return "BEGIN IF SUBSTRING_INDEX(USER(),'@',1)='$runtime' AND (NEW.code NOT REGEXP '^AC_[A-F0-9]{32}$' OR CHAR_LENGTH(TRIM(NEW.name))<1 OR CHAR_LENGTH(NEW.name)>150 OR NEW.name REGEXP '[[:cntrl:]]' OR EXISTS(SELECT 1 FROM money_accounts a WHERE TRIM(a.name)=TRIM(NEW.name) AND a.type=NEW.type) OR NOT EXISTS(SELECT 1 FROM v1_audit e JOIN users u ON u.id=e.actor_id JOIN user_roles r ON r.user_id=u.id AND r.role_code='administrator' WHERE u.enabled=1 AND e.action='money.account.created' AND e.reference=CONCAT('MA-CREATE:',NEW.id) AND JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.id'))=CAST(NEW.id AS CHAR) AND BINARY JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.code'))=BINARY NEW.code AND BINARY JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.name'))=BINARY NEW.name AND BINARY JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.type'))=BINARY NEW.type AND CHAR_LENGTH(JSON_UNQUOTE(JSON_EXTRACT(e.reason,'$.signature')))=64)) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='UPMS_MONEY_PROTECTED'; END IF; END";
    }
    public static function proof(PDO $pdo,bool $reader=false): array
    {
        $path=config('upms.money_account_creation_evidence');$pin=config('upms.money_account_creation_evidence_sha256');
        if (!MoneyAccountCreation::enabled()||!is_string($path)||!is_file($path)||is_link($path)||(PHP_OS_FAMILY!=='Windows'&&(fileperms($path)&0077))||!is_string($pin)||!hash_equals($pin,hash_file('sha256',$path))) { throw new \RuntimeException('ACCOUNT_CREATION_PROOF_REQUIRED'); }
        $p=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
        if (($p['driver']??'')!=='php-hmac-v1'||($p['passed']??false)!==true||($p['targetHash']??'')!==CleanInitialization::target($pdo)||($p['guardHash']??'')!==hash('sha256',self::guard(explode('@',$p['runtime']??'')[0]))||(!$reader&&$pdo->query('SELECT CURRENT_USER()')->fetchColumn()!==$p['runtime'])) { throw new \RuntimeException('ACCOUNT_CREATION_PROOF_REJECTED'); }
        $key=$p['keyFile']??'';$root=realpath(dirname($path));$real=is_string($key)?realpath($key):false;
        $profile=config('upms.production_profile');
        if (is_string($profile)&&$profile!=='') {
            $private=json_decode(file_get_contents($profile),true,32,JSON_THROW_ON_ERROR)['privateRoot']??null;
            if ($root!==realpath((string)$private)) { throw new \RuntimeException('ACCOUNT_PRIVATE_KEY_LOCATION_REJECTED'); }
        }
        if (!$real||is_link($key)||dirname($real)!==$root||!is_file($real)||(PHP_OS_FAMILY!=='Windows'&&(fileperms($real)&0077))||strlen(file_get_contents($real))!==32||!hash_equals($p['keySha256']??'',hash_file('sha256',$real))) { throw new \RuntimeException('ACCOUNT_SIGNING_KEY_REJECTED'); }
        if (!$reader) foreach($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $g) { if(preg_match('/ALL PRIVILEGES|WITH GRANT OPTION|CREATE|ALTER|DROP|TRIGGER|EXECUTE/',$g)) { throw new \RuntimeException('ACCOUNT_RUNTIME_PRIVILEGES_REJECTED'); } }
        return $p;
    }
    public static function create(Database $db,object $input,array $user,string $key,string $session): array
    {
        $p=MoneyAccountCreation::input($input);$pdo=$db->pdo();$proof=self::proof($pdo);
        if (!$pdo->inTransaction()||!preg_match('/^[a-f0-9-]{36}$/D',strtolower($key))) { throw new \RuntimeException('ACCOUNT_TRANSACTION_REQUIRED'); }
        $db->one('SELECT id FROM identity_guard WHERE id=1 FOR UPDATE');
        $active=$db->one("SELECT u.id FROM sessions s JOIN users u ON u.id=s.user_id JOIN user_roles r ON r.user_id=u.id WHERE s.token_hash=? AND s.user_id=? AND s.revoked=0 AND s.idle_expires>UNIX_TIMESTAMP(CURRENT_TIMESTAMP(3))*1000 AND s.absolute_expires>UNIX_TIMESTAMP(CURRENT_TIMESTAMP(3))*1000 AND u.enabled=1 AND r.role_code='administrator' AND JSON_UNQUOTE(JSON_EXTRACT(s.data,'$.authVersion'))=u.authorization_version",[$session,$user['id']]);
        if (!$active) { throw new ApiError(403,'ACCOUNT_ADMIN_REQUIRED'); }
        if ($db->one('SELECT id FROM money_accounts WHERE TRIM(name)=? AND type=?',[$p['name'],$p['type']])) { throw new ApiError(409,'ACCOUNT_DUPLICATE',['name'=>'An account with this name and type already exists.']); }
        $id=(string)$pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM money_accounts')->fetchColumn();$key=strtolower($key);$code='AC_'.strtoupper(str_replace('-','',$key));$time=BusinessCommand::timestamp();
        $a=['id'=>$id,'code'=>$code,'name'=>$p['name'],'type'=>$p['type'],'key'=>$key,'actor'=>(string)$user['id'],'createdAt'=>$time,'target'=>$proof['targetHash']];
        $a['signature']=hash_hmac('sha256',BusinessCommand::canonical((object)$a),file_get_contents($proof['keyFile']));
        $db->execute('INSERT INTO v1_audit(actor_id,action,reference,reason,created_at) VALUES(?,?,?,?,?)',[$user['id'],'money.account.created','MA-CREATE:'.$id,BusinessCommand::json($a),$time]);
        $db->execute('INSERT INTO money_accounts(id,code,name,type) VALUES(?,?,?,?)',[$id,$code,$p['name'],$p['type']]);
        return ['id'=>$id,'created'=>true,'openingVerified'=>false];
    }
    public static function baseline(PDO $pdo,array $accounts): array
    {
        $p=self::proof($pdo,true);$all=$pdo->query('SELECT id,code,name,type FROM money_accounts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);$created=[];$keys=[];
        foreach($pdo->query("SELECT * FROM v1_audit WHERE action='money.account.created' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $e) {
            $a=json_decode($e['reason'],true,32,JSON_THROW_ON_ERROR);$sig=$a['signature']??'';unset($a['signature']);
            if (array_keys($a)!==['id','code','name','type','key','actor','createdAt','target']||!is_string($sig)||!hash_equals(hash_hmac('sha256',BusinessCommand::canonical((object)$a),file_get_contents($p['keyFile'])),$sig)||$a['target']!==$p['targetHash']||$a['actor']!==(string)$e['actor_id']||$a['createdAt']!==$e['created_at']||$e['reference']!=='MA-CREATE:'.$a['id']||!preg_match('/^[a-f0-9-]{36}$/D',$a['key'])||$a['code']!=='AC_'.strtoupper(str_replace('-','',$a['key']))||isset($created[$a['code']])||isset($keys[$a['key']])) { throw new \RuntimeException('ACCOUNT_SIGNED_AUDIT_REJECTED'); }
            MoneyAccountCreation::input((object)['name'=>$a['name'],'type'=>$a['type']]);
            $row=array_values(array_filter($all,fn($r)=>(string)$r['id']===$a['id']))[0]??null;
            if (!$row||$row['code']!==$a['code']||$row['name']!==$a['name']||$row['type']!==$a['type']) { throw new \RuntimeException('ACCOUNT_AUDIT_IDENTITY_REJECTED'); }
            $created[$a['code']]=true;$keys[$a['key']]=true;
        }
        $original=array_values(array_filter($all,fn($a)=>!isset($created[$a['code']])));
        $original=array_map(fn($r)=>['id'=>(string)$r['id'],'code'=>$r['code'],'name'=>$r['name'],'type'=>$r['type']],$original);
        if ($original!==$p['baselineAccounts']) { throw new \RuntimeException('ACCOUNT_BASELINE_IDENTITY_REJECTED'); }
        return array_values(array_filter($accounts,fn($a)=>!isset($created[$a['code']])));
    }
    /** Private CLI only. Does not install DDL or grant privileges. */
    public static function attest(PDO $pdo,string $runtime,string $keyFile): array
    {
        if (PHP_SAPI!=='cli'||!preg_match('/^[a-z0-9_]+@localhost$/D',$runtime)||!is_file($keyFile)||strlen(file_get_contents($keyFile))!==32) { throw new \RuntimeException('ACCOUNT_PRIVATE_ATTESTATION_REQUIRED'); }
        $rows=$pdo->query('SELECT id,code,name,type FROM money_accounts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $rows=array_map(fn($r)=>['id'=>(string)$r['id'],'code'=>$r['code'],'name'=>$r['name'],'type'=>$r['type']],$rows);
        return ['passed'=>true,'driver'=>'php-hmac-v1','targetHash'=>CleanInitialization::target($pdo),'runtime'=>$runtime,'guardHash'=>hash('sha256',self::guard(explode('@',$runtime)[0])),'baselineAccounts'=>$rows,'keyFile'=>$keyFile,'keySha256'=>hash_file('sha256',$keyFile)];
    }
}
