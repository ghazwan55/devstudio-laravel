<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'make:admin {--email=} {--password=}';

    protected $description = 'Create the first admin account from CLI arguments only';

    public function handle(): int
    {
        $emailOption = $this->option('email');
        $password = $this->option('password');
        $email = is_string($emailOption) ? Str::lower(trim($emailOption)) : '';

        if ($email === '' || ! is_string($password) || $password === '') {
            $this->error('The --email and --password options are required.');
            $this->error('Example: php artisan make:admin --email=admin@example.com --password="your-password"');

            return self::FAILURE;
        }

        if (Admin::query()->where('email', $email)->exists()) {
            $this->error('An admin with email "'.$email.'" already exists.');

            return self::FAILURE;
        }

        try {
            Admin::query()->create([
                'email' => $email,
                'password_hash' => Hash::make($password, ['rounds' => 12]),
            ]);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $this->error('An admin with email "'.$email.'" already exists.');

                return self::FAILURE;
            }

            throw $exception;
        }

        $this->info('Admin created successfully: '.$email);

        return self::SUCCESS;
    }
}
