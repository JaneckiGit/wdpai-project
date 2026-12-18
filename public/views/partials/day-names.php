<?php
// Skróty dni tygodnia według numeru z format('N'): 1 = poniedziałek … 7 = niedziela – w wybranym języku (Laboratorium 14).
$translator = App\Translator::getInstance();

return array_combine(range(1, 7), array_map(static fn (int $day): string => $translator->get('day.' . $day), range(1, 7)));
