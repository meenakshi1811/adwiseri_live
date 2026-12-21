{{--
    Support module (subscriber, staff and affiliate): "FAQs" in the theme colour on one line with the
    "Ask For Support (Raise Ticket)" button at the far right, then the questions in 3 columns
    (2 on tablets, 1 on phones) so the whole list fits on one screen. Each answer opens under its question.

    Takes $faqs, $askUrl (the Raise Ticket page) and $canAsk (whether this user may raise a ticket).
--}}
<style>
    .support-faqs-bar { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 10px; margin: 4px 0 12px; }
    .support-faqs-bar h4 { grid-column: 2; margin: 0; font-size: 20px; font-weight: 700; color: var(--adwiseri-primary, #695EEE); text-align: center; }
    .support-faqs-bar .support-ask-btn { grid-column: 3; justify-self: end; white-space: nowrap; }
    .support-faqs-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px 12px; align-items: start; }
    .support-faq { border: 1px solid #E2E6F0; border-radius: 10px; background: #fff; overflow: hidden; }
    .support-faq__q { width: 100%; display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 0; background: transparent;
        text-align: left; font-size: 13.5px; font-weight: 600; line-height: 1.35; color: #1B1E3C; min-height: 46px; }
    .support-faq__q:hover { background: #F0F3FF; }
    .support-faq__q .support-faq__n { flex: 0 0 auto; min-width: 26px; height: 22px; padding: 0 5px; border-radius: 6px; background: #EEF1F8;
        color: var(--adwiseri-primary, #695EEE); font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    .support-faq__q .support-faq__text { flex: 1 1 auto; }
    .support-faq__q .fa-chevron-down { flex: 0 0 auto; font-size: 11px; color: var(--adwiseri-primary, #695EEE); transition: transform .2s; }
    .support-faq__q[aria-expanded="true"] { background: #F0F3FF; color: var(--adwiseri-primary, #695EEE); }
    .support-faq__q[aria-expanded="true"] .fa-chevron-down { transform: rotate(180deg); }
    .support-faq__a { padding: 2px 12px 10px 44px; font-size: 13px; line-height: 1.55; color: #4b5563; }
    @media (max-width: 1199.98px) { .support-faqs-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767.98px) {
        .support-faqs-grid { grid-template-columns: minmax(0, 1fr); }
        .support-faqs-bar { grid-template-columns: minmax(0, 1fr); justify-items: center; }
        .support-faqs-bar h4, .support-faqs-bar .support-ask-btn { grid-column: 1; justify-self: center; }
    }
</style>

<div class="support-faqs">
    <div class="support-faqs-bar">
        <h4>FAQs</h4>
        @if ($canAsk)
            <a href="{{ $askUrl }}" class="btn btn-primary support-ask-btn">
                <i class="fa-solid fa-ticket me-1"></i> Ask For Support (Raise Ticket)
            </a>
        @endif
    </div>

    <div class="support-faqs-grid">
        @foreach ($faqs as $index => $faq)
            <div class="support-faq">
                <button class="support-faq__q" type="button" data-bs-toggle="collapse" data-bs-target="#supportFaq{{ $faq->id }}"
                    aria-expanded="false" aria-controls="supportFaq{{ $faq->id }}">
                    <span class="support-faq__n">{{ $index + 1 }}</span>
                    <span class="support-faq__text">{{ $faq->question }}</span>
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="collapse" id="supportFaq{{ $faq->id }}">
                    <div class="support-faq__a">{{ $faq->answer }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
