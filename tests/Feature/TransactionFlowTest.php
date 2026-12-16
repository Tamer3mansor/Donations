<?php

namespace Tests\Feature;

use App\Models\DonationCase;
use App\Models\Fund;
use App\Models\Institution;
use App\Models\Pharmacy;
use App\Models\PharmacyDebt;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_a_donation_updates_the_fund_balance(): void
    {
        $institution = Institution::factory()->create();
        $entry = User::factory()->create(['institution_id' => $institution->id]);

        $transaction = app(TenantContext::class)->run($institution->id, fn () => app(TransactionService::class)->record([
            'type' => Transaction::TYPE_DONATION,
            'amount_piasters' => 150000,
            'method' => Transaction::METHOD_CASH,
            'recipient' => 'خزنة الجمعية',
        ], $entry));

        $this->assertSame(150000, $transaction->amount_piasters);

        $fund = app(TenantContext::class)->run(
            $institution->id,
            fn () => Fund::query()->where('institution_id', $institution->id)->first()
        );

        $this->assertSame(150000, $fund->current_balance);
    }

    public function test_deleting_a_transaction_reverses_the_balance(): void
    {
        $institution = Institution::factory()->create();
        $admin = User::factory()->admin()->create(['institution_id' => $institution->id]);

        $service = app(TransactionService::class);

        $transaction = app(TenantContext::class)->run($institution->id, fn () => $service->record([
            'type' => Transaction::TYPE_DONATION,
            'amount_piasters' => 50000,
            'method' => Transaction::METHOD_CASH,
            'recipient' => 'خزنة الجمعية',
        ], $admin));

        app(TenantContext::class)->run($institution->id, fn () => $service->delete($transaction, $admin));

        $fund = app(TenantContext::class)->run(
            $institution->id,
            fn () => Fund::query()->where('institution_id', $institution->id)->first()
        );

        $this->assertSame(0, $fund->current_balance);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_pharmacy_payment_reduces_the_debt(): void
    {
        $institution = Institution::factory()->create();
        $admin = User::factory()->admin()->create(['institution_id' => $institution->id]);

        $pharmacy = Pharmacy::create([
            'institution_id' => $institution->id,
            'name' => 'صيدلية النور',
        ]);

        $debt = PharmacyDebt::create([
            'institution_id' => $institution->id,
            'pharmacy_id' => $pharmacy->id,
            'amount_piasters' => 100000,
            'paid_piasters' => 0,
        ]);

        app(TenantContext::class)->run($institution->id, fn () => app(TransactionService::class)->record([
            'type' => Transaction::TYPE_PHARMACY_PAYMENT,
            'amount_piasters' => 40000,
            'recipient' => $pharmacy->name,
            'pharmacy_id' => $pharmacy->id,
            'pharmacy_debt_id' => $debt->id,
        ], $admin));

        $this->assertSame(40000, $debt->fresh()->paid_piasters);
        $this->assertSame(60000, $debt->fresh()->remainingPiasters());
    }

    public function test_a_donation_without_a_recipient_is_rejected(): void
    {
        $institution = Institution::factory()->create();
        $entry = User::factory()->create(['institution_id' => $institution->id]);

        $this->actingAs($entry)
            ->post(route('transactions.store'), [
                'type' => Transaction::TYPE_DONATION,
                'amount' => '250.00',
                'method' => Transaction::METHOD_CASH,
            ])
            ->assertSessionHasErrors('recipient');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_a_donation_is_stored_in_piasters(): void
    {
        $institution = Institution::factory()->create();
        $entry = User::factory()->create(['institution_id' => $institution->id]);

        $this->actingAs($entry)
            ->post(route('transactions.store'), [
                'type' => Transaction::TYPE_DONATION,
                'amount' => '1,250.75',
                'method' => Transaction::METHOD_WALLET,
                'recipient' => 'خزنة الجمعية',
                'donor_name' => 'متبرع',
            ])
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', ['amount_piasters' => 125075]);
    }
}
