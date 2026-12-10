<?php
namespace App\Shared\Console;

use App\Shared\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

// 🔐 SHARED | 🖥️ Command: create or update a system user without storing any default password in the repository.
class CreateUserCommand extends Command
{
    protected $signature = 'suka:create-user {email : Login email} {--name= : Display name} {--role=staff : admin or staff} {--password= : Optional; omit to be asked securely}';
    protected $description = 'Create or update a Suka Dessert user (role: admin or staff).';

    public function handle(): int
    {
        $password = $this->option('password') ?? $this->secret('Password (at least 8 characters)');
        if ($this->option('password') === null && $password !== $this->secret('Confirm password')) {
            $this->error('Passwords do not match. Nothing was saved.');
            return self::FAILURE;
        }
        $data = ['email' => $this->argument('email'), 'role' => $this->option('role'), 'password' => $password, 'name' => $this->option('name') ?: ucfirst((string) $this->option('role'))];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'max:255'], 'role' => ['required', 'in:'.implode(',', User::ROLES)], 'password' => ['required', 'string', 'min:8', 'max:255'], 'name' => ['required', 'string', 'max:120']]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) { $this->error($message); }
            return self::FAILURE;
        }
        $user = User::updateOrCreate(['email' => $data['email']], ['name' => $data['name'], 'role' => $data['role'], 'password' => $data['password']]);
        $this->info("User {$user->email} saved with role {$user->role}.");
        return self::SUCCESS;
    }
}
