<?php

namespace Database\Seeders;

use App\Models\DonationCase;
use App\Models\Fund;
use App\Models\Institution;
use App\Models\Pharmacy;
use App\Models\PharmacyDebt;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $institution = Institution::create([
            'name' => 'جمعية القرية',
            'phone' => '01000000000',
            'address' => 'شبين الكوم، المنوفية',
            'currency' => 'EGP',
        ]);

        Fund::create([
            'institution_id' => $institution->id,
            'current_balance' => 0,
        ]);

        $admin = User::create([
            'institution_id' => $institution->id,
            'name' => 'مدير الجهة',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $entry = User::create([
            'institution_id' => $institution->id,
            'name' => 'مدخل بيانات',
            'email' => 'entry@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ENTRY,
            'is_active' => true,
        ]);

        $pharmacy = Pharmacy::create([
            'institution_id' => $institution->id,
            'name' => 'صيدلية النور',
            'phone' => '01111111111',
            'address' => 'شارع الجيش',
        ]);

        $case = DonationCase::create([
            'institution_id' => $institution->id,
            'title' => 'حالة أحمد — علاج شهري',
            'description' => 'مريض محتاج علاج شهري ودعم مستمر.',
            'target_amount_piasters' => 500000,
            'status' => DonationCase::STATUS_OPEN,
            'is_recurring' => true,
            'recurrence' => DonationCase::RECURRENCE_MONTHLY,
            'next_due_on' => now()->addDays(10)->toDateString(),
            'created_by' => $admin->id,
        ]);

        PharmacyDebt::create([
            'institution_id' => $institution->id,
            'pharmacy_id' => $pharmacy->id,
            'amount_piasters' => 120000,
            'paid_piasters' => 20000,
            'due_on' => now()->addDays(5)->toDateString(),
            'note' => 'فواتير علاج شهر نوفمبر',
        ]);

        app(TenantContext::class)->run($institution->id, function () use ($admin, $entry, $case, $pharmacy): void {
            /** @var TransactionService $service */
            $service = app(TransactionService::class);

            $service->record([
                'type' => Transaction::TYPE_DONATION,
                'amount_piasters' => 150000,
                'method' => Transaction::METHOD_CASH,
                'donor_name' => 'متبرع كريم',
                'recipient' => 'خزنة الجمعية',
                'case_id' => $case->id,
                'occurred_at' => now()->subDays(3)->toDateTimeString(),
            ], $entry);

            $service->record([
                'type' => Transaction::TYPE_DONATION,
                'amount_piasters' => 75000,
                'method' => Transaction::METHOD_WALLET,
                'donor_name' => null,
                'recipient' => 'خزنة الجمعية',
                'occurred_at' => now()->subDay()->toDateTimeString(),
            ], $entry);

            $service->record([
                'type' => Transaction::TYPE_WITHDRAW_TO_CASE,
                'amount_piasters' => 50000,
                'recipient' => $case->title,
                'case_id' => $case->id,
                'note' => 'صرف دفعة علاج',
                'occurred_at' => now()->toDateTimeString(),
            ], $admin);

            $service->record([
                'type' => Transaction::TYPE_PHARMACY_PAYMENT,
                'amount_piasters' => 20000,
                'recipient' => $pharmacy->name,
                'pharmacy_id' => $pharmacy->id,
                'note' => 'سداد جزء من فاتورة نوفمبر',
                'occurred_at' => now()->toDateTimeString(),
            ], $admin);
        });
    }
}
