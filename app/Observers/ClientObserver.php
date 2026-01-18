<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Client;

class ClientObserver
{
    public function created(Client $client): void
    {
        ActivityLog::log($client, 'created', [
            'name' => $client->name,
            'email' => $client->email,
        ]);
    }

    public function updated(Client $client): void
    {
        $changes = $client->getChanges();
        unset($changes['updated_at']);

        if (empty($changes)) {
            return;
        }

        ActivityLog::log($client, 'updated', [
            'changes' => $changes,
            'original' => array_intersect_key($client->getOriginal(), $changes),
        ]);
    }

    public function deleted(Client $client): void
    {
        ActivityLog::log($client, 'deleted', [
            'name' => $client->name,
        ]);
    }

    public function restored(Client $client): void
    {
        ActivityLog::log($client, 'restored', [
            'name' => $client->name,
        ]);
    }
}
