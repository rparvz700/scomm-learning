<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One in-portal notification for every learning event. Stores keys and values, not sentences, so each reader sees it in their
 * own language: kind = assigned | completed | reminder | review_requested | approved | rejected, item = learning item title.
 */
class LearningNotice extends Notification
{
    public function __construct(
        public readonly string $kind,
        public readonly string $item,
        public readonly ?string $url = null,
        public readonly ?string $due = null,
        public readonly ?string $note = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string|null> */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'item' => $this->item, 'url' => $this->url, 'due' => $this->due, 'note' => $this->note];
    }
}
