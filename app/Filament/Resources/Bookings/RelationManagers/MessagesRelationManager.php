<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\RelationManagers;

use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Messaging\Support\MessageCatalogue;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Every email and SMS sent about this booking, with any PDF that went with it. */
class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messageLogs';

    protected static ?string $title = 'Messages';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Sent')->dateTime('j M Y, H:i'),
                TextColumn::make('template_key')->label('Message')->formatStateUsing(fn (string $state): string => MessageCatalogue::name($state)),
                TextColumn::make('channel')->badge(),
                TextColumn::make('recipient')->label('To')->copyable(),
                TextColumn::make('title')->label('Subject')->placeholder('-')->wrap(),
                TextColumn::make('document')->label('Attached')->placeholder('-')->formatStateUsing(fn (string $state): string => "PDF {$state}"),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'sent' ? 'success' : 'danger')->tooltip(fn (MessageLog $r): ?string => $r->error),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Nothing sent yet');
    }
}
