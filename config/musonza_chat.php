<?php

declare(strict_types=1);
use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Models\User;

/*
 * musonza/chat stores conversations, participants, messages and read receipts. The platform
 * wraps every conversation in a Helpdesk ChatThread (what it is about, who looks after it)
 * and sends its own broadcasts and API responses, so the package's routes and events are off.
 */
return [
    'database_connection' => null,

    // App\Domain\Helpdesk\Events\ChatMessageSent is broadcast instead, on the platform's channels.
    'broadcasts' => false,

    'broadcast_connection' => null,
    'broadcast_queue' => null,

    'encrypt_messages' => false,

    'unarchive_on_new_message' => true,

    'sender_fields_whitelist' => [],

    // Customers, drivers and staff users take part in chats.
    'participant_models' => [
        Customer::class,
        Driver::class,
        User::class,
    ],

    'should_load_routes' => false,

    'routes' => [
        'path_prefix' => 'chat',
        'middleware' => ['web'],
    ],

    'pagination' => [
        'page' => 1,
        'perPage' => 50,
        'sorting' => 'desc',
        'columns' => ['*'],
        'pageName' => 'page',
    ],

    'transformers' => [
        'conversation' => null,
        'message' => null,
        'participant' => null,
    ],
];
