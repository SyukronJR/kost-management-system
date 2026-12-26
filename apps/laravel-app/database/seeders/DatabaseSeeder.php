<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@kost.local'],
            [
                'name' => 'Owner Kos',
                'phone' => '081200000001',
                'role' => 'owner',
                'password' => Hash::make('password123'),
            ]
        );

        $staff = User::firstOrCreate(
            ['email' => 'staff@kost.local'],
            [
                'name' => 'Penjaga Kos',
                'phone' => '081200000002',
                'role' => 'staff',
                'password' => Hash::make('password123'),
            ]
        );

        $tenant1 = User::firstOrCreate(
            ['email' => 'penghuni1@kost.local'],
            [
                'name' => 'Rizky Pratama',
                'phone' => '081200000003',
                'role' => 'tenant',
                'password' => Hash::make('password123'),
            ]
        );

        $roomA01 = Room::firstOrCreate(
            ['code' => 'A-01'],
            [
                'floor' => 1,
                'type' => 'AC - KM Dalam',
                'monthly_price' => 1800000,
                'deposit_amount' => 1000000,
                'status' => 'occupied',
                'notes' => 'Dekat tangga utama',
            ]
        );

        Room::firstOrCreate(
            ['code' => 'A-02'],
            [
                'floor' => 1,
                'type' => 'Non-AC - KM Luar',
                'monthly_price' => 1100000,
                'deposit_amount' => 500000,
                'status' => 'available',
            ]
        );

        $tenancy = Tenancy::firstOrCreate(
            [
                'room_id' => $roomA01->id,
                'tenant_user_id' => $tenant1->id,
                'status' => 'active',
            ],
            [
                'start_date' => '2026-12-01',
                'agreed_price' => 1800000,
                'deposit_paid' => 1000000,
            ]
        );

        $invoice = Invoice::firstOrCreate(
            [
                'tenancy_id' => $tenancy->id,
                'period_month' => '2026-12',
            ],
            [
                'due_date' => '2026-12-28',
                'amount' => 1800000,
                'status' => 'paid',
            ]
        );

        Payment::firstOrCreate(
            [
                'invoice_id' => $invoice->id,
                'status' => 'approved',
            ],
            [
                'amount_paid' => 1800000,
                'payment_method' => 'transfer',
                'verified_by' => $owner->id,
                'verified_at' => now(),
            ]
        );

        Expense::firstOrCreate(
            [
                'title' => 'Token Listrik Area Utama',
                'expense_date' => '2026-12-10',
            ],
            [
                'room_id' => null,
                'category' => 'listrik',
                'amount' => 350000,
                'created_by' => $staff->id,
            ]
        );

        Complaint::firstOrCreate(
            [
                'tenancy_id' => $tenancy->id,
                'title' => 'AC kurang dingin',
            ],
            [
                'room_id' => $roomA01->id,
                'description' => 'Perlu cuci filter AC rutin.',
                'status' => 'open',
            ]
        );
    }
}