<?php
declare(strict_types=1);
namespace App\Upms;

/** Immutable document snapshots. No operational posting, master update, or money calls. */
final class StandaloneDocuments
{
    public function __construct(private readonly Database $db){}
    private static function text(mixed $value,string $field,int $max,bool $required=false):string
    {
        if(!is_string($value)||mb_strlen($value)>$max||($required&&trim($value)==='')||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',$value))V1Input::field($field,'Enter valid '.$field.'.');return trim($value);
    }
    public static function input(object $input,callable $item):array
    {
        $required=['kind','date','recipient','address','gstIncluded','lines'];$allowed=[...$required,'introduction','notes','remarks','additionalEntries'];
        if(array_diff(array_keys(get_object_vars($input)),$allowed)||array_diff($required,array_keys(get_object_vars($input)))||!in_array($input->kind,['BILL','QUOTATION'],true)||!is_bool($input->gstIncluded)||!is_array($input->lines)||!count($input->lines)||count($input->lines)>100)throw new ApiError(400,'DOCUMENT_INPUT_INVALID');
        V1Input::reportFilters(['from'=>$input->date]);$bill=$input->kind==='BILL';$total=\Brick\Math\BigInteger::zero();$lines=[];
        foreach($input->lines as$i=>$line){if(!is_object($line)||array_diff(array_keys(get_object_vars($line)),['itemId','description','quantity','rate','size','minimumQuantity'])||!is_string($line->rate??null))throw new ApiError(400,'DOCUMENT_LINE_INVALID');
            // New documents use typed descriptions. Retain validation for older clients with item links.
            $master=null;if(property_exists($line,'itemId')){if(!is_string($line->itemId)||!preg_match('/^[1-9][0-9]*$/D',$line->itemId))throw new ApiError(400,'DOCUMENT_LINE_INVALID');$master=$item($line->itemId);if(!$master||!$master['active'])V1Input::field('lines.'.$i.'.itemId','Choose an active item.');}
            $rate=Exact::cents($line->rate,zero:true);$row=['description'=>self::text($line->description??$master['description']??'','description',500,true),'rate'=>Exact::money($rate),'size'=>self::text($line->size??'','size',100),'minimumQuantity'=>self::text($line->minimumQuantity??'','minimumQuantity',80)];
            if($master)$row+=['itemId'=>$line->itemId,'itemName'=>$master['description'],'itemSnapshot'=>array_intersect_key($master,array_flip(['code','description','quality','colour','packing','version']))];
            if($bill){if(!is_string($line->quantity??null))V1Input::field('quantity','Enter a positive whole quantity.');$q=Exact::integer($line->quantity);$effectiveRate=$rate;
                // Snapshot the rounded GST-inclusive unit rate; never recalculate archived Bills.
                if($input->gstIncluded){$effectiveRate=$rate->multipliedBy(118)->plus(50)->quotient(100);$row['gstRate']=Exact::money($effectiveRate);}
                $row['quantity']=(string)$q;$row['amount']=Exact::money($q->multipliedBy($effectiveRate));$total=$total->plus($q->multipliedBy($effectiveRate));}
            else{if(isset($line->quantity))throw new ApiError(400,'QUOTATION_RATE_ONLY');}$lines[]=$row;
        }
        $additional=[];if(isset($input->additionalEntries)){if(!$bill||!is_array($input->additionalEntries)||count($input->additionalEntries)>20)throw new ApiError(400,'DOCUMENT_ADDITIONAL_INVALID');foreach($input->additionalEntries as$entry){if(!is_object($entry)||array_keys(get_object_vars($entry))!==['description','amount']||!is_string($entry->amount))throw new ApiError(400,'DOCUMENT_ADDITIONAL_INVALID');$n=Exact::cents($entry->amount,signed:true,zero:true);$additional[]=['description'=>self::text($entry->description,'description',500,true),'amount'=>Exact::money($n)];$total=$total->plus($n);}}
        if($bill&&$total->isNegative())V1Input::field('additionalEntries','The bill total cannot be negative.');
        return['version'=>$bill?2:1,'kind'=>$input->kind,'date'=>$input->date,'recipient'=>self::text($input->recipient,'recipient',150,true),'address'=>self::text($input->address,'address',1000),'introduction'=>self::text($input->introduction??'','introduction',2000),'notes'=>self::text($input->notes??'','notes',2000),'remarks'=>self::text($input->remarks??'','remarks',1000),'gstIncluded'=>$input->gstIncluded,'gstLabel'=>$input->gstIncluded?'Including GST':'Excluding GST','lines'=>$lines,'additionalEntries'=>$additional,'total'=>$bill?Exact::money($total):null];
    }
    public function create(object $input,array $user):array
    {
        Uat6Schema::ready($this->db);Uat6Schema::requireWrites();Uat6Access::requireKind($user,$input->kind??'');$snapshot=self::input($input,fn($id)=>$this->db->one('SELECT * FROM v1_items WHERE id=?',[$id]));
        $signature=$this->signaturePath((string)config('upms.uat6_signature_sha256'));$snapshot['signatureSha256']=hash_file('sha256',$signature);
        $id=(string)\Illuminate\Support\Str::uuid();$reference=($snapshot['kind']==='BILL'?'B-':'Q-').strtoupper(substr(str_replace('-','',$id),0,12));$now=BusinessCommand::timestamp();$snapshot['reference']=$reference;$snapshot['creatorId']=$user['id'];$snapshot['createdUtc']=$now;
        $json=BusinessCommand::json($snapshot);$this->db->execute('INSERT INTO uat6_documents VALUES(?,?,?,?,?,?,?,?,?)',[$id,$reference,$snapshot['kind'],$snapshot['date'],$snapshot['recipient'],$json,hash('sha256',$json),$user['id'],$now]);
        return['documentArchiveVersion'=>Uat6Schema::VERSION,'id'=>$id,'reference'=>$reference,'kind'=>$snapshot['kind'],'snapshotHash'=>hash('sha256',$json)];
    }
    public function history(array $f):array
    {
        if(array_diff(array_keys($f),['kind','q','from','to'])||!in_array($f['kind']??'', ['BILL','QUOTATION'],true))throw new ApiError(400,'DOCUMENT_FILTER_INVALID');V1Input::reportFilters(array_filter(array_intersect_key($f,array_flip(['from','to'])),fn($v)=>$v!==''));if(!empty($f['from'])&&!empty($f['to'])&&$f['from']>$f['to'])throw new ApiError(400,'INVALID_DATE_RANGE');
        $sql='SELECT id,reference,kind,date,recipient,created_at FROM uat6_documents WHERE kind=?';$args=[$f['kind']];foreach(['from'=>'>=','to'=>'<=']as$k=>$op)if(!empty($f[$k])){$sql.=' AND date'.$op.'?';$args[]=$f[$k];}if(!empty($f['q'])){$q=self::text($f['q'],'search',150);$sql.=' AND (recipient LIKE ? OR reference LIKE ?)';$args[]='%'.$q.'%';$args[]='%'.$q.'%';}
        return['records'=>$this->db->rows($sql.' ORDER BY date DESC,created_at DESC,id DESC',$args)];
    }
    public function detail(string $id):array
    {
        if(!preg_match('/^[a-f0-9-]{36}$/D',$id))throw new ApiError(400,'DOCUMENT_ID_INVALID');$row=$this->db->one('SELECT * FROM uat6_documents WHERE id=?',[$id]);if(!$row)throw new ApiError(404,'NOT_FOUND');if(!hash_equals($row['snapshot_hash'],hash('sha256',$row['snapshot'])))throw new ApiError(409,'DOCUMENT_SNAPSHOT_REJECTED');return['id'=>$id,'snapshot'=>json_decode($row['snapshot'],true,64,JSON_THROW_ON_ERROR)];
    }
    public function signaturePath(string $hash):string
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$hash))throw new ApiError(404,'SIGNATURE_NOT_FOUND');$root=config('upms.uat6_signature_root');$path=is_string($root)?$root.'/'.$hash.'.png':'';
        if(!$path||!is_file($path)||is_link($path)||is_link($root)||realpath(dirname($path))!==realpath($root)||!hash_equals($hash,hash_file('sha256',$path)))throw new ApiError(503,'SIGNATURE_ASSET_REJECTED');
        if(config('upms.production_profile')){$p=json_decode(file_get_contents(config('upms.production_profile')),true);$private=realpath($p['privateRoot']);if(!str_starts_with(realpath($path),$private.'/')||(fileperms($path)&0077))throw new ApiError(503,'SIGNATURE_PRIVATE_PATH_REQUIRED');}
        return$path;
    }
}
