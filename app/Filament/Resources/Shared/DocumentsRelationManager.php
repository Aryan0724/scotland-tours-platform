<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shared;

use App\Domain\Fleet\Enums\DocumentType;
use App\Domain\Fleet\Models\Document;
use App\Domain\Fleet\Models\Driver;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Licences, insurance and MOT with expiry dates (admin guide sections 6 and 7).
 * Expired documents stop new trips being assigned; renewing one clears the block.
 */
class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documents';

    /** Shown on the record's view page, where Filament makes relation tabs read-only by default. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $expired = $ownerRecord->documents()->expired()->count();
        $soon = $ownerRecord->documents()->expiringWithin(30)->count();

        return $expired > 0 ? "{$expired} expired" : ($soon > 0 ? "{$soon} expiring" : null);
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->documents()->expired()->exists() ? 'danger' : 'warning';
    }

    public function form(Schema $schema): Schema
    {
        $forDriver = $this->getOwnerRecord() instanceof Driver;
        $types = array_filter(
            DocumentType::cases(),
            fn (DocumentType $t): bool => $forDriver
                ? in_array($t, [DocumentType::PhvDriverLicence, DocumentType::DrivingLicence, DocumentType::Other], true)
                : in_array($t, [DocumentType::PhvVehicleLicence, DocumentType::Insurance, DocumentType::Mot, DocumentType::Other], true),
        );

        return $schema->columns(2)->components([
            Select::make('type')->options(collect($types)->mapWithKeys(fn (DocumentType $t): array => [$t->value => $t->getLabel()])->all())->required(),
            TextInput::make('reference_number')->label('Licence or policy number'),
            DatePicker::make('issued_on')->label('Issued'),
            DatePicker::make('expires_on')->label('Expires')->required()->after('issued_on'),
            SpatieMediaLibraryFileUpload::make('file')
                ->collection('file')
                ->label('Scan or photo')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(10_240)
                ->downloadable()
                ->columnSpanFull(),
            Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('expires_on')
            ->columns([
                TextColumn::make('type')->badge(),
                TextColumn::make('reference_number')->label('Number')->placeholder('-'),
                TextColumn::make('expires_on')
                    ->label('Expires')
                    ->date('j M Y')
                    ->sortable()
                    ->color(fn (Document $r): ?string => match (true) {
                        $r->isExpiredOn(now()) => 'danger',
                        $r->expiresWithinDays(30) => 'warning',
                        default => null,
                    })
                    ->description(fn (Document $r): ?string => match (true) {
                        $r->isExpiredOn(now()) => 'Expired: no new trips',
                        $r->expiresWithinDays(30) => 'Expires in '.now()->startOfDay()->diffInDays($r->expires_on).' days',
                        default => null,
                    }),
                TextColumn::make('verified_at')->label('Checked')->since()->placeholder('Not checked'),
            ])
            ->headerActions([
                CreateAction::make()->label('Upload document'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Mark as checked')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->visible(fn (Document $r): bool => $r->verified_at === null)
                    ->authorize(fn (Document $record): bool => auth()->user()->can('update', $record))
                    ->action(function (Document $record): void {
                        $record->forceFill(['verified_by' => auth()->id(), 'verified_at' => now()])->save();
                        Notification::make()->success()->title('Document marked as checked')->send();
                    }),
                EditAction::make()->mutateDataUsing(function (array $data, Document $record): array {
                    // A renewed expiry date restarts the reminders.
                    if (($data['expires_on'] ?? null) !== $record->expires_on?->toDateString()) {
                        $record->forceFill(['reminder_30_sent_at' => null, 'reminder_7_sent_at' => null, 'verified_at' => null, 'verified_by' => null]);
                    }

                    return $data;
                }),
                DeleteAction::make(),
            ]);
    }
}
