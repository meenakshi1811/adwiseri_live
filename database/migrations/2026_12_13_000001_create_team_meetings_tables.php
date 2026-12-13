<?php

use App\Services\TeamMeetingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** Team Meetings (Communications): online meetings with the account's own users, and each invitee's reply. */
return new class extends Migration {
    public function up(): void
    {
        // Same definition the service uses to create the tables on first use (servers where
        // migrations are not run), so both paths give identical tables.
        app(TeamMeetingService::class)->ensureTablesExist();
    }

    public function down(): void
    {
        Schema::dropIfExists('team_meeting_invitees');
        Schema::dropIfExists('team_meetings');
    }
};
