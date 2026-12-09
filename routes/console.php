<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('jemputan:account {role : admin atau pic} {email} {--department=}', function () {
    $role = $this->argument('role');
    $email = strtolower(trim($this->argument('email')));
    $departmentId = $this->option('department');
    if (! in_array($role, ['admin', 'pic'], true)
        || ($role === 'pic' && ! DB::table('departments')->where('id', $departmentId)->exists())
        || ($role === 'admin' && $departmentId !== null)) {
        $this->error('Gunakan admin tanpa jabatan, atau pic dengan ID jabatan yang sah.');

        return 1;
    }

    if (Validator::make(compact('email'), ['email' => 'required|email|max:254|unique:users'])->fails()) {
        $this->error('E-mel tidak sah atau akaun sudah wujud.');

        return 1;
    }
    $password = $this->secret('Kata laluan (sekurang-kurangnya 12 aksara)');
    if (strlen($password ?? '') < 12 || $password !== $this->secret('Ulang kata laluan')) {
        $this->error('Kata laluan tidak memenuhi syarat atau tidak sepadan.');

        return 1;
    }

    $user = new User;
    $user->forceFill([
        'name' => $email,
        'email' => $email,
        'password' => Hash::make($password),
        'role' => $role,
        'department_id' => $departmentId,
    ])->save();

    $this->info('Akaun berjaya dicipta.');
})->purpose('Cipta akaun pentadbir atau PIC untuk myJemputan');

Artisan::command('jemputan:departments', function () {
    $this->table(['ID', 'Jabatan', 'Kuota'], DB::table('departments')->orderBy('id')->get(['id', 'name', 'quota'])->map(fn ($row) => (array) $row));
})->purpose('Papar ID dan kuota jabatan');
