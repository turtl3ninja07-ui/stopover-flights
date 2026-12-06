@php
    $v = fn (string $key, $default = null) => old($key, $input[$key] ?? $default);
    $mode = $v('mode', 'destination');
    $city = fn (?string $code) => $code ? ($cities[$code] ?? $code) : '';
    $money = fn (float $p) => number_format($p, 0, ',', '.').' €';
    $duration = function (?int $m) {
        if ($m === null) return '';
        $d = intdiv($m, 1440); $h = intdiv($m % 1440, 60); $min = $m % 60;
        return trim(($d ? "{$d}μ " : '').($h ? "{$h}ω " : '').(!$d && $min ? "{$min}λ" : ''));
    };
    $days = ['Κυρ', 'Δευ', 'Τρί', 'Τετ', 'Πέμ', 'Παρ', 'Σάβ'];
    $when = fn ($dt) => $days[$dt->dayOfWeek].' '.$dt->format('d/m H:i');
@endphp
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Φθηνές πτήσεις με στάση</title>
    <style>
        :root { --ink:#1d2433; --quiet:#5b6475; --line:#dde2ea; --accent:#1f6feb; --bg:#f6f8fb; --good:#1a7f37; --warn:#9a6700; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color:var(--ink); background:var(--bg); }
        main { max-width: 980px; margin: 0 auto; padding: 24px 16px 64px; }
        h1 { font-size: 26px; margin: 0 0 4px; }
        .sub { color: var(--quiet); margin: 0 0 20px; }
        form, .card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:16px; }
        .modes { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
        .modes label { border:1px solid var(--line); border-radius:999px; padding:8px 14px; cursor:pointer; }
        .modes input { margin-right:6px; }
        .grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px; }
        .field label { display:block; font-size:13px; color:var(--quiet); margin-bottom:4px; }
        input[type=date], input[type=month], input[type=number], select { width:100%; padding:8px; border:1px solid var(--line); border-radius:8px; font-size:15px; background:#fff; }
        button { margin-top:16px; background:var(--accent); color:#fff; border:0; border-radius:8px; padding:10px 20px; font-size:16px; cursor:pointer; }
        .errors, .error { background:#fff1f0; border:1px solid #ffccc7; color:#a8071a; border-radius:8px; padding:10px 14px; margin-bottom:16px; }
        .note { background:#fff8e6; border:1px solid #f5d48a; color:var(--warn); border-radius:8px; padding:10px 14px; margin:16px 0; font-size:14px; }
        .results { display:grid; gap:12px; margin-top:20px; }
        .head { display:flex; justify-content:space-between; align-items:baseline; gap:12px; flex-wrap:wrap; }
        .price { font-size:24px; font-weight:700; }
        .save { color:var(--good); font-size:14px; }
        .meta { color:var(--quiet); font-size:14px; }
        .leg { border-top:1px solid var(--line); margin-top:12px; padding-top:12px; }
        .leg h3 { font-size:14px; margin:0 0 8px; color:var(--quiet); font-weight:600; }
        .flight { display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; padding:6px 0; }
        .stop { margin-left:12px; padding:4px 10px; border-left:3px solid var(--accent); color:var(--accent); font-size:13px; }
        .links a { font-size:13px; margin-left:8px; color:var(--accent); text-decoration:none; border:1px solid var(--accent); border-radius:6px; padding:4px 8px; }
        .links a.book { background:var(--accent); color:#fff; }
        [data-show] { display:none; }
    </style>
</head>
<body>
<main>
    <h1>Φθηνές πτήσεις με στάση</h1>
    <p class="sub">Από Ελλάδα για Ευρώπη, μέσω μιας ενδιάμεσης πόλης που βρίσκει το site.</p>

    @if ($errors->any())
        <div class="errors">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <form method="get" action="{{ route('search') }}" id="search">
        <div class="modes">
            <label><input type="radio" name="mode" value="destination" @checked($mode === 'destination')>Διαλέγω προορισμό</label>
            <label><input type="radio" name="mode" value="anywhere" @checked($mode === 'anywhere')>Όπου είναι φθηνά</label>
            <label><input type="radio" name="mode" value="flexible" @checked($mode === 'flexible')>Ένα ΣΚ μέσα στον μήνα</label>
        </div>

        <div class="grid">
            <div class="field">
                <label for="origin">Από</label>
                <select name="origin" id="origin">
                    @foreach (config('flights.origins') as $code => $name)
                        <option value="{{ $code }}" @selected($v('origin', 'ATH') === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-show="destination flexible">
                <label for="destination">Προς</label>
                <select name="destination" id="destination">
                    <option value="">Οπουδήποτε</option>
                    @foreach (collect(config('flights.destinations'))->sort() as $code => $name)
                        <option value="{{ $code }}" @selected($v('destination') === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" data-show="destination anywhere">
                <label for="depart_from">Αναχώρηση από</label>
                <input type="date" name="depart_from" id="depart_from" value="{{ $v('depart_from', now()->addWeeks(2)->format('Y-m-d')) }}">
            </div>
            <div class="field" data-show="destination anywhere">
                <label for="depart_to">Αναχώρηση έως</label>
                <input type="date" name="depart_to" id="depart_to" value="{{ $v('depart_to', now()->addWeeks(4)->format('Y-m-d')) }}">
            </div>
            <div class="field" data-show="flexible">
                <label for="month">Μήνας</label>
                <input type="month" name="month" id="month" value="{{ $v('month', now()->addMonth()->format('Y-m')) }}">
            </div>
            <div class="field">
                <label for="min_nights">Νύχτες στον προορισμό (από)</label>
                <input type="number" name="min_nights" id="min_nights" min="1" max="30" value="{{ $v('min_nights', 2) }}">
            </div>
            <div class="field">
                <label for="max_nights">Νύχτες στον προορισμό (έως)</label>
                <input type="number" name="max_nights" id="max_nights" min="1" max="30" value="{{ $v('max_nights', 5) }}">
            </div>
            <div class="field">
                <label for="stopover">Στάση στην ενδιάμεση πόλη</label>
                <select name="stopover" id="stopover">
                    @foreach (config('flights.stopovers') as $key => $s)
                        <option value="{{ $key }}" @selected($v('stopover', 'short') === $key)>{{ $s['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" id="stopover-days">
                <label for="stopover_days">Μέρες στάσης (έως)</label>
                <input type="number" name="stopover_days" id="stopover_days" min="2" max="7" value="{{ $v('stopover_days', 3) }}">
            </div>
        </div>
        <label style="display:block;margin-top:12px;font-size:14px"><input type="checkbox" name="include_direct" value="1" @checked($v('include_direct'))> Δείξε και απευθείας πτήσεις</label>
        <button type="submit">Αναζήτηση</button>
    </form>

    @if ($error)
        <div class="error" style="margin-top:16px">{{ $error }}</div>
    @endif

    @if (is_array($results))
        <div class="note">Οι τιμές είναι από αναζητήσεις των τελευταίων ημερών και μπορεί να έχουν αλλάξει. Οι πτήσεις μέσω ενδιάμεσης πόλης είναι <strong>ξεχωριστά εισιτήρια</strong>: αν καθυστερήσει η πρώτη, η δεύτερη δεν καλύπτεται και ίσως χρειαστεί να παραλάβεις και να ξαναπαραδώσεις αποσκευή.</div>

        @if ($results === [])
            <div class="card">Δεν βρέθηκαν συνδυασμοί. Δοκίμασε μεγαλύτερο εύρος ημερομηνιών, άλλο είδος στάσης ή περισσότερες νύχτες.</div>
        @endif

        <div class="results">
            @foreach ($results as $trip)
                <div class="card">
                    <div class="head">
                        <div>
                            <div class="price">{{ $money($trip->price()) }}</div>
                            <div class="meta">{{ $city($trip->outbound->first()->from) }} → {{ $city($trip->outbound->destination()) }} · {{ $trip->nights() }} {{ $trip->nights() === 1 ? 'νύχτα' : 'νύχτες' }}</div>
                        </div>
                        @if ($trip->savings() !== null && $trip->savings() > 0)
                            <div class="save">{{ $money($trip->savings()) }} φθηνότερο από τη φθηνότερη κανονική πτήση ({{ $money($trip->directPrice) }})</div>
                        @endif
                    </div>
                    @foreach (['Πήγαινε' => $trip->outbound, 'Επιστροφή' => $trip->inbound] as $title => $leg)
                        <div class="leg">
                            <h3>{{ $title }} · {{ $leg->hub() ? 'ενδιάμεση στάση: '.$city($leg->hub()) : 'απευθείας' }}</h3>
                            @foreach ($leg->fares as $i => $fare)
                                @if ($i > 0)
                                    <div class="stop">Στάση: {{ $city($fare->from) }}, {{ $duration($leg->stopoverMinutes()) }}</div>
                                @endif
                                <div class="flight">
                                    <div>
                                        <strong>{{ $city($fare->from) }} → {{ $city($fare->to) }}</strong>
                                        <span class="meta">{{ $when($fare->departAt) }} · {{ $duration($fare->durationMinutes) }} · {{ $fare->airline }}{{ $fare->flightNumber }}</span>
                                    </div>
                                    <div class="links">
                                        <strong>{{ $money($fare->price) }}</strong>
                                        @if ($fare->bookingUrl)
                                            <a class="book" href="{{ $fare->bookingUrl }}" target="_blank" rel="noopener">Κράτηση</a>
                                        @endif
                                        <a href="{{ $fare->googleFlightsUrl() }}" target="_blank" rel="noopener">Google Flights</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
</main>
<script>
    const form = document.getElementById('search');
    function sync() {
        const mode = form.querySelector('input[name=mode]:checked').value;
        form.querySelectorAll('[data-show]').forEach(el => {
            const on = el.dataset.show.split(' ').includes(mode);
            el.style.display = on ? 'block' : 'none';
            el.querySelectorAll('input, select').forEach(i => i.disabled = !on);
        });
        const days = document.getElementById('stopover-days');
        const isDays = form.stopover.value === 'days';
        days.style.display = isDays ? 'block' : 'none';
        days.querySelector('input').disabled = !isDays;
    }
    form.addEventListener('change', sync);
    sync();
</script>
</body>
</html>
