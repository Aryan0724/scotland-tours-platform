<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Support\NavigationGroup;
use App\Support\Auth\Permission;
use App\Support\Auth\Role as RoleName;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use UnitEnum;

/**
 * What each role can do (admin guide section 2). Permissions are grouped by area. The
 * Super Admin role always has everything and cannot be edited; Driver and Customer are
 * app roles and are not shown.
 */
class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Roles and access';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotIn('name', [RoleName::Driver->value, RoleName::Customer->value])->withCount('users');
    }

    /** @return array<string, array<string, string>> group => [permission => label] */
    public static function groupedPermissions(): array
    {
        $groups = [];
        foreach (Permission::all() as $permission) {
            if ($permission === Permission::DriverApp) {
                continue;
            }
            $groups[Permission::group($permission)][$permission] = Permission::label($permission);
        }

        return $groups;
    }

    public static function form(Schema $schema): Schema
    {
        $sections = [];
        foreach (self::groupedPermissions() as $group => $options) {
            $sections[] = Section::make($group)->compact()->schema([
                CheckboxList::make('perm_'.Str::slug($group, '_'))->hiddenLabel()->options($options)->columns(2)->bulkToggleable(),
            ]);
        }

        return $schema->columns(1)->components([
            TextInput::make('label')->label('Role name')->required()->maxLength(60)
                ->disabled(fn (?Role $record): bool => $record !== null && RoleName::tryFrom($record->name) !== null)
                ->helperText('Built-in roles keep their name. You can still change what they can do.'),
            ...$sections,
        ]);
    }

    /** @return array<string, mixed> */
    public static function formStateFor(?Role $role): array
    {
        $granted = $role?->permissions->pluck('name')->all() ?? [];
        $state = ['label' => $role ? (RoleName::tryFrom($role->name)?->label() ?? Str::headline($role->name)) : null];
        foreach (self::groupedPermissions() as $group => $options) {
            $state['perm_'.Str::slug($group, '_')] = array_values(array_intersect(array_keys($options), $granted));
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function permissionsFrom(array $data): array
    {
        $chosen = [];
        foreach ($data as $key => $value) {
            if (str_starts_with((string) $key, 'perm_')) {
                $chosen = [...$chosen, ...(array) $value];
            }
        }

        return array_values(array_intersect(array_unique($chosen), Permission::all()));
    }

    public static function save(Role $role, array $data): Role
    {
        $before = $role->permissions->pluck('name')->sort()->values()->all();
        $after = self::permissionsFrom($data);
        $role->syncPermissions($after);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        activity('security')->performedOn($role)->causedBy(auth()->user())
            ->withProperties(['added' => array_values(array_diff($after, $before)), 'removed' => array_values(array_diff($before, $after))])
            ->log('Role permissions changed');

        return $role;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')->label('Role')->weight('semibold')
                    ->formatStateUsing(fn (string $state): string => RoleName::tryFrom($state)?->label() ?? Str::headline($state)),
                TextColumn::make('users_count')->label('People')->alignCenter(),
                TextColumn::make('permissions_count')->label('Permissions')->counts('permissions')->alignCenter()
                    ->formatStateUsing(fn (int $state, Role $record): string => $record->name === RoleName::SuperAdmin->value ? 'Everything' : (string) $state),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Role $record): bool => $record->name !== RoleName::SuperAdmin->value)
                    ->fillForm(fn (Role $record): array => self::formStateFor($record))
                    ->using(fn (Role $record, array $data): Role => self::save($record, $data)),
                Action::make('reset')
                    ->label('Reset to default')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->visible(fn (Role $record): bool => RoleName::tryFrom($record->name) !== null && $record->name !== RoleName::SuperAdmin->value)
                    ->authorize(fn (Role $record): bool => auth()->user()->can('update', $record))
                    ->requiresConfirmation()
                    ->action(function (Role $record): void {
                        $record->syncPermissions(RoleName::from($record->name)->defaultPermissions());
                        app(PermissionRegistrar::class)->forgetCachedPermissions();
                        activity('security')->performedOn($record)->causedBy(auth()->user())->log('Role reset to default permissions');
                        Notification::make()->success()->title('Permissions reset')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRoles::route('/')];
    }
}
