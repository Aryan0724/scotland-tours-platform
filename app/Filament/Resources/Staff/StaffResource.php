<?php

declare(strict_types=1);

namespace App\Filament\Resources\Staff;

use App\Filament\Resources\Staff\Pages\ManageStaff;
use App\Filament\Support\NavigationGroup;
use App\Models\User;
use App\Support\Auth\Role;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;
use UnitEnum;

/**
 * Staff accounts (admin guide section 2). Staff are never deleted, only deactivated, so
 * the activity log keeps their name. Only a Super Admin can make someone a Super Admin.
 */
class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static ?string $modelLabel = 'staff member';

    protected static ?string $pluralModelLabel = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('roles', fn (Builder $q) => $q->whereNotIn('name', [Role::Driver->value, Role::Customer->value]));
    }

    /** @return array<string, string> */
    public static function assignableRoles(): array
    {
        $isSuperAdmin = auth()->user()?->hasRole(Role::SuperAdmin->value) ?? false;
        $roles = [];
        $names = SpatieRole::query()->whereNotIn('name', [Role::Driver->value, Role::Customer->value])->orderBy('id')->pluck('name');
        foreach ($names as $name) {
            if ($name === Role::SuperAdmin->value && ! $isSuperAdmin) {
                continue;
            }
            $roles[$name] = Role::tryFrom($name)?->label() ?? Str::headline($name);
        }

        return $roles;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
            TextInput::make('phone')->tel()->maxLength(32),
            Select::make('role')
                ->options(fn (): array => self::assignableRoles())
                ->required()
                ->afterStateHydrated(fn (Select $component, ?User $record) => $component->state($record?->getRoleNames()->first()))
                ->disabled(fn (?User $record): bool => $record !== null && ($record->is(auth()->user())
                    || ($record->hasRole(Role::SuperAdmin->value) && ! auth()->user()->hasRole(Role::SuperAdmin->value))))
                ->helperText(fn (?User $record): ?string => $record?->is(auth()->user()) ? 'You cannot change your own role.' : null),
            Toggle::make('receives_alerts')->label('Gets new-booking and problem alerts')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold')->description(fn (User $r): string => $r->email),
                TextColumn::make('roles.name')->label('Role')->badge()->formatStateUsing(fn (string $state): string => Role::tryFrom($state)?->label() ?? Str::headline($state)),
                IconColumn::make('app_authentication_secret')->label('2-step')->boolean()->state(fn (User $r): bool => filled($r->app_authentication_secret)),
                TextColumn::make('last_login_at')->label('Last sign-in')->since()->placeholder('Never'),
                TextColumn::make('is_active')->label('Status')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Deactivated')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('role')->label('Role')->options(fn (): array => self::assignableRoles())
                    ->query(fn (Builder $query, array $data) => filled($data['value']) ? $query->role($data['value']) : $query),
                TernaryFilter::make('is_active')->label('Active')->default(true),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (User $record, array $data): User {
                        $role = $data['role'] ?? null; // absent when the field is locked
                        unset($data['role']);
                        $record->update($data);
                        self::applyRole($record, $role);

                        return $record;
                    }),
                Action::make('resetPassword')
                    ->label('Send password reset')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('gray')
                    ->authorize(fn (User $record): bool => auth()->user()->can('update', $record))
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        Password::broker()->sendResetLink(['email' => $record->email]);
                        Notification::make()->success()->title('Reset link sent to '.$record->email)->send();
                    }),
                Action::make('deactivate')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->visible(fn (User $record): bool => $record->is_active)
                    ->authorize(fn (User $record): bool => auth()->user()->can('deactivate', $record))
                    ->requiresConfirmation()
                    ->modalDescription('They are signed out at once and can no longer sign in. Their history stays in the activity log.')
                    ->action(function (User $record): void {
                        $record->deactivate();
                        Notification::make()->success()->title('Account deactivated')->send();
                    }),
                Action::make('reactivate')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->visible(fn (User $record): bool => ! $record->is_active)
                    ->authorize(fn (User $record): bool => auth()->user()->can('update', $record))
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->forceFill(['is_active' => true, 'deactivated_at' => null])->save();
                        Notification::make()->success()->title('Account reactivated')->send();
                    }),
            ]);
    }

    /** Applies a role change, refusing escalations the current user is not allowed to make. */
    public static function applyRole(User $record, ?string $role): void
    {
        if ($role === null || $record->is(auth()->user()) || ! array_key_exists($role, self::assignableRoles())) {
            return;
        }
        if ($record->hasRole(Role::SuperAdmin->value) && ! auth()->user()->hasRole(Role::SuperAdmin->value)) {
            return;
        }

        $record->syncRoles([$role]);
        activity('security')->performedOn($record)->causedBy(auth()->user())->withProperties(['role' => $role])->log('Role changed');
    }

    public static function getPages(): array
    {
        return ['index' => ManageStaff::route('/')];
    }
}
