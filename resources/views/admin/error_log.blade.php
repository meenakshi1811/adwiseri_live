@extends('admin.layout.main')

@push('css')
<style>
    /* Fixed column widths: long class names, URLs and messages wrap inside their cells instead of
       stretching the table past the screen. A long message shows 3 lines; click it to see it all. */
    #errorLogTable { table-layout: fixed; width: 100% !important; }
    #errorLogTable th, #errorLogTable td { overflow-wrap: anywhere; word-break: break-word; vertical-align: top; }
    #errorLogTable .col-id { width: 7%; }
    #errorLogTable .col-type { width: 17%; }
    #errorLogTable .col-page { width: 22%; }
    #errorLogTable .col-message { width: 40%; }
    #errorLogTable .col-date { width: 14%; }
    #errorLogTable .err-msg { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; cursor: pointer; }
    #errorLogTable .err-msg.is-open { display: block; -webkit-line-clamp: unset; }
    #errorLogTable .err-page { color: var(--ds-primary-700, #4C3BB7); }
</style>
@endpush

@section('main-section')
        <div class="col-lg-10 column-client">
            <div class="client-dashboard">
                <div class="client-btn d-flex mb-2 ">
                    <form class="form-inline d-flex justify-content-between w-100 align-items-center">
                        <h3 class="text-primary text-center flex-grow-1 text-center m-0">Error Log</h3>
                        <a href="{{ route('error_logs_export') }}" class="btn btn-primary">
                            <i class="fa-solid fa-download"></i> Download
                        </a>
                    </form>
                </div>
                <div class="table-wrapper">
                    <table class="table table-hover table-bordered fl-table" id="errorLogTable">
                        <thead>
                        <tr>
                            <th class="text-center col-id">ID</th>
                            <th class="text-center col-type">Error Type</th>
                            <th class="text-center col-page">Page/Screen</th>
                            <th class="text-center col-message">Message/Description</th>
                            <th class="text-center col-date">DateTime</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($errorLogs as $log)
                        <tr>
                            <td class="text-center">{{ $log->id }}</td>
                            <td class="text-center">{{ $log->error_type }}</td>
                            <td class="text-center"><span class="err-page">{{ $log->page_screen }}</span></td>
                            <td class="text-start"><div class="err-msg" title="Click to show the full message">{{ $log->message }}</div></td>
                            <td class="text-center">{{ $log->created_at ? $log->created_at->format('d-m-Y H:i:s') : '' }}</td>
                        </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
    // Click a shortened message to show it in full (and again to shorten it).
    document.addEventListener('click', function (event) {
        var msg = event.target.closest('#errorLogTable .err-msg');
        if (msg) { msg.classList.toggle('is-open'); }
    });
</script>
@endpush
