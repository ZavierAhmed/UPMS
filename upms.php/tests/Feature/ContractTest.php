<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Upms\Database;
use App\Upms\Identity;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ContractTest extends TestCase
{
    public static function contracts(): array
    {
        $path = __DIR__.'/../../../tmp/php-runtime/contracts.json';
        if (!is_file($path)) {
            throw new \RuntimeException('Generate isolated fixtures with scripts/php-migration-fixtures.mjs first.');
        }
        $result = [];
        foreach (json_decode(file_get_contents($path))->contracts as $contract) {
            $result[$contract->path] = [(array) $contract];
        }
        return $result;
    }

    #[DataProvider('contracts')]
    public function test_express_json_and_status_contract(array $contract): void
    {
        $db = app(Database::class);
        $identity = app(Identity::class);
        $created = $db->transaction(fn () => $identity->create($identity->user('1')));
        $response = $this->call('GET', config('upms.origin').'/api/v1/management/simple-v1/'.$contract['path'], [], [config('upms.cookie') => $created['token']], [], ['HTTPS' => 'on']);
        self::assertSame($contract['status'], $response->status(), $response->getContent());
        $actual = json_decode($response->getContent());
        if (isset($actual->error)) {
            unset($actual->error->reference);
        }
        // UAT-6 deliberately adds presentation fields; retain the original Node
        // contracts for every financial amount, reference, status and source row.
        $this->checkActorNames($actual);
        if ($contract['path'] === 'state') {
            self::assertSame('DC-0001', $actual->lastIssuedChallan);
            unset($actual->lastIssuedChallan);
        }
        if (str_starts_with($contract['path'], 'ledgers/') && $response->status() === 200) {
            self::assertSame('ALL', $actual->ledgerType);
            self::assertStringContainsString('proportional document discounts', $actual->convention);
            self::assertStringContainsString('Historical unclassified entries remain separate', $actual->totalsCoverage);
            unset($actual->ledgerType, $actual->convention, $actual->totalsCoverage);
            unset($contract['body']->convention, $contract['body']->totalsCoverage);
            $items = ['6'=>['5','9.01','45.05'], '7'=>['7','10.01','70.07'], '8'=>['2','10.01','17.51'], '9'=>['1','10.01','8.76']];
            foreach ($actual->records as $row) {
                self::assertSame('UNCLASSIFIED', $row->ledgerType);
                unset($row->ledgerType);
                if (isset($items[$row->documentId])) {
                    self::assertSame($items[$row->documentId], [$row->quantity, $row->rate, $row->itemAmount]);
                    self::assertSame('Synthetic bottle', $row->itemDescription);
                    self::assertSame(1, $row->lineNumber);
                }
                unset($row->quantity, $row->rate, $row->itemAmount, $row->itemDescription, $row->lineNumber, $row->displayParticulars);
            }
            foreach ($contract['body']->records as $row) { unset($row->displayParticulars); }
        }
        self::assertSame(self::canonical($contract['body']), self::canonical($actual));
        $response->assertHeader('Cache-Control', 'no-store, private');
    }

    private function checkActorNames(mixed $value): void
    {
        if (is_object($value)) {
            if (property_exists($value, 'actor_name')) {
                self::assertSame('Synthetic administrator', $value->actor_name);
                unset($value->actor_name);
            }
            foreach (get_object_vars($value) as $child) { $this->checkActorNames($child); }
        } elseif (is_array($value)) {
            foreach ($value as $child) { $this->checkActorNames($child); }
        }
    }

    private static function canonical(mixed $value): mixed
    {
        if (is_object($value)) {
            $properties = get_object_vars($value);
            ksort($properties);
            return ['object', array_map(self::canonical(...), $properties)];
        }
        return is_array($value) ? ['array', array_map(self::canonical(...), $value)] : $value;
    }
}
