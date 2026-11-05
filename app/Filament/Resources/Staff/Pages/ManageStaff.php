<?php

declare(strict_types=1);

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Staff\StaffResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ManageStaff extends ManageRecords
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Invite staff member')
                ->modalDescription('They get an email to set their own password. Two-step sign-in can be set up from their profile.')
                ->using(function (array $data): User {
                    $role = $data['role'] ?? null;
                    unset($data['role']);
                    $user = User::query()->create([...$data, 'password' => Str::password(40), 'is_active' => true]);
                    StaffResource::applyRole($user, $role);
                    Password::broker()->sendResetLink(['email' => $user->email]);

                    return $user;
                })
                ->successNotificationTitle('Invitation sent'),
        ];
    }
}
