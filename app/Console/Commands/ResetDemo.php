<?php

namespace App\Console\Commands;

use App\Http\Middleware\BlockInDemo;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tadreeb:reset-demo')]
#[Description('Wipe the demo database and fill it with fresh demo data')]
class ResetDemo extends Command
{
    public function handle(): int
    {
        // Both checks, so a copied .env on a real server cannot wipe it.
        if (! BlockInDemo::active() || ! app()->environment('demo')) {
            $this->error('Demo mode is off or this is not the demo environment. Nothing was touched.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--seeder' => DemoSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
