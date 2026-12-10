<?php

namespace Database\Seeders;

use App\Models\BinItem;
use App\Models\StorageBin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for R11 (Physical Inventory Bins).
 * Run with: php artisan db:seed --class=R11BinSeeder
 */
class R11BinSeeder extends Seeder
{
    public function run(): void
    {
        // Security account used to demo the storage desk. firstOrCreate keeps
        // this seeder independent of R9's seeder.
        $security = User::firstOrCreate(
            ['email' => 'security.demo@g.bracu.ac.bd'],
            [
                'name' => 'Demo Security',
                'password' => Hash::make('password123'),
                'role' => 'security',
                'student_id' => null,
                'department' => 'Campus Security',
                'phone' => '01700000001',
            ]
        );

        // A small, realistic set of bins and the found items inside them.
        // Occupancy is just the number of item rows, so no counter is stored.
        $bins = [
            [
                'code' => 'BIN-01',
                'capacity' => 10,
                'note' => 'Main desk - electronics',
                'items' => [
                    'Black wireless earbuds',
                    'USB-C charger',
                    'Grey power bank',
                ],
            ],
            [
                'code' => 'BIN-02',
                'capacity' => 8,
                'note' => 'Main desk - documents',
                'items' => [
                    'Student ID card',
                    'Bank cheque book',
                ],
            ],
            [
                'code' => 'BIN-03',
                'capacity' => 6,
                'note' => 'Umbrellas and bottles',
                'items' => [
                    'Blue folding umbrella',
                    'Steel water bottle',
                ],
            ],
        ];

        // The demo should only show the bins listed above, so remove any bin
        // (and its items) left over from an earlier seeder run.
        StorageBin::whereNotIn('code', array_column($bins, 'code'))->get()->each->delete();

        foreach ($bins as $data) {
            // updateOrCreate keeps the demo safe to run more than once.
            $bin = StorageBin::updateOrCreate(
                ['code' => $data['code']],
                ['capacity' => $data['capacity'], 'note' => $data['note']]
            );

            foreach ($data['items'] as $itemName) {
                BinItem::firstOrCreate([
                    'storage_bin_id' => $bin->id,
                    'item_name' => $itemName,
                ]);
            }
        }
    }
}
