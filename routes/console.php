<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('mavvix:health',function () {
    \Illuminate\Support\Facades\DB::select('SELECT 1');
    $this->info('Database connected. No lead inserted.');
})->purpose('Verify MySQL connection');
Artisan::command('mavvix:admin',function () {
    $email=$this->ask('Admin email');
    $name=$this->ask('Admin display name','Mavvix Admin');
    $password=$this->secret('Password (minimum 16 chars)');
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password)<16) {
        $this->error('Valid email and a 16+ character password are required.'); return 1;
    }
    \App\Models\User::updateOrCreate(['email'=>$email],['name'=>$name,'password'=>$password,'is_admin'=>true,'is_active'=>true]);
    $this->info('Admin created. Enroll in mandatory MFA on first login.');
})->purpose('Create or rotate the administrator via an interactive password prompt');
