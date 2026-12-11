<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * R12: Email alert sent when campus security approves or rejects a student's claim.
 */
class ClaimStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $claimId,
        public readonly string $itemName,
        public readonly string $newStatus,
        public readonly ?string $reviewNotes = null
    ) {
    }

    /**
     * Respect the student's NotificationPreference before sending email.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $prefs = NotificationPreference::forUser((int) $notifiable->id);

        return $prefs->email_on_claim_update ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('FoundIT Claim Update: ' . $this->itemName . ' (' . ucfirst($this->newStatus) . ')')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line("Your claim (#{$this->claimId}) for {$this->itemName} is now: " . ucfirst($this->newStatus) . '.')
            ->when($this->reviewNotes, function (MailMessage $mail) {
                $mail->line('Security Notes: ' . $this->reviewNotes);
            })
            ->action('View Claim Status', url('/claims/' . $this->claimId))
            ->line('Thank you for using FoundIT.');
    }
}
