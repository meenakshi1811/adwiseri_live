@php
    use App\Support\ModuleAvailability;

    $activeTab = $activeTab ?? 'applications';
    $pageTitles = [
        'applications' => 'Applications',
        'documents' => 'Documents',
        'management' => 'Application Management',
        'tracking' => 'Application Tracking',
    ];
    $pageTitle = $pageTitle ?? ($pageTitles[$activeTab] ?? 'Applications');
    $hasClients = ModuleAvailability::hasClients($user);
    $hasApplications = ModuleAvailability::hasApplications($user);
    $canWrite = ($application_roles->write_only ?? 0) == 1 || ($application_roles->read_write_only ?? 0) == 1;
    $unassignedCount = (int) ($unassignedApplicationsCount ?? 0);
    $hasSiteUsers = ModuleAvailability::hasStaffUsers($user);
    // A blocked section (Users > UAR, Customised Access) also hides the buttons that work in it.
    $applicationsBlocked = section_blocked('Applications', 'applications');
    $documentsBlocked = section_blocked('Applications', 'documents');
    $managementBlocked = section_blocked('Applications', 'management');
@endphp

<div class="col-12 client-btn d-flex justify-content-between align-items-center mb-2">
    <h3 class="text-primary text-center flex-grow-1 text-center m-0">{{ $pageTitle }}</h3>
    {{-- Actions live in the tabs below: "+" (Add) at the right end, other actions (Export) as icons at the
         left end (.tab-tools). Back sits next to Submit in the Documents / Management forms. --}}
</div>

<div class="row m-0 pb-2 module-tab-row">
    @unless(section_blocked('Applications', 'applications'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'applications' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'applications') onclick="window.location.href = '{{ route('applications') }}';" @else onclick="adwiseriShowTabMain('{{ route('applications') }}')" @endif>
        <span class="tab-tools">
            <a href="{{ route('export_applications') }}" class="tab-add tab-tool" title="Export Applications" aria-label="Export Applications"><i class="fa-solid fa-file-export" aria-hidden="true"></i></a>
        </span>
        Applications
        @if($hasClients)
            <a @if($canWrite) href="{{ route('add_application') }}" @else href="#" @endif class="tab-add" title="Add Application" aria-label="Add Application"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @else
            <a @if($canWrite) href="javascript:void(0)" onclick="showNoClientAlert(); return false;" @else href="#" @endif class="tab-add" title="Add Application" aria-label="Add Application"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @endif
    </div>
    @endunless
    @unless(section_blocked('Applications', 'documents'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'documents' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'documents')
            @if($hasApplications)
                onclick="window.location.href = '{{ route('client_documents') }}';"
            @else
                id="documents_zero" style="cursor:pointer;opacity:0.45;"
            @endif
        @else
            onclick="adwiseriShowTabMain('{{ route('client_documents') }}')"
        @endif>
        Documents
        @if($activeTab === 'documents')
            @if(!$hasClients)
                <a href="javascript:void(0)" @if($canWrite) onclick="showNoClientAlert(); return false;" @endif class="tab-add" title="Add Document" aria-label="Add Document"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @elseif($hasApplications)
                <a href="javascript:void(0)" @if($canWrite) id="add_new" data-auto-open="add_document" @endif class="tab-add" title="Add Document" aria-label="Add Document"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @else
                <a href="javascript:void(0)" @if($canWrite) id="add_new_zero" @endif class="tab-add" title="Add Document" aria-label="Add Document"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @endif
        @else
            @if(!$hasClients)
                <a href="javascript:void(0)" onclick="showNoClientAlert(); return false;" class="tab-add" title="Add Document" aria-label="Add Document"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @elseif($hasApplications)
                <a href="{{ route('client_documents', ['open' => 'add_document']) }}" class="tab-add" title="Add Document" aria-label="Add Document"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @else
                <a href="javascript:void(0)" @if($canWrite) id="add_new_zero" @endif class="tab-add" title="Add Document" aria-label="Add Document"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @endif
        @endif
    </div>
    @endunless
    @unless(section_blocked('Applications', 'management'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'management' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'management' && $user->user_type == 'Subscriber')
            @if($hasApplications)
                onclick="window.location.href = '{{ route('user_applications') }}';"
            @else
                id="management_zero" style="cursor:pointer;opacity:0.45;"
            @endif
        @elseif($activeTab === 'management')
            onclick="adwiseriShowTabMain('{{ route('user_applications') }}')"
        @endif>
        Application Management
        @if($activeTab === 'management')
            @if(!$hasApplications)
                <a href="javascript:void(0)" @if($canWrite) id="new_assign_zero" data-auto-open="new_assign" @endif class="tab-add" title="New Application Assignment" aria-label="New Application Assignment"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @elseif($unassignedCount > 0)
                @if($hasSiteUsers)
                    <a href="javascript:void(0)" @if($canWrite) id="new_assign" data-auto-open="new_assign" @endif class="tab-add" title="New Application Assignment" aria-label="New Application Assignment"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
                @else
                    <a href="javascript:void(0)" @if($canWrite) id="new_assign_usr" data-auto-open="new_assign" @endif class="tab-add" title="New Application Assignment" aria-label="New Application Assignment"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
                @endif
            @else
                <a href="javascript:void(0)" @if($canWrite) id="new_assign_zero" data-auto-open="new_assign" @endif class="tab-add" title="New Application Assignment" aria-label="New Application Assignment"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @endif
        @else
            @if($hasApplications)
                <a href="{{ route('user_applications', ['open' => 'new_assign']) }}" class="tab-add" title="New Application Assignment" aria-label="New Application Assignment"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @else
                <a href="javascript:void(0)" @if($canWrite) id="new_assign_zero" @endif class="tab-add" title="New Application Assignment" aria-label="New Application Assignment"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @endif
        @endif
    </div>
    @endunless
    @if($hasApplications)
    @unless(section_blocked('Applications', 'tracking'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'tracking' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'tracking') onclick="window.location.href = '{{ route('user_application_tracking') }}';" @else onclick="adwiseriShowTabMain('{{ route('user_application_tracking') }}')" @endif>
        Application Tracking
    </div>
    @endunless
    @else
    <div class="col-3 border p-1 text-center tab-anchor top_modules" id="app_tracking_zero" style="cursor:pointer;opacity:0.45;">
        Application Tracking
    </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        ['#documents_zero', '#management_zero', '#app_tracking_zero'].forEach(function (selector) {
            var element = document.querySelector(selector);
            if (!element) {
                return;
            }

            element.addEventListener('click', function () {
                if (window.AdwiseriAlert && typeof window.AdwiseriAlert.oops === 'function') {
                    window.AdwiseriAlert.oops('No applications have been created yet.');
                    return;
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        customClass: { icon: 'adwiseri-oops-icon' },
                        title: 'Oops!',
                        text: 'No applications have been created yet.'
                    });
                }
            });
        });
    });
</script>
