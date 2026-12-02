<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Documents Checklist</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111;
            line-height: 1.5;
            margin: 28px 32px;
        }

        .page-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 0 0 10px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }

        .header-table th,
        .header-table td {
            border: 1px solid #111;
            padding: 8px 10px;
            vertical-align: middle;
            text-align: center;
        }

        .header-table th {
            width: 16.66%;
            font-weight: bold;
            background: #f5f5f5;
        }

        /* Folder tree, like Windows Explorer: each section is a folder (bold), its documents the files in it. */
        .section-block {
            margin-bottom: 14px;
        }

        .section-title {
            font-weight: bold;
            font-size: 13px;
            margin: 0 0 4px;
            text-align: left;
        }

        .section-title img {
            width: 16px;
            height: 13px;
            vertical-align: -1px;
            margin-right: 6px;
        }

        .section-count {
            font-weight: normal;
            color: #555;
            font-size: 11px;
        }

        .tree-files {
            border-collapse: collapse;
            margin-left: 7px;
        }

        .tree-files tr {
            page-break-inside: avoid;
        }

        /* The branch column: a vertical line down the folder, with a short tick to each file. */
        .tree-branch {
            width: 16px;
            padding: 0;
            vertical-align: top;
            border-left: 1px solid #8A90A6;
        }

        .tree-branch.is-last {
            border-left: 0;
        }

        .tree-tick {
            width: 13px;
            height: 15px;
            border-bottom: 1px solid #8A90A6;
        }

        .tree-branch.is-last .tree-tick {
            border-left: 1px solid #8A90A6;
        }

        .tree-file {
            padding: 2px 0 3px 4px;
            vertical-align: top;
        }

        .tree-file img.tree-icon {
            width: 11px;
            height: 13px;
            vertical-align: -2px;
            margin-right: 6px;
        }

        .doc-label {
            font-weight: normal;
        }

        .doc-preview-image {
            display: block;
            max-width: 100%;
            max-height: 320px;
            width: auto;
            height: auto;
            border: 1px solid #ccc;
            margin-top: 4px;
        }

        .doc-pdf-note {
            margin-top: 4px;
            font-size: 11px;
            color: #333;
        }

        .format-note {
            margin-top: 28px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="page-title">DOCUMENTS CHECKLIST</div>

    <table class="header-table">
        <tr>
            <th>Client</th>
            <th>Country</th>
            <th>Category</th>
            <th>Given By</th>
            <th>Date</th>
            <th>Time</th>
        </tr>
        <tr>
            <td>{{ $client_name }}</td>
            <td>{{ $country }}</td>
            <td>{{ $category ?? $application_name }}</td>
            <td>{{ $given_by }}</td>
            <td>{{ $date }}</td>
            <td>{{ $time }}</td>
        </tr>
    </table>

    @php
        $folderIcon = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="16" height="13" viewBox="0 0 16 13"><polygon points="0,1 1,0 6,0 7.5,2 0,2" fill="#C98A0E"/><rect x="0" y="2" width="16" height="11" fill="#E8A317"/></svg>');
        $fileIcon = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="11" height="13" viewBox="0 0 11 13"><polygon points="0.5,0.5 7,0.5 10.5,4 10.5,12.5 0.5,12.5" fill="#FFFFFF" stroke="#4F6FC4" stroke-width="1"/><polyline points="7,0.5 7,4 10.5,4" fill="none" stroke="#4F6FC4" stroke-width="1"/><line x1="2.5" y1="7" x2="8.5" y2="7" stroke="#4F6FC4" stroke-width="1"/><line x1="2.5" y1="9.5" x2="8.5" y2="9.5" stroke="#4F6FC4" stroke-width="1"/></svg>');
    @endphp
    @foreach ($sections as $section)
        @php $sectionItems = array_values($section['items'] ?? []); @endphp
        <div class="section-block">
            <div class="section-title"><img src="{{ $folderIcon }}" alt="">{{ $section['title'] }} <span class="section-count">({{ count($sectionItems) }})</span></div>
            <table class="tree-files">
                @foreach ($sectionItems as $index => $item)
                    <tr>
                        <td class="tree-branch{{ $index === count($sectionItems) - 1 ? ' is-last' : '' }}"><div class="tree-tick"></div></td>
                        <td class="tree-file">
                            <img src="{{ $fileIcon }}" class="tree-icon" alt=""><span class="doc-label">{{ $item['label'] }}</span>
                            @if(($item['preview_type'] ?? null) === 'image' && !empty($item['preview_src']))
                                <img src="{{ $item['preview_src'] }}" class="doc-preview-image" alt="{{ $item['label'] }}">
                            @elseif(($item['preview_type'] ?? null) === 'pdf' && !empty($item['file_label']))
                                <div class="doc-pdf-note">Uploaded file: {{ $item['file_label'] }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach

    <div class="format-note">Note :- All Pictures, Certificates, Documents must be clearly visible and in PDF format if possible.</div>
</body>
</html>
