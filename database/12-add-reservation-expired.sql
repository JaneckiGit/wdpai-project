-- Laboratorium 13: prośba, na którą gospodarz nie odpowiedział w 24 h albo której termin już się zaczął, dostaje
-- od zadania CRON (bin/expire-requests.php) status 'expired' („Wygasła”) i przestaje zajmować miejsca.
-- Osobny status zamiast 'cancelled', bo „Anulowana” znaczy, że najemca sam zrezygnował.
ALTER TABLE reservations DROP CONSTRAINT reservations_status_check;

ALTER TABLE reservations
    ADD CONSTRAINT reservations_status_check
        CHECK (status IN ('pending', 'accepted', 'rejected', 'cancelled', 'expired'));
