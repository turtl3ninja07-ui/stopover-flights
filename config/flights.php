<?php

/*
| Airports used by the stopover search. IATA city codes => Greek label.
| Edit these lists to add or remove cities.
*/

return [

    // Made-up prices to try the site without an API token.
    'demo' => (bool) env('FLIGHTS_DEMO', false),

    // Where trips start.
    'origins' => [
        'ATH' => 'Αθήνα',
        'SKG' => 'Θεσσαλονίκη',
    ],

    // Intermediate cities the site tries as a stopover.
    'hubs' => [
        'BUD' => 'Βουδαπέστη',
        'VIE' => 'Βιέννη',
        'BUH' => 'Βουκουρέστι',
        'SOF' => 'Σόφια',
        'WAW' => 'Βαρσοβία',
        'KRK' => 'Κρακοβία',
        'MIL' => 'Μιλάνο',
        'ROM' => 'Ρώμη',
        'BLQ' => 'Μπολόνια',
        'BER' => 'Βερολίνο',
        'BRU' => 'Βρυξέλλες',
        'LON' => 'Λονδίνο',
        'BCN' => 'Βαρκελώνη',
        'TIA' => 'Τίρανα',
        'IST' => 'Κωνσταντινούπολη',
    ],

    // Destinations offered in the form. Hubs are valid destinations too.
    'destinations' => [
        'LIS' => 'Λισαβόνα',
        'OPO' => 'Πόρτο',
        'MAD' => 'Μαδρίτη',
        'BCN' => 'Βαρκελώνη',
        'VLC' => 'Βαλένθια',
        'SVQ' => 'Σεβίλλη',
        'PAR' => 'Παρίσι',
        'NCE' => 'Νίκαια',
        'LYS' => 'Λυών',
        'LON' => 'Λονδίνο',
        'EDI' => 'Εδιμβούργο',
        'DUB' => 'Δουβλίνο',
        'AMS' => 'Άμστερνταμ',
        'BRU' => 'Βρυξέλλες',
        'BER' => 'Βερολίνο',
        'MUC' => 'Μόναχο',
        'HAM' => 'Αμβούργο',
        'CPH' => 'Κοπεγχάγη',
        'STO' => 'Στοκχόλμη',
        'OSL' => 'Όσλο',
        'HEL' => 'Ελσίνκι',
        'REK' => 'Ρέικιαβικ',
        'PRG' => 'Πράγα',
        'VIE' => 'Βιέννη',
        'BUD' => 'Βουδαπέστη',
        'KRK' => 'Κρακοβία',
        'WAW' => 'Βαρσοβία',
        'ROM' => 'Ρώμη',
        'MIL' => 'Μιλάνο',
        'VCE' => 'Βενετία',
        'NAP' => 'Νάπολη',
        'MLA' => 'Μάλτα',
        'ZRH' => 'Ζυρίχη',
        'GVA' => 'Γενεύη',
        'RIX' => 'Ρίγα',
        'TLL' => 'Ταλίν',
        'VNO' => 'Βίλνιους',
        'LJU' => 'Λιουμπλιάνα',
        'DBV' => 'Ντουμπρόβνικ',
        'SPU' => 'Σπλιτ',
    ],

    // Stopover types: allowed time between landing and the next flight.
    'stopovers' => [
        'short' => ['label' => 'Σύντομη ανταπόκριση (3-12 ώρες)', 'min_hours' => 3, 'max_hours' => 12],
        'overnight' => ['label' => 'Διανυκτέρευση (12-36 ώρες)', 'min_hours' => 12, 'max_hours' => 36],
        'days' => ['label' => 'Στάση με μέρες', 'min_hours' => 36, 'max_hours' => null],
    ],

    // How many outbound/return options to keep per direction before pairing.
    'keep_per_direction' => 40,
    // Results shown.
    'max_results' => 25,
    // "Anywhere" mode: how many destinations get a full return search.
    'anywhere_top_destinations' => 6,
];
