<?php

namespace App\Models\Concerns;

use Illuminate\Notifications\Notifiable;

trait HasPartnerProfile
{
    use Notifiable;

    public function initializeHasPartnerProfile(): void
    {
        $this->mergeCasts(['notification_emails' => 'array']);
    }

    public function notificationRecipients(): array
    {
        return collect($this->notification_emails ?? [])
            ->prepend($this->owner?->email)
            ->filter()
            ->map(fn ($email) => strtolower(trim($email)))
            ->unique()
            ->values()
            ->all();
    }

    public function routeNotificationForMail($notification): array
    {
        return $this->notificationRecipients();
    }
}
