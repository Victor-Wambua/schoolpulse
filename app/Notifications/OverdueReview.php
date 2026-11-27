<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** In-app reminder. Contains no learner name or detail: only that a case review is overdue. */
class OverdueReview extends Notification
{
    public function __construct(public string $caseId) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string,string> */
    public function toArray(object $notifiable): array
    {
        return ['text' => 'A support case review is overdue.', 'url' => route('cases.show', $this->caseId)];
    }
}
