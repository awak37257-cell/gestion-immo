<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationClient
{
    /**
     * Envoie un rappel par SMS ou WhatsApp via le fournisseur configuré (log par défaut).
     */
    public function envoyer(string $canal, string $telephone, string $message): bool
    {
        $driver = config('services.notifications.driver', 'log');

        if ($driver === 'webhook' && config('services.notifications.webhook_url')) {
            $response = Http::withToken((string) config('services.notifications.api_key'))
                ->post((string) config('services.notifications.webhook_url'), [
                    'channel' => $canal,
                    'to' => $telephone,
                    'message' => $message,
                ]);

            return $response->successful();
        }

        Log::info("[Rappel {$canal}] -> {$telephone} : {$message}");

        return true;
    }
}
