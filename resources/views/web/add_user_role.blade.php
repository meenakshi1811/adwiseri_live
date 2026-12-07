@extends('web.layout.main')

@section('main-section')

        <div class="col-lg-10 column-client">
            <div class="client-dashboard">
                <div id="new_assignment" class="col">
                  <h3 class="text-primary entry-form-title">Edit UAR (User Access Rights)</h3>
                  <form id="user_role_form" class="register-box login-box" method="POST" action="{{ route('user_role_post') }}" enctype="multipart/form-data" style="width: 100%;">
                    @csrf
                    <input type="hidden" name="local_time" class="localtime" />
                    <div class="row">
                        @php
                            $oldIds = collect((array) old('user_ids', []))->map(fn ($v) => (string) $v);
                            $pickedIds = $oldIds->isNotEmpty() ? $oldIds : collect(isset($staff) && $staff ? [(string) $staff->id] : []);
                            $presetKeyNow = $detectedAccessType ?? 'limited_access';
                            $presetNow = $accessPresets[$presetKeyNow] ?? reset($accessPresets);
                        @endphp
                        {{-- Both pickers on one line (label above each), so the matrix fits on the screen. --}}
                        <div class="col-md-6 p-1 uar-field">
                            <label for="uar-user-toggle">User/Advisor<span class="text-danger" style="font-size: 18px;">*</span></label>
                            {{-- Several staff (or All) can be given the same rights in one go. --}}
                            <div class="dropdown uar-picker @error('user_id') is-invalid @enderror" id="uar-user-picker">
                                <button type="button" class="form-select text-start uar-picker-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" id="uar-user-toggle">Select User/Advisor</button>
                                <div class="dropdown-menu w-100 uar-picker-menu" aria-labelledby="uar-user-toggle">
                                    <label class="uar-pick uar-pick-all">
                                        <input type="checkbox" id="uar-user-all" />
                                        <span><strong>All</strong> <small class="text-muted">({{ $siteusers->count() }} staff)</small></span>
                                    </label>
                                    <div class="dropdown-divider"></div>
                                    @foreach($siteusers as $u)
                                    <label class="uar-pick">
                                        <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" class="uar-user-check" data-name="{{ $u->name }} ({{ $u->id }})" {{ $pickedIds->contains((string) $u->id) ? 'checked' : '' }} />
                                        <span>{{ $u->name }} ({{ $u->id }})</span>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                            <small class="text-muted d-block mt-1" id="uar-user-note">Tick one user to edit their rights, or several (or All) to give the same rights.</small>
                            @error('user_id')
                                <span class="invalid-feedback d-block" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-6 p-1 uar-field">
                            <label for="uar-access-toggle">Access Rights<span class="text-danger" style="font-size: 18px;">*</span></label>
                            {{-- The six options in a dropdown (title and description), so the matrix below fits on screen. --}}
                            <div class="dropdown uar-picker" id="uar-access-picker">
                                <button type="button" class="form-select text-start uar-picker-toggle uar-access-toggle" data-bs-toggle="dropdown" aria-expanded="false" id="uar-access-toggle">
                                    <strong class="uar-access-title">{{ $presetNow['label'] }}</strong>
                                    <small class="d-block text-muted uar-access-desc">{{ $presetNow['description'] }}</small>
                                </button>
                                <div class="dropdown-menu w-100 uar-picker-menu" aria-labelledby="uar-access-toggle">
                                    @foreach($accessPresets as $presetKey => $preset)
                                    <label class="uar-pick uar-access-option">
                                        <input type="radio" name="access_type" onclick="change_access(this);" value="{{ $presetKey }}" class="access-type-radio" data-title="{{ $preset['label'] }}" data-desc="{{ $preset['description'] }}" {{ $presetKeyNow === $presetKey ? 'checked' : '' }} />
                                        <span>
                                            <strong>{{ $preset['label'] }}</strong>
                                            <small class="d-block text-muted">{{ $preset['description'] }}</small>
                                        </span>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12 p-1" id="access_table">
                          @include('partials.user_access_matrix', ['matrixRoles' => $matrixRoles, 'blockedSections' => $blockedSections ?? []])
                        </div>
                        <div class="col-md-12 p-1">
                            <button type="submit" class="btn btn-primary btn-fit btn-fit-sm-full d-block mx-auto">Apply Changes</button>
                        </div>
                    </div>
                </form>
                </div>
            </div>
        </div>
    </div>

  </div>

  <style>
    #access_table.access-matrix-locked {
      opacity: 0.85;
    }

    #access_table.access-matrix-locked .access-matrix-checkbox {
      cursor: not-allowed;
    }

    /* About 30% narrower than the page column and centred, with compact rows, so the pickers and the whole
       matrix fit on one screen without scrolling. Full width on tablets and phones. */
    #user_role_form {
      width: 100%;
      max-width: 100%;
      margin: 0 auto 8px !important;
      padding: 12px 16px 14px !important;
    }
    @media (min-width: 992px) {
      #user_role_form { max-width: 70% !important; min-width: 760px; }
    }
    /* Laptop screens: a little wider than 70% so the section lists wrap less and the page stays short */
    @media (min-width: 992px) and (max-width: 1599.98px) {
      #user_role_form { max-width: 900px !important; min-width: 0; }
    }
    #new_assignment > .entry-form-title { margin: 6px auto 10px !important; }
    #user_role_form .uar-field > label { display: block; font-weight: 600; margin: 0 0 4px; }
    #user_role_form #uar-user-note { font-size: 12px; line-height: 1.35; }
    #user_role_form .uar-access-toggle { padding-top: .3rem; padding-bottom: .3rem; }
    #user_role_form .uar-access-toggle small { font-size: 12px; }
    #user_role_form #access_table { padding-top: 8px !important; }

    /* Matrix: tighter rows and smaller text */
    #user_role_form .uar-matrix th,
    #user_role_form .uar-matrix td {
      padding: 3px 8px !important;
      font-size: 13px !important;
      line-height: 1.25 !important;
      vertical-align: middle !important;
    }
    #user_role_form .uar-matrix input[type="checkbox"] { width: 15px; height: 15px; margin: 0; vertical-align: middle; }
    #user_role_form .uar-matrix tr.uar-sections-row > td { padding: 2px 12px 3px !important; }
    #user_role_form .uar-sections { font-size: 12px; gap: 0 14px; line-height: 1.25; }
    #user_role_form .uar-sections-label,
    #user_role_form .uar-section-option,
    #user_role_form .uar-section-option span { font-size: 12px !important; line-height: 1.25 !important; }
    #user_role_form .uar-section-option input { width: 13px; height: 13px; }
    #user_role_form button[type="submit"] { margin-top: 6px; }

    /* Apply Changes: sized to its label and centred (full width only on phones, via .btn-fit-sm-full). */
    #user_role_form button[type="submit"] {
      display: block;
      margin-left: auto;
      margin-right: auto;
    }

    /* User and Access Rights pickers: dropdowns that stay open while ticking. */
    .uar-picker-toggle {
      width: 100%;
      min-height: 38px;
      white-space: normal;
      background-color: #fff;
    }
    .uar-access-toggle { padding-top: .45rem; padding-bottom: .45rem; }
    .uar-picker-menu {
      max-height: 340px;
      overflow-y: auto;
      padding: .35rem;
    }
    .uar-pick {
      display: flex;
      align-items: flex-start;
      gap: .6rem;
      margin: 0;
      padding: .45rem .6rem;
      border-radius: 6px;
      cursor: pointer;
      text-align: left;
    }
    .uar-pick:hover { background: #F3F1FF; }
    .uar-pick input { margin-top: .25rem; flex: none; accent-color: #695EEE; }
    .uar-access-option + .uar-access-option { border-top: 1px solid #f0f0f0; }
    .uar-picker.is-invalid .uar-picker-toggle { border-color: #dc3545; }
  </style>

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js">
  </script>
  <script>
    const accessPresetPermissions = @json($presetPermissionsForJs);
    // Each staff member's current rights: { id: { access_type, perms: {Module: {...}}, blocked: {Module: [keys]} } }
    const staffRights = @json($staffRights ?? []);
    const permissionFields = ['read_only', 'write_only', 'update_only', 'delete_only', 'read_write_only'];

    function applyPresetPermissions(accessType) {
      const permissions = accessPresetPermissions[accessType];
      if (!permissions) {
        return;
      }

      Object.keys(permissions).forEach(function(module) {
        const prefix = module.toLowerCase() + '_';
        permissionFields.forEach(function(field) {
          const checked = Number(permissions[module][field]) === 1;
          $('input[name="' + prefix + field + '"]').prop('checked', checked);
        });
      });
    }

    function lockAccessMatrix(locked) {
      $('#access_table .access-matrix-checkbox').prop('disabled', locked);
      $('#access_table').toggleClass('access-matrix-locked', locked);
      // Section blocks belong to Customised Access only: the presets are fixed, so hide them there.
      // Disabled inputs are not sent, so a preset also saves with no blocks.
      $('#access_table tr.uar-sections-row').toggle(!locked);
      $('#access_table .section-block-checkbox').prop('disabled', locked);
    }

    function change_access(elem) {
      const access = elem.value;
      // Show the chosen option (title + description) on the dropdown button and close it.
      $('#uar-access-toggle .uar-access-title').text(elem.dataset.title || '');
      $('#uar-access-toggle .uar-access-desc').text(elem.dataset.desc || '');
      const accessToggle = document.getElementById('uar-access-toggle');
      if (accessToggle && window.bootstrap && bootstrap.Dropdown) {
        bootstrap.Dropdown.getOrCreateInstance(accessToggle).hide();
      }

      if (access === 'limited_access') {
        lockAccessMatrix(false);
        return;
      }

      applyPresetPermissions(access);
      lockAccessMatrix(true);
    }

    $(document).ready(function() {
      const selectedAccess = $('input[name="access_type"]:checked').val();

      if (selectedAccess && selectedAccess !== 'limited_access') {
        applyPresetPermissions(selectedAccess);
        lockAccessMatrix(true);
      } else {
        lockAccessMatrix(false);
      }

      // --- User picker: one, several or All staff ---
      const $userChecks = $('.uar-user-check');

      function setAccessButton(title, desc) {
        $('#uar-access-toggle .uar-access-title').text(title);
        $('#uar-access-toggle .uar-access-desc').text(desc);
      }

      // Shows one set of rights in the form: the option, the grid ticks and the section blocks.
      function showRights(rights) {
        const radio = $('.access-type-radio[value="' + rights.access_type + '"]');
        radio.prop('checked', true);
        setAccessButton(radio.data('title') || '', radio.data('desc') || '');
        Object.keys(rights.perms || {}).forEach(function (module) {
          const prefix = module.toLowerCase() + '_';
          permissionFields.forEach(function (field) {
            $('input[name="' + prefix + field + '"]').prop('checked', Number(rights.perms[module][field]) === 1);
          });
        });
        $('#access_table .section-block-checkbox').each(function () {
          const module = (this.name.match(/^blocked_sections\[(.+)\]\[\]$/) || [])[1];
          const keys = (rights.blocked && rights.blocked[module]) || [];
          this.checked = keys.indexOf(this.value) !== -1;
        });
        lockAccessMatrix(rights.access_type !== 'limited_access');
      }

      // Selected users have different rights: nothing preselected, so nobody's rights are changed
      // by mistake. Choosing an option below applies it to all of them.
      function showMixedRights(count) {
        $('.access-type-radio').prop('checked', false);
        setAccessButton('Different rights (' + count + ' users)', 'The selected users do not all have the same rights. Choose an option to give all of them the same rights.');
        $('#access_table .access-matrix-checkbox, #access_table .section-block-checkbox').prop('checked', false);
        lockAccessMatrix(true);
      }

      function sameRights(a, b) {
        return JSON.stringify([a.access_type, a.perms, a.blocked]) === JSON.stringify([b.access_type, b.perms, b.blocked]);
      }

      // Called whenever the user selection changes.
      function loadPickedRights() {
        const rights = $userChecks.filter(':checked').map(function () { return staffRights[this.value]; }).get().filter(Boolean);
        if (!rights.length) {
          return;
        }
        if (rights.every(function (r) { return sameRights(r, rights[0]); })) {
          showRights(rights[0]);
        } else {
          showMixedRights(rights.length);
        }
      }

      function refreshUserPicker() {
        const picked = $userChecks.filter(':checked');
        const total = $userChecks.length;
        let label = 'Select User/Advisor';
        if (picked.length === total && total > 1) {
          label = 'All (' + total + ' staff)';
        } else if (picked.length > 2) {
          label = picked.length + ' users selected';
        } else if (picked.length > 0) {
          label = picked.map(function () { return this.dataset.name; }).get().join(', ');
        }
        $('#uar-user-toggle').text(label);
        $('#uar-user-all').prop('checked', total > 0 && picked.length === total)
          .prop('indeterminate', picked.length > 0 && picked.length < total);
        $('#uar-user-note').text(picked.length > 1
          ? 'The rights below will be applied to all ' + picked.length + ' selected users.'
          : 'Tick one user to edit their rights, or several (or All) to give the same rights.');
      }

      $('#uar-user-all').on('change', function () {
        $userChecks.prop('checked', this.checked);
        refreshUserPicker();
        loadPickedRights();
      });
      $userChecks.on('change', function () {
        refreshUserPicker();
        loadPickedRights();
      });
      refreshUserPicker();
      if (!@json(old('access_type') !== null)) {
        loadPickedRights();
      }

      $('#user_role_form').on('submit', function(event) {
        if ($userChecks.filter(':checked').length === 0) {
          event.preventDefault();
          Swal.fire({ icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: 'Oops!', text: 'Please select at least one user/advisor.' });
          return false;
        }
        if ($('.access-type-radio:checked').length === 0) {
          event.preventDefault();
          Swal.fire({ icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: 'Oops!', text: 'The selected users have different rights. Please choose the access rights to give them.' });
          return false;
        }
        $('#access_table .access-matrix-checkbox').prop('disabled', false);
      });
    });
  </script>

  @if(session()->has('role_added'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: '{{ session('role_added') }}'
      })
    </script>
  @endif

  @if(session()->has('deleted'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Application Assignment deleted successfully.'
      })
    </script>

  @endif
  @if(session()->has('assignment_added'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Application assigned successfully.'
      })
    </script>

  @endif
  @if(session()->has('assignment_updated'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Application assignment updated.'
      })
    </script>

  @endif

@endsection()
