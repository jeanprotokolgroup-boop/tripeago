<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Broadcast::routes(['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum']]);
        Broadcast::channel('users.{userId}', function (User $user, int $userId): bool {
            return $user->id === $userId || $user->isAdministrator();
        });

        Broadcast::channel('governance.admin', fn (User $user): bool => $user->isAdministrator());
    }
}
