<?php

namespace Database\Seeders;

use App\Services\TeamsMatchingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class TeamsAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jsonPath = database_path('seeders/teams_accounts.json');
        if (! File::exists($jsonPath)) {
            return;
        }

        $records = json_decode(File::get($jsonPath), true);
        if (empty($records)) {
            return;
        }

        $service = app(TeamsMatchingService::class);
        $service->importAccounts($records);
    }
}
