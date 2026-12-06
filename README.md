# stopover-flights

Προσωπικό site σε Laravel που βρίσκει φθηνές πτήσεις από Ελλάδα για Ευρώπη μέσω ενδιάμεσης πόλης
(π.χ. Αθήνα → Βουδαπέστη → Λισαβόνα), με σύντομη ανταπόκριση, διανυκτέρευση ή στάση με μέρες.

## Τρόποι αναζήτησης

1. **Διαλέγω προορισμό**: εύρος ημερομηνιών αναχώρησης και νύχτες στον προορισμό.
2. **Όπου είναι φθηνά**: χωρίς προορισμό, βρίσκει τους φθηνότερους.
3. **Ένα ΣΚ μέσα στον μήνα**: αναχώρηση Πέμ-Σάβ, επιστροφή Κυρ-Δευ, με ή χωρίς προορισμό.

Τιμές από το [Travelpayouts / Aviasales Data API](https://support.travelpayouts.com/hc/en-us/articles/203956163)
(δωρεάν, τιμές από αναζητήσεις των τελευταίων ημερών). Κάθε πτήση έχει δικό της κουμπί κράτησης.

## Εγκατάσταση

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Βάλε στο `.env` το token σου από το Travelpayouts (Profile → API token):

```
TRAVELPAYOUTS_TOKEN=...
TRAVELPAYOUTS_MARKER=...   # προαιρετικό, το partner id σου
```

Χωρίς token μπορείς να δεις το site με ψεύτικες τιμές βάζοντας `FLIGHTS_DEMO=true` στο `.env`.

Τρέξε `php artisan serve` και άνοιξε http://127.0.0.1:8000

## Ρυθμίσεις

Οι πόλεις αφετηρίας, οι ενδιάμεσοι κόμβοι, οι προορισμοί και τα όρια στάσης είναι στο `config/flights.php`.

## Κώδικας

- `app/Flights/TravelpayoutsProvider.php`: κλήσεις στο API, παράλληλα και με cache 6 ωρών.
- `app/Flights/StopoverSearch.php`: συνδυάζει πτήσεις μέσω κόμβων και φτιάχνει τα ταξίδια με επιστροφή.
- `resources/views/search.blade.php`: η σελίδα αναζήτησης και αποτελεσμάτων.

Tests: `php artisan test`
