<?php

namespace App\Service\Reservation;

use App\Entity\Reservation\Reservation;

final class ReservationUrgencyService
{
    public function isUrgent(Reservation $reservation): bool
    {
        $date = $reservation->getDateReservation();
        if (!$date) {
            return false;
        }

        $now = new \DateTimeImmutable('today');
        $interval = $now->diff($date);
        $daysUntilReservation = (int) $interval->format('%r%a');

        return $reservation->getParticipants() >= 8 || ($daysUntilReservation >= 0 && $daysUntilReservation <= 3);
    }

    public function getUrgencyLabel(Reservation $reservation): string
    {
        return $this->isUrgent($reservation) ? 'Urgent' : 'Normal';
    }

    /**
     * Validates that a participant count is within the allowed range [1, 100].
     */
    public static function isParticipantCountValid(int $count): bool
    {
        return $count >= 1 && $count <= 100;
    }
}
