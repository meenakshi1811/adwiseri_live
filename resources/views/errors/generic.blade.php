@php
    /*
     * Friendly error page for every error (404, 403, 419, 500, ...): an illustration, a plain message and
     * a way forward, instead of technical error text. Self-contained (inline styles and drawings) so it
     * still shows when the rest of the site, or the database, is down.
     */
    $code = (int) ($statusCode ?? 500);
    $pages = [
        404 => ['art' => 'search', 'title' => 'Page not found',
            'text' => 'The page you are looking for doesn’t exist or may have been moved. Check the address, or head back and try again.'],
        401 => ['art' => 'lock', 'title' => 'Please sign in',
            'text' => 'You need to be signed in to open this page.'],
        403 => ['art' => 'lock', 'title' => 'Access restricted',
            'text' => 'You don’t have permission to open this page. If you think you should, ask your account owner or administrator to update your access rights.'],
        405 => ['art' => 'search', 'title' => 'This action isn’t available',
            'text' => 'This page can’t be opened this way. Please go back and use the buttons on the screen.'],
        419 => ['art' => 'clock', 'title' => 'Your session has expired',
            'text' => 'For your security, your session timed out. Please sign in again to carry on where you left off.'],
        429 => ['art' => 'hourglass', 'title' => 'Please slow down a little',
            'text' => 'We received a lot of requests in a short time. Please wait a minute, then try again.'],
        500 => ['art' => 'unplugged', 'title' => 'Something went wrong on our side',
            'text' => 'Sorry, we couldn’t complete that just now. Our team has been notified. Please try again in a few minutes.'],
        503 => ['art' => 'maintenance', 'title' => 'We’ll be back shortly',
            'text' => 'adwiseri is being updated to serve you better. Please check back in a few minutes. Thank you for your patience.'],
    ];
    $page = $pages[$code] ?? ($code >= 500
        ? $pages[500]
        : ['art' => 'search', 'title' => 'Something isn’t right', 'text' => $message ?? 'The request could not be completed. Please go back and try again.']);
    $homeUrl = $homeUrl ?? url('/');
    $homeLabel = $homeLabel ?? 'Go to Home';
    $signedIn = $signedIn ?? false;
    $primaryUrl = $code === 419 || $code === 401 ? url('/login') : $homeUrl;
    $primaryLabel = $code === 419 || $code === 401 ? 'Sign in again' : $homeLabel;
    if ($code === 401) { $primaryLabel = 'Sign in'; }
    $supportUrl = $signedIn ? url('/ask_support') : url('/contactus');
    $detail = (!empty($showDetail) && !empty($message) && $message !== $page['text']) ? $message : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{{ $page['title'] }} | adwiseri</title>
    @include('partials.favicon')
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root { --p: #695EEE; --p-dark: #4C3BB7; --p-soft: #EEEDFE; --accent: #D946EF; --ink: #1B1E3C; --ink-2: #5B6178; --line: #E3E1FA; }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: Lato, -apple-system, "Segoe UI", Arial, sans-serif; color: var(--ink); line-height: 1.6;
            background: radial-gradient(1100px 520px at 50% -10%, #ECEAFF 0%, rgba(236, 234, 255, 0) 70%), #F7F7FC;
            display: flex; flex-direction: column; align-items: center; min-height: 100vh; padding: 28px 16px 20px;
        }
        .err-brand { display: inline-flex; align-items: center; text-decoration: none; margin-bottom: 18px; }
        .err-brand img { height: 34px; width: auto; }
        .err-brand span { font: 800 24px "Plus Jakarta Sans", Arial, sans-serif; color: var(--p); display: none; }
        .err-brand.no-logo span { display: inline; }
        .err-card {
            width: 100%; max-width: 620px; background: #fff; border: 1px solid #ECEBF8; border-radius: 22px;
            box-shadow: 0 24px 60px -28px rgba(76, 59, 183, .35); padding: 30px 34px 32px; text-align: center; margin: auto 0;
        }
        .err-art { width: 100%; max-width: 320px; height: auto; display: block; margin: 0 auto 6px; }
        .err-code {
            display: inline-block; font: 800 13px/1 "Plus Jakarta Sans", Arial, sans-serif; letter-spacing: .18em; text-transform: uppercase;
            color: var(--p-dark); background: var(--p-soft); border-radius: 999px; padding: 7px 14px; margin: 4px 0 14px;
        }
        h1 { font: 800 28px/1.2 "Plus Jakarta Sans", Arial, sans-serif; margin: 0 0 10px; color: var(--ink); letter-spacing: -.01em; }
        .err-text { margin: 0 auto; max-width: 470px; color: var(--ink-2); font-size: 16px; }
        .err-detail { margin: 12px auto 0; max-width: 470px; font-size: 13px; color: #8A3B12; background: #FFF6EE; border: 1px solid #FBD9BF; border-radius: 10px; padding: 8px 12px; }
        .err-actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 24px; }
        .err-btn {
            display: inline-flex; align-items: center; gap: 8px; font: 700 14.5px "Plus Jakarta Sans", Arial, sans-serif; text-decoration: none;
            border-radius: 12px; padding: 11px 20px; border: 1.5px solid var(--p); cursor: pointer; transition: transform .15s ease, box-shadow .15s ease;
        }
        .err-btn--primary { background: linear-gradient(135deg, #7C6FF2, var(--p-dark)); color: #fff; border-color: transparent; box-shadow: 0 10px 22px -10px rgba(76, 59, 183, .7); }
        .err-btn--ghost { background: #fff; color: var(--p-dark); }
        .err-btn:hover { transform: translateY(-1px); }
        .err-btn svg { width: 16px; height: 16px; }
        .err-help { margin-top: 18px; font-size: 14px; color: var(--ink-2); }
        .err-help a { color: var(--p-dark); font-weight: 700; }
        .err-ref { margin-top: 10px; font-size: 12.5px; color: #8C91A7; }
        .err-ref b { color: var(--ink-2); font-family: ui-monospace, Consolas, monospace; }
        .err-foot { margin-top: 18px; font-size: 13px; color: #8C91A7; }
        @media (max-width: 520px) {
            .err-card { padding: 22px 18px 24px; border-radius: 18px; }
            h1 { font-size: 23px; }
            .err-text { font-size: 15px; }
            .err-btn { flex: 1 1 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <a class="err-brand" href="{{ url('/') }}" aria-label="adwiseri home">
        <img src="{{ asset('web_assets/images/Style2_violet.png') }}" alt="adwiseri" onerror="this.parentNode.classList.add('no-logo'); this.remove();"><span>adwiseri</span>
    </a>

    <main class="err-card">
        <svg class="err-art" viewBox="0 0 320 220" role="img" aria-label="{{ $page['title'] }}" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="errGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#8B80F4"/><stop offset="1" stop-color="#4C3BB7"/>
                </linearGradient>
            </defs>
            {{-- Soft backdrop, ground shadow and a few floating dots --}}
            <ellipse cx="160" cy="116" rx="132" ry="94" fill="#F1F0FE"/>
            <ellipse cx="160" cy="200" rx="92" ry="8" fill="#E3E1FA"/>
            <circle cx="44" cy="62" r="5" fill="#D946EF" opacity=".55"/>
            <circle cx="282" cy="50" r="7" fill="#A79FF7" opacity=".6"/>
            <circle cx="276" cy="160" r="4" fill="#695EEE" opacity=".45"/>
            <circle cx="52" cy="160" r="6" fill="#A79FF7" opacity=".5"/>

            @switch($page['art'])
                @case('lock')
                    {{-- Shield with a padlock --}}
                    <path d="M160 34 L224 58 V110 C224 152 197 178 160 194 C123 178 96 152 96 110 V58 Z" fill="url(#errGrad)"/>
                    <path d="M160 48 L212 67 V110 C212 144 190 166 160 180 Z" fill="#fff" opacity=".12"/>
                    <path d="M146 104 V91 A14 14 0 0 1 174 91 V104" fill="none" stroke="#fff" stroke-width="8" stroke-linecap="round"/>
                    <rect x="134" y="102" width="52" height="42" rx="9" fill="#fff"/>
                    <circle cx="160" cy="119" r="6" fill="#4C3BB7"/>
                    <rect x="157.5" y="121" width="5" height="12" rx="2.5" fill="#4C3BB7"/>
                    @break

                @case('clock')
                    {{-- Clock that ran out, with a refresh badge --}}
                    <circle cx="156" cy="120" r="64" fill="#fff" stroke="url(#errGrad)" stroke-width="11"/>
                    @foreach([0, 90, 180, 270] as $deg)
                        <rect x="153" y="66" width="6" height="12" rx="3" fill="#C9C4FA" transform="rotate({{ $deg }} 156 120)"/>
                    @endforeach
                    <path d="M156 120 V86" stroke="#4C3BB7" stroke-width="7" stroke-linecap="round"/>
                    <path d="M156 120 L182 134" stroke="#695EEE" stroke-width="6" stroke-linecap="round"/>
                    <circle cx="156" cy="120" r="7" fill="#4C3BB7"/>
                    <circle cx="214" cy="68" r="24" fill="#D946EF"/>
                    <path d="M224 66 A11 11 0 1 1 216 56" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round"/>
                    <path d="M212 50 L219 56 L211 61" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                    @break

                @case('hourglass')
                    {{-- Hourglass: wait a moment --}}
                    <rect x="116" y="40" width="88" height="13" rx="6.5" fill="#4C3BB7"/>
                    <rect x="116" y="181" width="88" height="13" rx="6.5" fill="#4C3BB7"/>
                    <path d="M128 53 H192 C192 92 168 104 168 117 C168 130 192 142 192 181 H128 C128 142 152 130 152 117 C152 104 128 92 128 53 Z" fill="#fff" stroke="#695EEE" stroke-width="5" stroke-linejoin="round"/>
                    <path d="M141 72 H179 C175 90 164 99 160 107 C156 99 145 90 141 72 Z" fill="#A79FF7"/>
                    <path d="M160 110 V150" stroke="#A79FF7" stroke-width="3" stroke-dasharray="4 5" stroke-linecap="round"/>
                    <path d="M137 174 C145 158 155 151 160 149 C165 151 175 158 183 174 Z" fill="url(#errGrad)"/>
                    @break

                @case('unplugged')
                    {{-- Plug and socket pulled apart, with a spark: "something disconnected" --}}
                    <path d="M18 142 C58 142 70 122 106 122" fill="none" stroke="#4C3BB7" stroke-width="8" stroke-linecap="round"/>
                    <rect x="102" y="104" width="40" height="36" rx="8" fill="url(#errGrad)"/>
                    <rect x="142" y="111" width="16" height="7" rx="2.5" fill="#4C3BB7"/>
                    <rect x="142" y="126" width="16" height="7" rx="2.5" fill="#4C3BB7"/>
                    <path d="M176 82 L168 101 H177 L170 120 L189 96 H180 L186 82 Z" fill="#FFB020"/>
                    <rect x="198" y="94" width="44" height="54" rx="10" fill="#fff" stroke="#695EEE" stroke-width="5"/>
                    <rect x="205" y="110" width="12" height="7" rx="2.5" fill="#4C3BB7"/>
                    <rect x="205" y="125" width="12" height="7" rx="2.5" fill="#4C3BB7"/>
                    <path d="M242 121 C268 121 278 142 304 142" fill="none" stroke="#4C3BB7" stroke-width="8" stroke-linecap="round"/>
                    @break

                @case('maintenance')
                    {{-- Traffic cone and a gear: work in progress --}}
                    <path d="M160 44 L190 178 H130 Z" fill="#FF8A3D"/>
                    <path d="M151 86 H169 L174 108 H146 Z" fill="#fff"/>
                    <path d="M142 126 H178 L183 148 H137 Z" fill="#fff"/>
                    <rect x="110" y="174" width="100" height="15" rx="6" fill="#4C3BB7"/>
                    <circle cx="236" cy="92" r="24" fill="none" stroke="#695EEE" stroke-width="10" stroke-dasharray="9 6.7"/>
                    <circle cx="236" cy="92" r="15" fill="none" stroke="#695EEE" stroke-width="6"/>
                    <circle cx="236" cy="92" r="5" fill="#4C3BB7"/>
                    <circle cx="86" cy="112" r="15" fill="none" stroke="#A79FF7" stroke-width="7" stroke-dasharray="6 4.5"/>
                    <circle cx="86" cy="112" r="4" fill="#A79FF7"/>
                    @break

                @default
                    {{-- Browser window and a magnifying glass: "we looked, it isn't here" --}}
                    <rect x="62" y="46" width="182" height="132" rx="13" fill="#fff" stroke="#D9D6FB" stroke-width="2"/>
                    <path d="M62 59 A13 13 0 0 1 75 46 H231 A13 13 0 0 1 244 59 V70 H62 Z" fill="#F3F2FF"/>
                    <circle cx="79" cy="58" r="4" fill="#FF8A8A"/><circle cx="92" cy="58" r="4" fill="#FFC75A"/><circle cx="105" cy="58" r="4" fill="#6FD39B"/>
                    <rect x="82" y="88" width="92" height="9" rx="4.5" fill="#E6E4FB"/>
                    <rect x="82" y="105" width="128" height="9" rx="4.5" fill="#E6E4FB"/>
                    <rect x="82" y="122" width="108" height="9" rx="4.5" fill="#E6E4FB"/>
                    <rect x="82" y="139" width="70" height="9" rx="4.5" fill="#E6E4FB"/>
                    <path d="M230 152 L262 186" stroke="#4C3BB7" stroke-width="13" stroke-linecap="round"/>
                    <circle cx="206" cy="128" r="35" fill="#fff" fill-opacity=".92" stroke="url(#errGrad)" stroke-width="10"/>
                    <text x="206" y="142" text-anchor="middle" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="38" font-weight="800" fill="#695EEE">?</text>
            @endswitch
        </svg>

        <span class="err-code">Error {{ $code }}</span>
        <h1>{{ $page['title'] }}</h1>
        <p class="err-text">{{ $page['text'] }}</p>
        @if($detail)
            <p class="err-detail">{{ $detail }}</p>
        @endif

        <div class="err-actions">
            <a class="err-btn err-btn--primary" href="{{ $primaryUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @if($code === 419 || $code === 401)
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>
                    @else
                        <path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>
                    @endif
                </svg>
                {{ $primaryLabel }}
            </a>
            @if($code === 429 || $code >= 500)
                <a class="err-btn err-btn--ghost" href="javascript:location.reload()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 4v5h-5"/></svg>
                    Try again
                </a>
            @else
                <a class="err-btn err-btn--ghost" href="javascript:history.back()" id="errBack">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
                    Go back
                </a>
            @endif
        </div>

        <p class="err-help">Need help? <a href="{{ $supportUrl }}">Contact support</a></p>
        @if(!empty($reference))
            <p class="err-ref">If you contact support, please quote reference <b>#{{ $reference }}</b></p>
        @endif
    </main>

    <p class="err-foot">&copy; {{ date('Y') }} adwiseri. All rights reserved.</p>

    <script>
        // No page to go back to (opened from a link or bookmark): hide "Go back".
        if (window.history.length <= 1) { var b = document.getElementById('errBack'); if (b) { b.style.display = 'none'; } }
    </script>
</body>
</html>
