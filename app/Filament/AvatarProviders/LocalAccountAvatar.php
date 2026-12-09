<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

final class LocalAccountAvatar implements AvatarProvider
{
    public function get(Model $record): string
    {
        return '/brand/account-avatar.svg';
    }
}
