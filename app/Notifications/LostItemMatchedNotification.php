<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * R12: Email alert sent when an item match is detected for a student's lost report.
 */
class LostItemMatchedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $lostReportId,
        public readonly string $itemName,
        public readonly float $similarityScore = 0.0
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

        return $prefs->email_on_match ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('FoundIT Match Alert: Possible match for ' . $this->itemName)
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line("A potential match was found for your lost report (#{$this->lostReportId}: {$this->itemName}).")
            ->when($this->similarityScore > 0, function (MailMessage $mail) {
                $mail->line('Similarity score: ' . number_format($this->similarityScore, 1) . '%.');
            })
            ->action('View Lost Report', url('/lost-reports/' . $this->lostReportId))
            ->line('Thank you for using FoundIT.');
    }
}
