<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return !config('control_center.tenant_login') && (int) $user->id === (int) $id;
});

Broadcast::channel('user.{id}', function ($user, $id) {
    return !config('control_center.tenant_login') && (int) $user->id === (int) $id;
});

Broadcast::channel('conversation.{id}', function ($user, $id) {
    if (config('control_center.tenant_login') || !ctype_digit((string) $id)) {
        return false;
    }

    return \App\Models\Conversation::query()
        ->whereKey($id)
        ->where(function ($query) use ($user) {
            $query->where('user_one_id', $user->getAuthIdentifier())
                ->orWhere('user_two_id', $user->getAuthIdentifier());
        })->exists();
});
