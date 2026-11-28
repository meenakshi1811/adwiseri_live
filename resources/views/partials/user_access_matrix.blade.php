@php
    $blockedSections = $blockedSections ?? [];
    $sectionCatalog = \App\Services\SectionAccessService::SECTIONS;
@endphp
<div class="table-wrapper m-0">
    {{-- Own id: "#clientTable" is turned into a paged DataTable by the layout, which would hide modules past row 10. --}}
    <table class="fl-table table table-hover p-0 m-0 uar-matrix" id="uarMatrixTable">
        <tr>
            <th class="text-center">Module</th>
            <th class="text-center">Read</th>
            <th class="text-center">Insert</th>
            <th class="text-center">Update</th>
            <th class="text-center">Delete</th>
            <th class="text-center">Read/Write</th>
        </tr>
        @foreach($matrixRoles as $matrixRole)
        @php
            $moduleKey = strtolower($matrixRole['module']);
            $moduleSections = $sectionCatalog[$matrixRole['module']] ?? [];
            $moduleBlocked = $blockedSections[$matrixRole['module']] ?? [];
        @endphp
        <tr>
            <td class="text-center">{{ $matrixRole['module_label'] ?? $matrixRole['module'] }}</td>
            <td class="text-center">
                <input type="checkbox" class="access-matrix-checkbox" data-module="{{ $matrixRole['module'] }}" {{ $matrixRole['read_only'] == 1 ? 'checked' : '' }} name="{{ $moduleKey }}_read_only" value="1" />
            </td>
            <td class="text-center">
                <input type="checkbox" class="access-matrix-checkbox" data-module="{{ $matrixRole['module'] }}" {{ $matrixRole['write_only'] == 1 ? 'checked' : '' }} name="{{ $moduleKey }}_write_only" value="1" />
            </td>
            <td class="text-center">
                <input type="checkbox" class="access-matrix-checkbox" data-module="{{ $matrixRole['module'] }}" {{ $matrixRole['update_only'] == 1 ? 'checked' : '' }} name="{{ $moduleKey }}_update_only" value="1" />
            </td>
            <td class="text-center">
                <input type="checkbox" class="access-matrix-checkbox" data-module="{{ $matrixRole['module'] }}" {{ $matrixRole['delete_only'] == 1 ? 'checked' : '' }} name="{{ $moduleKey }}_delete_only" value="1" />
            </td>
            <td class="text-center">
                <input type="checkbox" class="access-matrix-checkbox" data-module="{{ $matrixRole['module'] }}" {{ $matrixRole['read_write_only'] == 1 ? 'checked' : '' }} name="{{ $moduleKey }}_read_write_only" value="1" />
            </td>
        </tr>
        @if(!empty($moduleSections))
        {{-- Section-level blocks: the user keeps the module but cannot open the ticked sections. --}}
        <tr class="uar-sections-row">
            <td colspan="6">
                <div class="uar-sections">
                    <span class="uar-sections-label"><i class="fa-solid fa-ban"></i> Block access to:</span>
                    @foreach($moduleSections as $sectionKey => $section)
                        <label class="uar-section-option">
                            <input type="checkbox" class="section-block-checkbox"
                                name="blocked_sections[{{ $matrixRole['module'] }}][]"
                                value="{{ $sectionKey }}"
                                {{ in_array($sectionKey, $moduleBlocked, true) ? 'checked' : '' }} />
                            <span>{{ $section['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </td>
        </tr>
        @endif
        @endforeach
    </table>
</div>
<style>
    .uar-matrix tr.uar-sections-row > td {
        background: #FAFAFF !important;
        padding: 8px 14px 10px !important;
        text-align: left !important;
    }
    .uar-sections {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 18px;
        font-size: 13px;
    }
    .uar-sections-label {
        font-weight: 700;
        color: #B91C1C;
        white-space: nowrap;
    }
    .uar-sections-label .fa-ban { margin-right: 4px; }
    .uar-section-option {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin: 0;
        cursor: pointer;
        white-space: nowrap;
    }
    .uar-section-option input { accent-color: #B91C1C; cursor: pointer; }
    .uar-section-option input:checked + span { color: #B91C1C; font-weight: 600; text-decoration: line-through; }
</style>
