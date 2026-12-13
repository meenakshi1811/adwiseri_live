@include('partials.communication_nav_styles')
@php
    $activeTab = $activeTab ?? '';
@endphp
{{-- A page puts its "Add ..." action in its tab as a "+" with @section('tab_add_meeting_notes'). The tabs are
     <button>s, so the "+" is a <span role="button">. --}}
<div class="comm-nav-wrap">
    <div class="comm-nav-tabs">
        @unless(section_blocked('Communication', 'messaging'))
        <button type="button" class="comm-nav-tab {{ $activeTab === 'messaging' ? 'active' : '' }}" onclick="window.location.href='{{ route('messaging') }}'">
            <i class="fa-solid fa-comment-dots"></i>
            Messaging
        </button>
        @endunless
        @unless(section_blocked('Communication', 'meeting_notes'))
        <button type="button" class="comm-nav-tab {{ $activeTab === 'meeting_notes' ? 'active' : '' }}" onclick="window.location.href='{{ route('client_discussion') }}'">
            <i class="fa-solid fa-handshake"></i>
            Meeting Notes
            @yield('tab_add_meeting_notes')
        </button>
        @endunless
        @unless(section_blocked('Communication', 'communication'))
        <button type="button" class="comm-nav-tab {{ $activeTab === 'communication' ? 'active' : '' }}" onclick="window.location.href='{{ route('communications') }}'">
            <i class="fa-solid fa-envelope"></i>
            Communication Log
        </button>
        @endunless
        @unless(section_blocked('Communication', 'team_meetings'))
        <button type="button" class="comm-nav-tab {{ $activeTab === 'team_meetings' ? 'active' : '' }}" onclick="window.location.href='{{ route('team_meetings') }}'">
            <i class="fa-solid fa-video"></i>
            Team Meetings
        </button>
        @endunless
        @unless(section_blocked('Communication', 'email_broadcast'))
        <button type="button" class="comm-nav-tab {{ $activeTab === 'email_broadcast' ? 'active' : '' }}" onclick="window.location.href='{{ route('email_broadcast') }}'">
            <i class="fa-solid fa-paper-plane"></i>
            Email Broadcast
        </button>
        @endunless
    </div>
</div>
