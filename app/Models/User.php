<?php
namespace App\Models;
use Filament\Models\Contracts\FilamentUser;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable implements FilamentUser,HasAppAuthentication,HasAppAuthenticationRecovery {
 use Notifiable,InteractsWithAppAuthentication,InteractsWithAppAuthenticationRecovery;
 protected $fillable=['name','email','password','is_admin','is_active'];
 protected $hidden=['password','remember_token','app_authentication_secret','app_authentication_recovery_codes'];
 protected function casts():array {return ['email_verified_at'=>'datetime','password'=>'hashed','is_admin'=>'boolean','is_active'=>'boolean'];}
 public function canAccessPanel(Panel $panel):bool {return $panel->getId()==='admin' && $this->is_admin && $this->is_active;}
}
