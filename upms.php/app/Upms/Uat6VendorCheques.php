<?php
declare(strict_types=1);
namespace App\Upms;

/** Full-instrument confirmed-clearance policy. Forwarding never creates cash/bank legs. */
final class Uat6VendorCheques
{
    public function __construct(private readonly Database $db){}
    private static function fields(object $input,array $required,array $optional=[]):array
    {
        $p=get_object_vars($input);if(array_diff(array_keys($p),[...$required,...$optional])||array_diff($required,array_keys($p)))throw new ApiError(400,'VENDOR_CHEQUE_INPUT_INVALID');return$p;
    }
    private static function text(mixed $v,string $field,int $min=1,int $max=500):string
    {
        if(!is_string($v)||mb_strlen(trim($v))<$min||mb_strlen($v)>$max||preg_match('/[\x00-\x1F\x7F]/u',$v))V1Input::field($field,'Enter valid '.$field.'.');return trim($v);
    }
    private static function date(mixed $s,bool $future=false):string
    {
        V1Input::reportFilters(['from'=>$s]);if(!$future&&$s>SimpleV1::today())throw new ApiError(400,'FUTURE_DATE_NOT_ALLOWED');return$s;
    }
    public static function shape(array $p):bool
    {
        return Uat6Schema::enabled()&&($p['vendorChequeVersion']??'')===Uat6Schema::VERSION&&in_array($p['method']??'',['CHEQUE_ISSUED','CHEQUE_FORWARDED'],true)&&isset($p['vendorChequeSource']['id'],$p['vendorChequeSource']['stage']);
    }
    private function instrument(string $id):array {$c=$this->db->one('SELECT * FROM uat6_vendor_cheques WHERE id=?',[$id]);if(!$c)throw new ApiError(404,'VENDOR_CHEQUE_NOT_FOUND');return$c;}
    private function latest(string $id):?array {return$this->db->one('SELECT * FROM uat6_vendor_cheque_events WHERE cheque_id=? ORDER BY id DESC LIMIT 1',[$id]);}
    private function emit(array $c,string $type,array $p,array $user,?string $vendor=null,?string $client=null):array
    {
        $last=$this->latest((string)$c['id']);$e=['cheque_id'=>(string)$c['id'],'type'=>$type,'date'=>$p['date'],'reason'=>$p['reason'],'evidence'=>$p['evidence']??'','vendor_document_id'=>$vendor,'client_document_id'=>$client,'actor_id'=>$user['id'],'previous_hash'=>$last['payload_hash']??str_repeat('0',64),'created_at'=>BusinessCommand::timestamp()];
        $e['payload_hash']=hash('sha256',Cheques::hash($c).BusinessCommand::canonical((object)$e));$keys=array_keys($e);$this->db->execute('INSERT INTO uat6_vendor_cheque_events (`'.implode('`,`',$keys).'`) VALUES('.implode(',',array_fill(0,count($keys),'?')).')',array_values($e));
        return['id'=>(string)$c['id'],'eventId'=>(string)$this->db->pdo()->lastInsertId(),'state'=>$type,'vendorDocumentId'=>$vendor,'clientDocumentId'=>$client,'vendorChequeVersion'=>Uat6Schema::VERSION];
    }
    public function register(object $input,array $user):array
    {
        Cheques::permit($user,'receive');Uat6Schema::ready($this->db);Uat6Schema::requireWrites();
        $p=self::fields($input,['mode','vendorId','date','ledgerType','reason'],['clientChequeId','bankAccountId','number','chequeDate','amount','clientLedgerType','reference']);
        if(!in_array($p['mode'],['ISSUED','FORWARDED'],true)||!in_array($p['ledgerType'],['GST','NON_GST','UNCLASSIFIED'],true))throw new ApiError(400,'VENDOR_CHEQUE_MODE_INVALID');$p['date']=self::date($p['date']);$p['reason']=self::text($p['reason'],'reason',3);
        $vendor=$this->db->one("SELECT * FROM v1_parties WHERE id=? AND kind='VENDOR' AND active=1",[$p['vendorId']]);if(!$vendor)throw new ApiError(400,'VENDOR_REQUIRED');
        $client=null;$bank=null;$source=null;$reference=isset($p['reference'])?self::text($p['reference'],'reference',3,100):'VC-'.strtoupper(str_replace('-','',(string)\Illuminate\Support\Str::uuid()));
        if($p['mode']==='FORWARDED'){
            if(isset($p['bankAccountId'],$p['amount'])||isset($p['bankAccountId'])||isset($p['amount'])||isset($p['number'])||isset($p['chequeDate']))throw new ApiError(400,'FORWARDED_INSTRUMENT_IS_AUTHORITATIVE');
            $source=$this->db->one('SELECT * FROM cheque_instruments WHERE id=?',[$p['clientChequeId']??null]);if(!$source||$this->db->one('SELECT id FROM uat6_vendor_cheques WHERE client_cheque_id=?',[$source['id']])||($this->db->one('SELECT type FROM cheque_events WHERE cheque_id=? ORDER BY ordinal DESC LIMIT 1',[$source['id']])['type']??'')!=='RECEIVED'||$this->db->one('SELECT id FROM cheque_clearances WHERE cheque_id=?',[$source['id']]))throw new ApiError(409,'CHEQUE_NOT_ELIGIBLE_FOR_FORWARDING');
            if(!in_array($p['clientLedgerType']??'', ['GST','NON_GST','UNCLASSIFIED'],true))throw new ApiError(400,'CLIENT_LEDGER_REQUIRED');if($p['date']<$source['received_date'])throw new ApiError(400,'CHEQUE_FORWARD_DATE_INVALID');
            $client=(string)$source['id'];$amount=$source['amount'];$number=$source['number'];$chequeDate=$source['cheque_date'];
        }else{
            if(isset($p['clientChequeId'])||isset($p['clientLedgerType']))throw new ApiError(400,'ISSUED_INSTRUMENT_INPUT_INVALID');$bank=$p['bankAccountId']??null;$account=$this->db->one("SELECT id,name FROM money_accounts WHERE id=? AND type='BANK'",[$bank]);if(!$account)throw new ApiError(400,'CHEQUE_BANK_ACCOUNT_REQUIRED');
            $amount=Exact::money(Exact::cents(self::text($p['amount']??null,'amount',1,20)));$number=ltrim(self::text($p['number']??null,'number',1,30),'0');if(!preg_match('/^[1-9][0-9]{0,29}$/D',$number))throw new ApiError(400,'CHEQUE_NUMBER_INVALID');$chequeDate=self::date($p['chequeDate']??null,true);
            if($this->db->one('SELECT id FROM uat6_vendor_cheques WHERE bank_account_id=? AND cheque_number=?',[$bank,$number]))throw new ApiError(409,'DUPLICATE_COMPANY_CHEQUE');
        }
        $snapshot=['vendor'=>['id'=>(string)$vendor['id'],'name'=>$vendor['name'],'version'=>$vendor['version']],'sourceClient'=>$source?json_decode($source['client_snapshot'],true):null,'bankName'=>$account['name']??null];
        $this->db->execute('INSERT INTO uat6_vendor_cheques(reference,mode,vendor_id,client_cheque_id,bank_account_id,cheque_number,cheque_date,issued_date,amount,ledger_type,client_ledger_type,snapshot,actor_id,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$reference,$p['mode'],$p['vendorId'],$client,$bank,$number,$chequeDate,$p['date'],$amount,$p['ledgerType'],$p['clientLedgerType']??'UNCLASSIFIED',BusinessCommand::json($snapshot),$user['id'],BusinessCommand::timestamp()]);
        $c=$this->instrument((string)$this->db->pdo()->lastInsertId());return$this->emit($c,'PENDING',$p,$user);
    }
    public function validatePayment(array $p):void
    {
        if(!self::shape($p))throw new ApiError(403,'VENDOR_CHEQUE_LIFECYCLE_REQUIRED');$c=$this->instrument((string)$p['vendorChequeSource']['id']);$e=$this->latest((string)$c['id']);$return=$p['vendorChequeSource']['stage']==='RETURN';
        if(!$e||$e['type']!==($return?'CLEARED':'PENDING')||$p['date']<$e['date']||$p['date']<$c['cheque_date']||Exact::money(Exact::cents($p['amount']))!==$c['amount']||$p['method']!==($c['mode']==='ISSUED'?'CHEQUE_ISSUED':'CHEQUE_FORWARDED'))throw new ApiError(409,'VENDOR_CHEQUE_SETTLEMENT_MISMATCH');
        $client=$this->db->one('SELECT client_id FROM cheque_instruments WHERE id=?',[$c['client_cheque_id']]);$clientKind=in_array($p['kind'],['CLIENT_PAYMENT','CLIENT_CHEQUE_RETURN'],true);$party=$clientKind?($client['client_id']??null):$c['vendor_id'];
        if(($p['ledgerType']??'UNCLASSIFIED')!==$c[$clientKind?'client_ledger_type':'ledger_type'])throw new ApiError(409,'VENDOR_CHEQUE_LEDGER_MISMATCH');
        if((string)$p['partyId']!==(string)$party||($clientKind&&$c['mode']!=='FORWARDED')||($c['mode']==='ISSUED'&&(string)($p['moneyAccountId']??'')!==(string)$c['bank_account_id'])||($c['mode']==='FORWARDED'&&isset($p['moneyAccountId'])))throw new ApiError(409,'VENDOR_CHEQUE_PARTY_OR_BANK_MISMATCH');
        if($return&&(string)($p['correctsId']??'')!==(string)$e[$clientKind?'client_document_id':'vendor_document_id'])throw new ApiError(409,'VENDOR_CHEQUE_REVERSAL_SOURCE_MISMATCH');
    }
    private function settle(array $c,string $kind,string $party,string $class,string $date,array $user,array $control,BusinessCommand $commands,?string $original=null):string
    {
        $return=$original!==null;$source=['id'=>(string)$c['id'],'stage'=>$return?'RETURN':'CLEAR'];
        $p=(object)['kind'=>$kind,'date'=>$date,'partyId'=>$party,'ledgerType'=>$class,'amount'=>$c['amount'],'method'=>$c['mode']==='ISSUED'?'CHEQUE_ISSUED':'CHEQUE_FORWARDED','reference'=>$c['reference'].($return?'-RETURN':''),'reason'=>$return?'Confirmed cheque return; original settlements retained':'Confirmed full-instrument cheque clearance','remarks'=>'Cheque '.$c['cheque_number']];if($original)$p->correctsId=$original;if($c['mode']==='ISSUED')$p->moneyAccountId=(string)$c['bank_account_id'];
        $documents=new Documents($this->db,new BusinessRecords($this->db),$commands);$d=$documents->draft($user,$control,$p,null,null,$source);$documents->post($user,$control,(object)['version'=>1],$d['id'],true,true);return$d['id'];
    }
    public function transition(string $id,string $type,object $input,array $user,array $control,BusinessCommand $commands):array
    {
        Uat6Schema::ready($this->db);Uat6Schema::requireWrites();Cheques::permit($user,$type==='CLEARED'?'clear':'dispose');$p=self::fields($input,['date','reason','evidence','approved'],['selfApprovalReason']);$p['date']=self::date($p['date']);$p['reason']=self::text($p['reason'],'reason',3);$p['evidence']=self::text($p['evidence'],'evidence',10,1000);if($p['approved']!==true)throw new ApiError(400,'CHEQUE_APPROVAL_REQUIRED');
        $c=$this->instrument($id);$last=$this->latest($id);if(!in_array($type,['CLEARED','RETURNED'],true)||!$last||!in_array($last['type'],$type==='CLEARED'?['PENDING']:['PENDING','CLEARED'],true))throw new ApiError(409,'VENDOR_CHEQUE_INVALID_TRANSITION');if($p['date']<$last['date'])throw new ApiError(400,'CHEQUE_DATE_BEFORE_PREVIOUS_EVENT');
        (new Cheques($this->db))->requireReconciled();$vendor=$client=null;
        if($type==='CLEARED'){
            if($p['date']<$c['cheque_date'])throw new ApiError(400,'CHEQUE_CLEARANCE_DATE_INVALID');
            if($this->db->one('SELECT id FROM uat6_vendor_cheque_events WHERE cheque_id=? AND actor_id=?',[$id,$user['id']])){
                if(!in_array('administrator',$user['roles'],true)||mb_strlen($p['selfApprovalReason']??'')<10)throw new ApiError(403,'CHEQUE_SEPARATE_APPROVAL_REQUIRED');
                $p['evidence'].='; Self-approval justification: '.self::text($p['selfApprovalReason'],'selfApprovalReason',10,500);if(mb_strlen($p['evidence'])>1000)V1Input::field('evidence','Combined clearance evidence and self-approval justification must fit within 1000 characters.');
            }
            $parties=[[(string)$c['vendor_id'],$c['ledger_type'],'VENDOR']];if($c['mode']==='FORWARDED'){$instrument=$this->db->one('SELECT * FROM cheque_instruments WHERE id=?',[$c['client_cheque_id']]);if(($this->db->one('SELECT type FROM cheque_events WHERE cheque_id=? ORDER BY ordinal DESC LIMIT 1',[$c['client_cheque_id']])['type']??'')!=='RECEIVED')throw new ApiError(409,'FORWARDED_CHEQUE_CUSTODY_CHANGED');$parties[]=[(string)$instrument['client_id'],$c['client_ledger_type'],'CLIENT'];}
            foreach($parties as[$party,$class,$kind]){$l=(new SimpleV1($this->db))->ledger($party,['ledgerType'=>$class]);$balance=Exact::cents($l['closing'],signed:true,zero:true);if(!$l['verified']||($kind==='VENDOR'?$balance->negated():$balance)->compareTo(Exact::cents($c['amount']))<0)throw new ApiError(409,'CHEQUE_EXCEEDS_CLASSIFIED_OUTSTANDING');if($this->db->one("SELECT id FROM v1_documents WHERE party_id=? AND status='POSTED' AND date>?",[$party,$p['date']]))throw new ApiError(409,'CHEQUE_BACKDATED_RECOGNITION');}
            $vendor=$this->settle($c,'VENDOR_PAYMENT',(string)$c['vendor_id'],$c['ledger_type'],$p['date'],$user,$control,$commands);
            if($c['mode']==='FORWARDED')$client=$this->settle($c,'CLIENT_PAYMENT',(string)$instrument['client_id'],$c['client_ledger_type'],$p['date'],$user,$control,$commands);
        }elseif($last['type']==='CLEARED'){
            Cheques::permit($user,'dishonour');$vendor=$this->settle($c,'VENDOR_CHEQUE_RETURN',(string)$c['vendor_id'],$c['ledger_type'],$p['date'],$user,$control,$commands,(string)$last['vendor_document_id']);
            if($c['mode']==='FORWARDED'){$instrument=$this->db->one('SELECT client_id FROM cheque_instruments WHERE id=?',[$c['client_cheque_id']]);$client=$this->settle($c,'CLIENT_CHEQUE_RETURN',(string)$instrument['client_id'],$c['client_ledger_type'],$p['date'],$user,$control,$commands,(string)$last['client_document_id']);}
        }
        $result=$this->emit($c,$type,$p,$user,$vendor,$client);(new Cheques($this->db))->requireReconciled();if(!$this->reconcile()['matched'])throw new ApiError(409,'VENDOR_CHEQUE_RECONCILIATION_FAILED');return$result;
    }
    public function listing():array
    {
        $records=$this->db->rows('SELECT * FROM uat6_vendor_cheques ORDER BY id DESC');foreach($records as&$c){$c['id']=(string)$c['id'];$c['snapshot']=json_decode($c['snapshot'],true);$c['events']=$this->db->rows('SELECT * FROM uat6_vendor_cheque_events WHERE cheque_id=? ORDER BY id',[$c['id']]);$c['state']=$c['events']?end($c['events'])['type']:'INCONSISTENT';}unset($c);
        $eligible=$this->db->rows("SELECT c.id,c.number,c.amount,c.cheque_date,c.client_snapshot,b.name bank FROM cheque_instruments c JOIN cheque_issuing_banks b ON b.id=c.issuing_bank_id WHERE (SELECT e.type FROM cheque_events e WHERE e.cheque_id=c.id ORDER BY ordinal DESC LIMIT 1)='RECEIVED' AND NOT EXISTS(SELECT 1 FROM uat6_vendor_cheques v WHERE v.client_cheque_id=c.id) ORDER BY c.id");foreach($eligible as&$c){$c['id']=(string)$c['id'];$c['clientName']=json_decode($c['client_snapshot'],true)['name'];unset($c['client_snapshot']);}return['records'=>$records,'eligible'=>$eligible,'policy'=>'Confirmed clearance only; direct forwarding creates no cash/bank movement.'];
    }
    public function reconcile():array
    {
        $rows=[];foreach(['uat6_vendor_cheques','uat6_vendor_cheque_events','v1_documents','cheque_instruments','money_batches']as$table)$rows[$table]=$this->db->rows('SELECT * FROM `'.$table.'` ORDER BY id');return self::inspect($rows);
    }
    public static function inspect(array $rows):array
    {
        $docs=array_column($rows['v1_documents'],null,'id');$instruments=array_column($rows['cheque_instruments'],null,'id');$errors=[];$seen=[];
        usort($rows['uat6_vendor_cheque_events'],fn($a,$b)=>\Brick\Math\BigInteger::of((string)$a['id'])->compareTo((string)$b['id']));
        foreach($rows['uat6_vendor_cheques']as$c){$last=null;$hash=str_repeat('0',64);foreach(array_values(array_filter($rows['uat6_vendor_cheque_events'],fn($event)=>(string)$event['cheque_id']===(string)$c['id']))as$e){$data=$e;$given=$data['payload_hash'];unset($data['id'],$data['payload_hash']);$data=array_map(fn($v)=>$v===null?null:(string)$v,$data);$check=hash('sha256',Cheques::hash($c).BusinessCommand::canonical((object)$data));
                if($given!==$check||$e['previous_hash']!==$hash||!in_array($last['type']??null,match($e['type']){'PENDING'=>[null],'CLEARED'=>['PENDING'],'RETURNED'=>['PENDING','CLEARED'],default=>[]},true)||$e['date']<($last['date']??$c['issued_date']))$errors[]='EVENT_CHAIN:'.$e['id'];
                $financial=$e['type']==='CLEARED'||($e['type']==='RETURNED'&&($last['type']??'')==='CLEARED');
                foreach(['vendor_document_id','client_document_id']as$key){$client=$key==='client_document_id';$required=$financial&&(!$client||$c['mode']==='FORWARDED');$id=$e[$key];if(!$required){if($id!==null)$errors[]='UNEXPECTED_SETTLEMENT:'.$e['id'];continue;}$d=$id?($docs[$id]??null):null;$p=$d?SimpleV1::payload($d):[];$source=$client?($instruments[$c['client_cheque_id']]??null):null;$kind=($client?'CLIENT':'VENDOR').($e['type']==='CLEARED'?'_PAYMENT':'_CHEQUE_RETURN');
                    if(!$d||isset($seen[$id])||$d['status']!=='POSTED'||$d['kind']!==$kind||$d['total']!==$c['amount']||$d['date']!==$e['date']||(string)$d['party_id']!==(string)($client?$source['client_id']:$c['vendor_id'])||($p['vendorChequeSource']['id']??'')!==(string)$c['id']||($p['method']??'')!==($c['mode']==='ISSUED'?'CHEQUE_ISSUED':'CHEQUE_FORWARDED')||($p['vendorChequeSource']['stage']??'')!==($e['type']==='CLEARED'?'CLEAR':'RETURN')||($e['type']==='RETURNED'&&(string)$d['corrects_id']!==(string)$last[$key]))$errors[]='SETTLEMENT:'.$e['id'];$seen[$id]=true;
                    if($d&&((string)$d['actor_id']!==(string)$e['actor_id']||($p['ledgerType']??'UNCLASSIFIED')!==$c[$client?'client_ledger_type':'ledger_type']||($p['vendorChequeVersion']??'')!==Uat6Schema::VERSION))$errors[]='SETTLEMENT_IDENTITY:'.$e['id'];
                    $moves=array_values(array_filter($rows['money_batches'],fn($batch)=>$batch['source_type']==='DOCUMENT'&&$batch['source_ref']==='UPMS-DOC:'.$id));if(($c['mode']==='FORWARDED'&&$moves)||($c['mode']==='ISSUED'&&count($moves)!==1))$errors[]='MONEY_EFFECT:'.$e['id'];
                }$last=$e;$hash=$e['payload_hash'];}
            if(!$last)$errors[]='MISSING_PENDING:'.$c['id'];
        }
        foreach(array_filter($rows['v1_documents'],fn($document)=>$document['status']==='POSTED'&&(SimpleV1::payload($document)['vendorChequeVersion']??'')===Uat6Schema::VERSION)as$d)if(!isset($seen[$d['id']]))$errors[]='ORPHAN_SETTLEMENT:'.$d['id'];
        return['matched'=>!$errors,'findings'=>$errors];
    }
}
