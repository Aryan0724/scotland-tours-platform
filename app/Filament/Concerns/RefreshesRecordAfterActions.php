<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

/**
 * Header actions change the record through domain actions (TransitionBooking, AssignDriver...),
 * which load and save their own copy. Reload the page's record afterwards so the status,
 * driver and the buttons shown match what was just done, without a page refresh.
 */
trait RefreshesRecordAfterActions
{
    /**
     * @param  array<Action|ActionGroup>  $actions
     * @return array<Action|ActionGroup>
     */
    protected function refreshingRecord(array $actions): array
    {
        foreach ($actions as $action) {
            $children = $action instanceof ActionGroup ? $action->getActions() : [$action];
            foreach ($children as $child) {
                if ($child instanceof Action) {
                    // refresh() reloads the attributes and every relation already loaded, so nothing
                    // is lazy-loaded afterwards (models are strict outside production).
                    $child->after(fn () => $this->getRecord()->refresh());
                }
            }
        }

        return $actions;
    }
}
