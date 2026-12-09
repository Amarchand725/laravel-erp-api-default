<?php

namespace App\Traits;

use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Notification;

trait NotifiesUsers
{
    /**
     * Notify multiple users.
     */
    public function notifyUsers($users, $title, $message, $url = null, $type = 'info', $send_email=true, $extra = [])
    {
        $users = is_array($users) ? collect($users) : collect([$users]);
        Notification::send($users, new SystemNotification($title, $message, $url, $type, $send_email, $extra));
    }

    /**
     * Notify a single user.
     */
    public function notifyUser($user, $title, $message, $url = null, $type = 'info', $send_email=true, $extra = [])
    {
        $this->notifyUsers([$user], $title, $message, $url, $type, $send_email, $extra);
    }
}
