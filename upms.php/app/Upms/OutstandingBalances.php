<?php
declare(strict_types=1);
namespace App\Upms;
use Brick\Math\BigInteger as N;

/** Consolidates the existing posted party journal. Never stores another balance. */
final class OutstandingBalances
{
    public function __construct(private readonly Database $db) {}
    public static function filters(array $f): array
    {
        if (array_diff(array_keys($f),['from','to','kind','direction','q','hideZero','classification'])) { throw new ApiError(400,'INVALID_REPORT_FILTER'); }
        return [...FinancialReportFilters::dates($f),'kind'=>FinancialReportFilters::choice($f,'kind',['','CLIENT','VENDOR']),
            'direction'=>FinancialReportFilters::choice($f,'direction',['','Receivable','Payable']),'q'=>FinancialReportFilters::text($f,'q'),
            'hideZero'=>FinancialReportFilters::choice($f,'hideZero',['0','1'],'1'),'classification'=>FinancialReportFilters::choice($f,'classification',['','UNCLASSIFIED','GST','NON_GST'])];
    }
    public function generate(array $input): array
    {
        $f = self::filters($input);
        // Two batch reads, irrespective of party count. Daily aggregation reduces transferred rows.
        $parties = $this->db->rows("SELECT p.id,p.name,p.kind,p.opening_verified,o.opening_date FROM v1_parties p LEFT JOIN (SELECT party_id,MIN(date) opening_date FROM v1_documents WHERE status='POSTED' AND kind IN('CLIENT_OPENING','VENDOR_OPENING') GROUP BY party_id) o ON o.party_id=p.id ORDER BY p.name,p.id");
        $rows = $this->db->rows("SELECT j.party_id,d.date,SUM(j.debit) debit,SUM(j.credit) credit FROM v1_party_journal j JOIN v1_documents d ON d.id=j.document_id WHERE d.status='POSTED' AND d.date<=? GROUP BY j.party_id,d.date",[$f['to']]);
        return self::assemble($parties,$rows,$f);
    }
    public static function assemble(array $parties,array $journal,array $input,array $classifications = ['UNCLASSIFIED']): array
    {
        $f = self::filters($input);
        if ($f['classification'] !== '' && !in_array($f['classification'],$classifications,true)) { throw new ApiError(400,'REPORT_CLASSIFICATION_UNAVAILABLE',publicMessage:'This ledger does not support the selected classification.',entry:false); }
        $groups = [];
        foreach ($parties as $p) {
            if (($f['kind'] && $p['kind'] !== $f['kind']) || ($f['q'] !== '' && !str_contains(mb_strtolower($p['name']),mb_strtolower($f['q'])))) { continue; }
            foreach (($p['classifications'] ?? $classifications) as $classification) {
                if ($p['kind'] === 'VENDOR' && $classification !== 'UNCLASSIFIED') { continue; }
                if ($f['classification'] && $classification !== $f['classification']) { continue; }
                $groups[(string)$p['id'].':'.$classification] = ['party'=>$p,'classification'=>$classification,'opening'=>N::zero(),'debit'=>N::zero(),'credit'=>N::zero()];
            }
        }
        foreach ($journal as $j) {
            if ($j['date'] > $f['to']) { continue; }
            $key = (string)$j['party_id'].':'.($j['classification'] ?? 'UNCLASSIFIED');
            if (!isset($groups[$key])) { continue; }
            $dr = Exact::cents((string)$j['debit'],zero:true); $cr = Exact::cents((string)$j['credit'],zero:true);
            if ($f['from'] && $j['date'] < $f['from']) { $groups[$key]['opening'] = $groups[$key]['opening']->plus($dr)->minus($cr); }
            else { $groups[$key]['debit'] = $groups[$key]['debit']->plus($dr); $groups[$key]['credit'] = $groups[$key]['credit']->plus($cr); }
        }
        $records = []; $receivable = $payable = $periodDebit = $periodCredit = N::zero(); $outstandingParties = []; $unverified = [];
        foreach ($groups as $g) {
            $p = $g['party']; $verified = (bool)$p['opening_verified'] && (!array_key_exists('opening_date',$p) || ($p['opening_date'] !== null && $p['opening_date'] <= $f['to'])); if (!$verified) { $unverified[(string)$p['id']] = true; }
            $closing = $g['opening']->plus($g['debit'])->minus($g['credit']);
            $status = $closing->isZero() ? 'Settled' : ($closing->isNegative() ? 'Payable' : 'Receivable');
            if (($f['hideZero'] === '1' && $closing->isZero()) || ($f['direction'] && $status !== $f['direction'])) { continue; }
            $dr = $closing->isNegative() ? N::zero() : $closing; $cr = $closing->isNegative() ? $closing->abs() : N::zero();
            $receivable = $receivable->plus($dr); $payable = $payable->plus($cr); $periodDebit = $periodDebit->plus($g['debit']); $periodCredit = $periodCredit->plus($g['credit']);
            if (!$closing->isZero()) { $outstandingParties[(string)$p['id']] = true; }
            $records[] = ['id'=>(string)$p['id'],'name'=>$p['name'],'kind'=>$p['kind'],'classification'=>$g['classification'],'verified'=>$verified,
                'opening'=>Exact::money($g['opening']),'debit'=>Exact::money($g['debit']),'credit'=>Exact::money($g['credit']),'closing'=>Exact::money($closing),
                'closingDebit'=>Exact::money($dr),'closingCredit'=>Exact::money($cr),'outstanding'=>Exact::money($closing->abs()),'status'=>$status];
        }
        usort($records,fn($a,$b)=>strcasecmp($a['name'],$b['name']) ?: strcmp($a['id'].':'.$a['classification'],$b['id'].':'.$b['classification']));
        return ['filters'=>$f,'records'=>$records,'classifications'=>$classifications,'summary'=>['receivable'=>Exact::money($receivable),'payable'=>Exact::money($payable),'net'=>Exact::money($receivable->minus($payable)),
            'parties'=>count($outstandingParties),'debit'=>Exact::money($periodDebit),'credit'=>Exact::money($periodCredit),'grossOutstanding'=>Exact::money($receivable->plus($payable)),'unverifiedParties'=>count($unverified),'complete'=>count($unverified)===0],
            'coverage'=>'Posted party-journal evidence only. Unverified openings mean balances may be incomplete. Debit means owed to the company; credit means owed by the company.',
            'classificationNote'=>$classifications === ['UNCLASSIFIED'] ? 'The active V1 client/vendor journals are unclassified. Separate GST/NON_GST ledgers are never inferred or combined into these accounts.' : 'Each classification is a separate obligation; GST/NON_GST balances are never offset.'];
    }
}
