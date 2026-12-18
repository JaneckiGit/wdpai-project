<?php
// Wygląd celów rezerwacji: ikona Font Awesome i przykłady – wspólne dla Odkrywaj, strony lokalu i Dodaj lokal.
// Nazwy celów są w słowniku purposes w bazie; cel bez wpisu tutaj dostaje ikonę zastępczą.
// Laboratorium 14: przykłady w wybranym języku (klucze purpose_hint.* w katalogu tłumaczeń).
$translator = App\Translator::getInstance();

return [
    'work' => ['fa-laptop', $translator->get('purpose_hint.work')],
    'meetings' => ['fa-users', $translator->get('purpose_hint.meetings')],
    'shoots' => ['fa-camera', $translator->get('purpose_hint.shoots')],
    'events' => ['fa-champagne-glasses', $translator->get('purpose_hint.events')],
];
