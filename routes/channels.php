<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Str;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    if (! $user) {
        return false;
    }

    // Echo channel name uses the public uuid; (int) uuid string is always 0 — never compare that way.
    if (Str::isUuid($id)) {
        return (string) $user->uuid === (string) $id;
    }

    return (int) $user->id === (int) $id;
});
