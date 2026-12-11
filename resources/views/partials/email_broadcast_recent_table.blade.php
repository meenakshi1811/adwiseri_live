{{-- The latest EB Log entries (EmailBroadcastLogService rows, newest first). EB Log holds the full history. --}}
<div class="table-responsive eb-recent-wrap">
    <table class="table table-sm table-hover mb-0 eb-recent-table">
        <thead>
            <tr>
                <th>Broadcast Name</th>
                <th>Sent To</th>
                <th class="text-center">Recipients</th>
                <th class="text-center">Emails Sent</th>
                <th>Sent By</th>
                <th>DateTime</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentBroadcasts as $broadcast)
            <tr>
                <td class="eb-recent-name" title="{{ $broadcast['broadcast_name'] }}">{{ $broadcast['broadcast_name'] }}</td>
                <td>{{ $broadcast['sent_to'] }}</td>
                <td class="text-center">{{ number_format((int) $broadcast['recipients']) }}</td>
                <td class="text-center">{{ number_format((int) $broadcast['emails_sent']) }}</td>
                <td>{{ $broadcast['sent_by'] }}</td>
                <td class="text-nowrap">{{ $broadcast['datetime'] }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center text-muted py-4">No broadcasts sent yet.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
