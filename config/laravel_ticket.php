<?php

declare(strict_types=1);

use App\Domain\Helpdesk\Models\Ticket;
use App\Domain\Helpdesk\Models\TicketMessage;
use Coderflex\LaravelTicket\Models\Category;
use Coderflex\LaravelTicket\Models\Label;

/*
 * coderflex/laravel-ticket: support tickets (open, closed, archived; resolved; priority;
 * assignment). Tables are prefixed "helpdesk_" so they never clash with other features.
 * Each ticket has one category (helpdesk_tickets.category_id); the package's category and
 * label pivot tables are not used.
 */
return [
    'table_names' => [
        'tickets' => 'helpdesk_tickets',
        'categories' => 'helpdesk_ticket_categories',
        'labels' => 'helpdesk_ticket_labels',
        'messages' => [
            'table' => 'helpdesk_ticket_messages',
            'columns' => [
                'user_foreign_id' => 'user_id',
                'ticket_foreign_id' => 'ticket_id',
            ],
        ],
        'label_ticket' => [
            'table' => 'helpdesk_label_ticket',
            'columns' => [
                'label_foreign_id' => 'label_id',
                'ticket_foreign_id' => 'ticket_id',
            ],
        ],
        'category_ticket' => [
            'table' => 'helpdesk_category_ticket',
            'columns' => [
                'category_foreign_id' => 'category_id',
                'ticket_foreign_id' => 'ticket_id',
            ],
        ],
    ],

    'models' => [
        'ticket' => Ticket::class,
        'message' => TicketMessage::class,
        'category' => Category::class,
        'label' => Label::class,
    ],
];
