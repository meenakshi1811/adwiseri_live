<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Scheduled report email wording (client feedback 22-12-2026):
 * "Your X's Report(s) are ready." -> "X's Report(s) are ready.", and
 * "Please find attached file ..." -> "Please find attached Report (PDF) file, ...".
 * Only these sentences change, in every saved Reports template (default and consultancies' own copies).
 */
return new class extends Migration
{
    private const CHANGES = [
        "Your {{consultancy_name}}'s Report(s) are ready." => "{{consultancy_name}}'s Report(s) are ready.",
        'Please find attached file or use the secure download link below.' => 'Please find attached Report (PDF) file, or use the secure download link below.',
        'Please find the attached file or use the secure download link below.' => 'Please find attached Report (PDF) file, or use the secure download link below.',
    ];

    public function up(): void
    {
        $this->apply(self::CHANGES);
    }

    public function down(): void
    {
        $this->apply([
            "{{consultancy_name}}'s Report(s) are ready." => "Your {{consultancy_name}}'s Report(s) are ready.",
            'Please find attached Report (PDF) file, or use the secure download link below.' => 'Please find attached file or use the secure download link below.',
        ]);
    }

    private function apply(array $changes): void
    {
        if (!Schema::hasTable('email_templates')) {
            return;
        }

        foreach (DB::table('email_templates')->where('template_key', 'reports')->get(['id', 'body']) as $row) {
            $body = (string) $row->body;
            $updated = $body;
            foreach ($changes as $from => $to) {
                // Do not turn "...{{consultancy_name}}'s..." into "Your Your..." on the way back.
                if ($from === "{{consultancy_name}}'s Report(s) are ready." && str_contains($updated, "Your {{consultancy_name}}'s Report(s) are ready.")) {
                    continue;
                }
                $updated = str_replace($from, $to, $updated);
            }
            if ($updated !== $body) {
                DB::table('email_templates')->where('id', $row->id)->update(['body' => $updated, 'updated_at' => now()]);
            }
        }
    }
};
