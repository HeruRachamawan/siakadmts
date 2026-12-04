<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Naskah Soal - {{ $package->title }}</title>
    <style id="page-size-style">
        @page {
            size: 215mm 330mm; /* Standar F4 / Folio Portrait Indonesia */
            margin-top: 5mm;    /* Atas hemat 5mm (ruang kosong atas rapat) */
            margin-bottom: 8mm; /* Bawah aman 8mm (anti-terpotong roller printer) */
            margin-left: 10mm;  /* Samping kiri 1cm */
            margin-right: 10mm; /* Samping kanan 1cm */
        }
    </style>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            line-height: 1.25;
            color: #000;
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Screen Sheet Container with realistic Paper preview */
        .print-sheet {
            background: #fff;
            max-width: 215mm;
            min-height: 330mm;
            margin: 110px auto 30px auto;
            padding: 12mm 14mm;
            box-shadow: 0 8px 30px rgba(0,0,0,0.18);
            border-radius: 4px;
            box-sizing: border-box;
            transition: all 0.2s ease;
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            line-height: 1.25;
        }

        /* Harmonisasi menyeluruh font & angka Times New Roman */
        .print-sheet,
        .print-sheet *,
        .content-container,
        .content-container *,
        .question-item,
        .q-number,
        .q-text,
        .q-text *,
        .options-container,
        .options-list,
        .options-list *,
        .options-grid-table,
        .options-grid-table *,
        .opt-label,
        .opt-label-complex,
        .opt-box,
        .opt-text,
        .akm-table,
        .akm-table *,
        .meta-table,
        .meta-table *,
        .petunjuk,
        .petunjuk * {
            font-family: 'Times New Roman', 'Cambria Math', Times, serif !important;
        }

        /* DENSITY: KOMPAK (DEFAULT FIT MAKSIMAL 2 LEMBAR / 4 MUKA) */
        body.density-compact .print-sheet {
            font-size: 9.5pt;
            line-height: 1.16;
        }
        body.density-compact .header-kop {
            padding-bottom: 3px;
            margin-bottom: 4px;
        }
        body.density-compact .meta-table {
            font-size: 8.5pt !important;
            margin-bottom: 4px !important;
        }
        body.density-compact .meta-table td {
            padding: 1px 3px !important;
        }
        body.density-compact .petunjuk {
            font-size: 7.5pt !important;
            padding: 2.5px 6px !important;
            margin-bottom: 4px !important;
        }
        body.density-compact .petunjuk ol {
            margin: 1.5px 0 0 14px !important;
        }
        body.density-compact .section-title {
            margin: 5px 0 2px 0 !important;
            padding-bottom: 1px !important;
            font-size: 9.5pt !important;
        }
        body.density-compact .section-desc {
            margin: 1px 0 3px 0 !important;
            font-size: 8.5pt !important;
        }
        body.density-compact .question-item {
            margin-bottom: 4.5px !important;
        }
        body.density-compact .q-text p {
            margin: 0 0 1.5px 0 !important;
        }
        body.density-compact .options-container {
            margin-top: 1.5px !important;
        }
        body.density-compact .options-list {
            margin: 1px 0 0 0 !important;
        }
        body.density-compact .options-list li {
            margin-bottom: 0.5px !important;
        }
        body.density-compact .options-grid-table td {
            padding: 1px 6px 1px 0 !important;
        }
        body.density-compact .short-answer-line {
            margin-top: 1.5px !important;
            font-size: 9pt !important;
        }
        body.density-compact .akm-table {
            font-size: 8.5pt !important;
            margin: 2px 0 5px 0 !important;
        }
        body.density-compact .akm-table th,
        body.density-compact .akm-table td {
            padding: 1.5px 4px !important;
        }
        body.density-compact .q-img:not(.q-img-side) {
            max-height: 90px;
            margin: 3px 0 3px 20px !important;
        }
        .stimulus-compact-box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 3px 6px;
            margin: 2px 0 5px 0;
            text-align: justify;
            font-size: 8.5pt;
            line-height: 1.2;
        }
        .stimulus-compact-box p {
            margin: 0 0 1.5px 0;
        }
        .stimulus-compact-inline {
            margin: 1px 0 4px 0;
            font-size: 8.5pt;
            font-style: italic;
            color: #1e293b;
        }

        /* DENSITY: NORMAL (UNTUK SOAL SEDIKIT / 20 SOAL) */
        body.density-normal .print-sheet {
            font-size: 10.5pt;
            line-height: 1.32;
        }
        body.density-normal .header-kop {
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        body.density-normal .meta-table {
            font-size: 9.5pt;
            margin-bottom: 8px;
        }
        body.density-normal .meta-table td {
            padding: 2px 4px;
        }
        body.density-normal .petunjuk {
            font-size: 8.5pt;
            padding: 5px 10px;
            margin-bottom: 10px;
        }
        body.density-normal .section-title {
            margin: 12px 0 6px 0;
            font-size: 10.5pt;
        }
        body.density-normal .question-item {
            margin-bottom: 12px;
        }
        body.density-normal .q-img {
            max-height: 140px;
            margin: 6px 0 6px 24px;
        }

        /* SCALING ZOOM PRESETS */
        body.scale-100 .print-sheet { zoom: 1; }
        body.scale-95 .print-sheet { zoom: 0.95; }
        body.scale-90 .print-sheet { zoom: 0.90; }
        body.scale-85 .print-sheet { zoom: 0.85; }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .meta-table td {
            vertical-align: top;
        }

        .petunjuk {
            border: 1px solid #000;
            background-color: #fafafa;
        }
        .petunjuk strong { text-transform: uppercase; }

        /* Multi-column layout */
        .content-container {
            width: 100%;
        }
        .col-2 {
            column-count: 2;
            column-gap: 18px;
            column-rule: 1px dashed #cbd5e1;
            text-align: justify;
        }

        /* Anti-clipping protections */
        .question-item {
            break-inside: avoid;
            page-break-inside: avoid;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .question-item::after {
            content: "";
            display: table;
            clear: both;
        }
        .q-number {
            font-weight: bold;
            float: left;
            width: 20px;
        }
        .q-text {
            margin-left: 22px;
            display: block;
            text-indent: 0 !important;
        }
        .q-text p, .q-text div, .q-text span {
            text-indent: 0 !important;
        }
        .q-text p {
            margin: 0 0 3px 0;
        }
        .q-text table {
            border-collapse: collapse;
            width: 100%;
            margin: 4px 0;
            font-size: 8.5pt;
        }
        .q-text th, .q-text td {
            border: 1px solid #444;
            padding: 2.5px 5px;
        }
        .q-text th {
            background-color: #f2f2f2;
        }
        .q-text ul {
            list-style-type: disc;
            padding-left: 16px;
            margin: 3px 0;
        }
        .q-text ol {
            list-style-type: decimal;
            padding-left: 16px;
            margin: 3px 0;
        }
        .q-text ol.list-paren-num {
            counter-reset: item;
            list-style: none !important;
            padding-left: 18px;
        }
        .q-text ol.list-paren-num > li {
            counter-increment: item;
            position: relative;
            margin-bottom: 1.5px;
        }
        .q-text ol.list-paren-num > li::before {
            content: "(" counter(item) ") ";
            font-weight: bold;
            display: inline-block;
            margin-left: -18px;
            width: 18px;
        }
        .q-text ol.list-paren-alpha {
            counter-reset: alpha-item;
            list-style: none !important;
            padding-left: 18px;
        }
        .q-text ol.list-paren-alpha > li {
            counter-increment: alpha-item;
            position: relative;
            margin-bottom: 1.5px;
        }
        .q-text ol.list-paren-alpha > li::before {
            content: "(" counter(alpha-item, lower-alpha) ") ";
            font-weight: bold;
            display: inline-block;
            margin-left: -18px;
            width: 18px;
        }
        .q-text ul.list-dash { list-style-type: '– '; }
        .q-text ul.list-check { list-style-type: '✓ '; }
        .q-text ul.list-arrow { list-style-type: '➢ '; }
        .q-img {
            display: block;
            max-width: 95%;
            border: 1px solid #ccc;
            padding: 2px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .q-text img,
        .answer-key-box img {
            display: block;
            max-width: 95%;
            max-height: 155px;
            width: auto;
            height: auto;
            margin: 4px 0;
            border: 1px solid #ccc;
            padding: 2px;
            object-fit: contain;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .q-img.q-img-above {
            margin: 0 0 4px 0 !important;
        }
        .q-side-box {
            margin-left: 22px;
            display: block;
        }
        .q-side-layout-table {
            width: 100%;
            border-collapse: collapse;
            border: none !important;
            margin: 0;
        }
        .q-side-layout-table td {
            border: none !important;
            padding: 0;
            vertical-align: bottom;
        }
        .q-side-text-cell {
            text-align: left;
            padding-right: 8px !important;
            padding-bottom: 2px !important;
        }
        .q-side-text-cell.is-img-left {
            padding-right: 0 !important;
            padding-left: 8px !important;
        }
        .q-side-text-inner p {
            margin: 0 0 3px 0;
        }
        .q-side-img-cell {
            width: 1%;
            white-space: nowrap;
            text-align: right;
            vertical-align: bottom !important;
        }
        .q-side-img-cell.is-img-left {
            text-align: left;
        }
        img.q-img.q-img-side {
            display: inline-block !important;
            max-width: 140px;
            max-height: 75px;
            width: auto;
            height: auto;
            margin: 0 !important;
            border: none !important;
            padding: 0 !important;
        }
        body.density-normal img.q-img.q-img-side {
            max-width: 165px;
            max-height: 95px;
        }
        body.img-size-small .q-img:not(.q-img-side),
        body.density-compact.img-size-small .q-img:not(.q-img-side) {
            max-height: 55px !important;
        }
        body.img-size-small img.q-img.q-img-side,
        body.density-compact.img-size-small img.q-img.q-img-side {
            max-height: 45px !important;
        }
        body.img-size-large .q-img:not(.q-img-side),
        body.density-compact.img-size-large .q-img:not(.q-img-side) {
            max-height: 165px !important;
        }
        body.img-size-large img.q-img.q-img-side,
        body.density-compact.img-size-large img.q-img.q-img-side {
            max-height: 120px !important;
        }

        /* Paragraf campuran (Arab + Indonesia) otomatis mengikuti arah karakter pertama per baris */
        .q-text p {
            unicode-bidi: plaintext;
        }

        /* KHUSUS BAHASA ARAB: MODE OTOMATIS (PER BUTIR) & MODE SEMUA KANAN (RTL) */
        body.arabic-rtl .content-container {
            direction: rtl;
            text-align: right;
        }
        body.arabic-rtl .section-title,
        body.arabic-rtl .section-desc {
            direction: ltr;
            text-align: left;
        }
        body.arabic-rtl .question-item,
        body.arabic-auto .question-item.is-arabic-rtl {
            direction: rtl;
            text-align: right;
        }
        body.arabic-rtl .q-number,
        body.arabic-auto .question-item.is-arabic-rtl > .q-number {
            float: right;
            width: 24px;
            text-align: right;
        }
        body.arabic-rtl .q-text,
        body.arabic-rtl .q-side-box,
        body.arabic-rtl .options-container,
        body.arabic-rtl .short-answer-line,
        body.arabic-rtl .answer-key-box,
        body.arabic-auto .question-item.is-arabic-rtl > .q-text,
        body.arabic-auto .question-item.is-arabic-rtl > .q-side-box,
        body.arabic-auto .question-item.is-arabic-rtl > .short-answer-line,
        body.arabic-auto .question-item.is-arabic-rtl > .answer-key-box {
            margin-left: 0 !important;
            margin-right: 26px !important;
            text-align: right;
        }
        body.arabic-rtl .q-side-text-inner,
        body.arabic-auto .question-item.is-arabic-rtl .q-side-text-inner {
            text-align: right;
        }
        body.arabic-rtl .q-img:not(.q-img-side),
        body.arabic-auto .question-item.is-arabic-rtl > .q-img:not(.q-img-side) {
            margin-left: 0 !important;
            margin-right: 26px !important;
        }
        body.arabic-rtl.density-compact .q-img:not(.q-img-side),
        body.arabic-auto.density-compact .question-item.is-arabic-rtl > .q-img:not(.q-img-side) {
            margin-left: 0 !important;
            margin-right: 24px !important;
        }
        body.arabic-rtl .q-img.q-img-above,
        body.arabic-auto .question-item.is-arabic-rtl .q-img.q-img-above {
            margin-right: 0 !important;
        }
        body.arabic-auto .options-container.is-opts-rtl {
            direction: rtl;
            text-align: right;
            margin-left: 0 !important;
            margin-right: 26px !important;
        }
        body.arabic-auto .options-container:not(.is-opts-rtl) {
            direction: ltr;
            text-align: left;
            margin-left: 22px !important;
            margin-right: 0 !important;
        }
        body.arabic-rtl .options-list,
        body.arabic-auto .options-container.is-opts-rtl .options-list {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        body.arabic-rtl .options-grid-table td,
        body.arabic-auto .options-container.is-opts-rtl .options-grid-table td {
            padding: 1.5px 0 1.5px 8px !important;
            text-align: right;
        }
        body.arabic-rtl .opt-box,
        body.arabic-auto .options-container.is-opts-rtl .opt-box {
            margin-right: 0;
            margin-left: 4px;
        }
        body.arabic-rtl .opt-label,
        body.arabic-rtl .opt-label-complex,
        body.arabic-auto .options-container.is-opts-rtl .opt-label,
        body.arabic-auto .options-container.is-opts-rtl .opt-label-complex {
            text-align: right;
        }
        body.arabic-rtl .q-text table:not(.q-side-layout-table),
        body.arabic-rtl table.akm-table,
        body.arabic-auto .question-item.is-arabic-rtl .q-text table:not(.q-side-layout-table),
        body.arabic-auto .question-item.is-arabic-rtl table.akm-table {
            direction: rtl;
            text-align: right;
        }
        .options-container {
            margin-left: 22px;
            margin-top: 3px;
        }
        .options-list {
            list-style-type: none;
            padding-left: 22px;
            margin: 3px 0 0 0;
        }
        .options-container .options-list {
            padding-left: 0;
            margin: 0;
        }
        .options-list li {
            margin-bottom: 1.5px;
            display: flex;
            align-items: baseline;
            break-inside: avoid;
        }
        .opt-label {
            font-weight: bold;
            width: 18px;
            flex-shrink: 0;
            display: inline-block;
        }
        .opt-label-complex {
            font-weight: bold;
            width: 34px;
            min-width: 34px;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            white-space: nowrap !important;
        }
        .opt-box {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1.2px solid #000;
            border-radius: 1.5px;
            text-align: center;
            line-height: 11px;
            font-size: 8pt;
            margin-right: 4px;
            box-sizing: border-box;
            vertical-align: middle;
            background: #fff;
        }
        .short-answer-line {
            margin-left: 22px;
            margin-top: 4px;
            font-size: 9.5pt;
            display: flex;
            align-items: baseline;
            gap: 6px;
        }
        .short-answer-dots {
            flex: 1;
            border-bottom: 1px dotted #000;
            height: 0.9em;
            min-width: 40px;
        }
        .answer-key-box {
            margin-left: 22px;
        }
        .opt-text {
            flex-grow: 1;
        }
        .options-grid-table {
            width: 100%;
            border-collapse: collapse;
            border: none !important;
            margin: 1px 0;
        }
        .options-grid-table td {
            border: none !important;
            vertical-align: top;
            padding: 1.5px 8px 1.5px 0;
        }
        .key-badge {
            color: #059669;
            font-weight: bold;
            margin-left: 6px;
            font-size: 8.5pt;
        }
        .math-frac {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            vertical-align: middle;
            line-height: 1.02;
            margin: 0 2px;
            font-family: 'Cambria Math', 'Times New Roman', Times, serif !important;
            font-size: 0.88em;
        }
        .math-frac-num {
            border-bottom: 1px solid #000;
            padding: 0 2px 0.5px 2px;
            text-align: center;
            display: block;
        }
        .math-frac-den {
            padding: 0.5px 2px 0 2px;
            text-align: center;
            display: block;
        }

        .section-title {
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #000;
            letter-spacing: 0.5px;
        }
        .section-desc {
            font-style: italic;
        }

        .akm-table {
            width: 100%;
            border-collapse: collapse;
        }
        .akm-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .akm-table th, .akm-table td {
            border: 1px solid #000;
            vertical-align: top;
        }
        .akm-table th {
            background-color: #f1f5f9;
            text-align: center;
            font-weight: bold;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* FLOATING PRINT TOOLBAR (SCREEN ONLY) */
        .print-toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #0f172a;
            color: #f8fafc;
            padding: 10px 16px;
            z-index: 99999;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 12px;
        }
        .toolbar-wrapper {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .toolbar-brand {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .toolbar-badge {
            background: #f59e0b;
            color: #78350f;
            font-weight: 800;
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .toolbar-title {
            font-weight: 700;
            font-size: 13px;
            color: #ffffff;
        }
        .toolbar-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .toolbar-group {
            display: flex;
            align-items: center;
            background: #1e293b;
            padding: 2px 4px;
            border-radius: 8px;
            border: 1px solid #334155;
            gap: 2px;
        }
        .group-label {
            font-size: 10px;
            font-weight: 600;
            color: #94a3b8;
            padding: 0 6px;
            text-transform: uppercase;
        }
        .btn-tool {
            background: transparent;
            color: #cbd5e1;
            border: none;
            padding: 4px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-tool:hover {
            color: #ffffff;
            background: #334155;
        }
        .btn-tool.active {
            background: #0284c7;
            color: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.3);
        }
        .btn-tool.active-green {
            background: #059669;
            color: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.3);
        }
        .select-tool {
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid #475569;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            outline: none;
            transition: all 0.15s ease;
        }
        .select-tool:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
        }
                .btn-word {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            border: none;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.4);
            transition: all 0.15s ease;
        }
        .btn-word:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.6);
        }
        .btn-word:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .btn-print {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            border: none;
            padding: 6px 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.4);
            transition: all 0.15s ease;
        }
        .btn-print:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.6);
        }
        .toolbar-tips {
            max-width: 1280px;
            margin: 6px auto 0 auto;
            font-size: 10.5px;
            color: #cbd5e1;
            padding-top: 4px;
            border-top: 1px solid #1e293b;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* PRINT STYLES */
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .print-sheet {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: none !important;
                min-height: auto !important;
                border-radius: 0 !important;
            }
            body.scale-95 .print-sheet { zoom: 0.95; }
            body.scale-90 .print-sheet { zoom: 0.90; }
            body.scale-85 .print-sheet { zoom: 0.85; }
        }
    </style>
</head>
@php
    $rawSubjCheck = strtolower(trim($package->subject->name ?? ''));
    $rawCodeCheck = strtoupper(trim(preg_replace('/\d+/', '', $package->subject->code ?? '')));
    $isArabicSubject = str_contains($rawSubjCheck, 'bahasa arab') || str_contains($rawSubjCheck, 'arab') || $rawCodeCheck === 'BA';
@endphp
<body class="density-compact scale-100 paper-f4 {{ $isArabicSubject ? 'arabic-auto' : '' }}">
    <!-- FLOATING INTERACTIVE CONTROLLER (SCREEN ONLY) -->
    <div class="no-print print-toolbar">
        <div class="toolbar-wrapper">
            <div class="toolbar-brand">
                <span class="toolbar-badge">F4 Folio</span>
                <span class="toolbar-title">Naskah Soal Siswa (Target: Maks 2 Lembar)</span>
            </div>

            <div class="toolbar-controls">
                <!-- Paper Size Selector -->
                <div class="toolbar-group">
                    <span class="group-label">Kertas:</span>
                    <button type="button" class="btn-tool active" id="btn-paper-f4" onclick="setPaper('f4')">F4 (21.5 × 33 cm)</button>
                    <button type="button" class="btn-tool" id="btn-paper-a4" onclick="setPaper('a4')">A4 (21 × 29.7 cm)</button>
                </div>

                <!-- Event / Acara Selector -->
                <div class="toolbar-group">
                    <span class="group-label">Acara:</span>
                    <select id="select-event" class="select-tool" onchange="updateExamEvent()">
                        <option value="ASAS">ASAS (Sumatif Akhir Semester)</option>
                        <option value="ASTS">ASTS (Sumatif Tengah Semester)</option>
                        <option value="ASAT">ASAT (Sumatif Akhir Tahun)</option>
                        <option value="AM">AM (Asesmen Madrasah)</option>
                        <option value="FORMATIF">UH / Formatif</option>
                    </select>
                </div>

                <!-- Semester Selector -->
                <div class="toolbar-group">
                    <span class="group-label">Semester:</span>
                    <select id="select-semester" class="select-tool" onchange="updateExamEvent()">
                        <option value="GANJIL">Ganjil (1)</option>
                        <option value="GENAP">Genap (2)</option>
                    </select>
                </div>

                <!-- Density Preset -->
                <div class="toolbar-group">
                    <span class="group-label">Kepadatan:</span>
                    <button type="button" class="btn-tool active active-green" id="btn-den-compact" onclick="setDensity('compact')">⚡ Fit 2 Lembar</button>
                    <button type="button" class="btn-tool" id="btn-den-normal" onclick="setDensity('normal')">Standar</button>
                </div>

                <!-- Scaling Zoom -->
                <div class="toolbar-group">
                    <span class="group-label">Skala:</span>
                    <button type="button" class="btn-tool active" id="btn-scale-100" onclick="setScale(100)">100%</button>
                    <button type="button" class="btn-tool" id="btn-scale-95" onclick="setScale(95)">95%</button>
                    <button type="button" class="btn-tool" id="btn-scale-90" onclick="setScale(90)">90%</button>
                    <button type="button" class="btn-tool" id="btn-scale-85" onclick="setScale(85)">85%</button>
                </div>

                <!-- Layout Toggle -->
                <div class="toolbar-group">
                    <span class="group-label">Kolom:</span>
                    <button type="button" class="btn-tool {{ $layout === '2col' ? 'active' : '' }}" id="btn-layout-2" onclick="setLayout('2col')">2 Kolom</button>
                    <button type="button" class="btn-tool {{ $layout === '1col' ? 'active' : '' }}" id="btn-layout-1" onclick="setLayout('1col')">1 Kolom</button>
                </div>

                <!-- Global Image Size Toggle -->
                <div class="toolbar-group">
                    <span class="group-label">Gambar:</span>
                    <button type="button" class="btn-tool" id="btn-img-small" onclick="setImageSize('small')">Kecil</button>
                    <button type="button" class="btn-tool active" id="btn-img-normal" onclick="setImageSize('normal')">Normal</button>
                    <button type="button" class="btn-tool" id="btn-img-large" onclick="setImageSize('large')">Besar</button>
                </div>

                @if ($isArabicSubject)
                    <!-- Khusus Bahasa Arab: Kontrol Mode Per-Butir / RTL, Angka, & Label Opsi -->
                    <div class="toolbar-group">
                        <span class="group-label">Arab:</span>
                        <button type="button" class="btn-tool active active-green" id="btn-rtl-auto" onclick="setArabicMode('auto')">Otomatis</button>
                        <button type="button" class="btn-tool" id="btn-rtl-on" onclick="setArabicMode('rtl')">Semua Kanan</button>
                        <button type="button" class="btn-tool" id="btn-rtl-off" onclick="setArabicMode('ltr')">Semua Kiri</button>
                    </div>
                    <div class="toolbar-group">
                        <span class="group-label">Nomor:</span>
                        <button type="button" class="btn-tool active" id="btn-num-latin" onclick="setArabicDigits(false)">1, 2, 3</button>
                        <button type="button" class="btn-tool" id="btn-num-arab" onclick="setArabicDigits(true)">١، ٢، ٣</button>
                    </div>
                    <div class="toolbar-group">
                        <span class="group-label">Opsi:</span>
                        <button type="button" class="btn-tool active" id="btn-opt-auto" onclick="setArabicOptionLabels('auto')">Otomatis</button>
                        <button type="button" class="btn-tool" id="btn-opt-hijaiyah" onclick="setArabicOptionLabels('hijaiyah')">أ، ب، ج، د</button>
                        <button type="button" class="btn-tool" id="btn-opt-latin" onclick="setArabicOptionLabels('latin')">a, b, c, d</button>
                    </div>
                @endif

                <!-- Word Download Button -->
                <button type="button" class="btn-word" id="btn-unduh-word" onclick="downloadNaskahWord()" title="Unduh format Microsoft Word (.doc) anti-terpotong">
                    📄 Unduh Word (.doc)
                </button>

                <!-- Print Trigger Button -->
                <button type="button" class="btn-print" onclick="window.print()">
                    🖨️ Cetak Sekarang
                </button>
            </div>
        </div>

        <div class="toolbar-tips">
            <span>💡 <strong>Tips Cetak Rapat Tanpa Terpotong:</strong> Pada jendela cetak printer (Ctrl + P), pastikan <em>Paper size</em> dipilih <strong>Folio / F4 / 215 × 330 mm</strong>, <em>Margins</em> dipilih <strong>None (Tanpa Margin)</strong>, dan <strong>Hilangkan centang Headers & footers</strong> agar ruang kosong atas hilang dan nomor soal paling bawah 100% aman tidak terpotong!</span>
        </div>
    </div>

    <div id="print-sheet" class="print-sheet">

    @php
        $logoPath = public_path('images/logo_madrasah_yaspih.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        if (!empty($package->target_grade)) {
            $classDisplay = match((string)$package->target_grade) {
                '9' => 'IX(SEMBILAN) A/B*  Fase D',
                '8' => 'VIII(DELAPAN) A/B*  Fase D',
                '7' => 'VII(TUJUH) A/B*  Fase D',
                default => 'Kelas ' . $package->target_grade . '  Fase D'
            };
        } else {
            $cleanClassName = strtoupper(trim($package->classRoom->name ?? 'VII'));
            if (str_contains($cleanClassName, '7') || str_contains($cleanClassName, 'VII')) {
                $classDisplay = 'VII(TUJUH) A/B*  Fase D';
            } elseif (str_contains($cleanClassName, '8') || str_contains($cleanClassName, 'VIII')) {
                $classDisplay = 'VIII(DELAPAN) A/B*  Fase D';
            } elseif (str_contains($cleanClassName, '9') || str_contains($cleanClassName, 'IX')) {
                $classDisplay = 'IX(SEMBILAN) A/B*  Fase D';
            } else {
                $classDisplay = $cleanClassName . '  ' . ($package->academic_phase ?? 'Fase D');
            }
        }

        // Deteksi Semester Baku
        $rawSem = strtolower(trim($package->semester ?? ''));
        $semNum = ($rawSem === 'genap' || $rawSem === '2') ? '2' : '1';
        $semesterLabel = ($semNum === '2') ? 'GENAP' : 'GANJIL';

        // Deteksi Acara Asesmen Baku & Full Title
        $examTypeKey = strtolower(trim($package->exam_type ?? 'sas'));
        $currentEvent = 'ASAS';

        if (str_contains($examTypeKey, 'tengah') || str_contains($examTypeKey, 'sts') || str_contains($examTypeKey, 'pts') || str_contains($examTypeKey, 'asts')) {
            $currentEvent = 'ASTS';
            $fullTitle = "ASESMEN SUMATIF TENGAH SEMESTER {$semesterLabel} (ASTS)";
        } elseif (str_contains($examTypeKey, 'madrasah') || str_contains($examTypeKey, 'am') || str_contains($examTypeKey, 'um')) {
            $currentEvent = 'AM';
            $fullTitle = "ASESMEN MADRASAH (AM)";
        } elseif (str_contains($examTypeKey, 'harian') || str_contains($examTypeKey, 'uh') || str_contains($examTypeKey, 'formatif')) {
            $currentEvent = 'FORMATIF';
            $fullTitle = "ASESMEN FORMATIF / ULANGAN HARIAN";
        } elseif (str_contains($examTypeKey, 'pat') || str_contains($examTypeKey, 'asat') || (str_contains($examTypeKey, 'akhir') && $semesterLabel === 'GENAP')) {
            $currentEvent = 'ASAT';
            $fullTitle = "ASESMEN SUMATIF AKHIR TAHUN (ASAT)";
        } else {
            // Default: SAS / ASAS
            $currentEvent = 'ASAS';
            $fullTitle = "ASESMEN SUMATIF AKHIR SEMESTER {$semesterLabel} (ASAS)";
        }

        $yearShort = '26/27';
        if (!empty($package->academicYear->year)) {
            $parts = explode('/', $package->academicYear->year);
            if (count($parts) === 2) {
                $yearShort = substr(trim($parts[0]), -2) . '/' . substr(trim($parts[1]), -2);
            }
        }
        // Pemetaan Kode Singkatan Baku Mapel Madrasah
        $rawSubjName = strtolower(trim($package->subject->name ?? ''));
        $rawSubjCode = strtoupper(trim(preg_replace('/\d+/', '', $package->subject->code ?? '')));

        $subjMap = [
            'akidah' => 'AA',
            'aqidah' => 'AA',
            'qur' => 'QH',
            'hadits' => 'QH',
            'hadis' => 'QH',
            'fikih' => 'FIK',
            'fiqih' => 'FIK',
            'sejarah kebudayaan' => 'SKI',
            'ski' => 'SKI',
            'bahasa arab' => 'BA',
            'arab' => 'BA',
            'indonesia' => 'BIN',
            'inggris' => 'BIG',
            'matematika' => 'MTK',
            'ipa' => 'IPA',
            'alam' => 'IPA',
            'ips' => 'IPS',
            'sosial' => 'IPS',
            'informatika' => 'INF',
            'komputer' => 'INF',
            'pancasila' => 'PPKN',
            'ppkn' => 'PPKN',
            'pkn' => 'PPKN',
            'pjok' => 'PJOK',
            'jasmani' => 'PJOK',
            'olahraga' => 'PJOK',
            'seni' => 'SBK',
            'prakarya' => 'PRK',
            'sunda' => 'BSD',
        ];

        $matchedSubj = null;
        foreach ($subjMap as $key => $code) {
            if (str_contains($rawSubjName, $key)) {
                $matchedSubj = $code;
                break;
            }
        }

        if ($matchedSubj) {
            $subjCode = $matchedSubj;
        } elseif (!empty($rawSubjCode) && strlen($rawSubjCode) >= 2) {
            $subjCode = $rawSubjCode;
        } else {
            $subjCode = strtoupper(substr($package->subject->code ?? ($package->subject->name ?? 'INF'), 0, 3));
        }

        $examCode = strtoupper($package->exam_type ?? 'ASAS') . '-' . $semNum . '.' . $yearShort . '- ' . $subjCode;
    @endphp

    <!-- KOTAK KODE NASKAH UJIAN (POJOK KANAN ATAS) -->
    <div style="display: flex; justify-content: flex-end; margin-bottom: 4px;">
        <div style="border: 1.5px solid #000; padding: 2px 10px; font-size: 9.5pt; font-family: 'Times New Roman', Times, serif; font-weight: bold; line-height: 1.2; background: #fff; display: inline-block;">
            <span id="display-exam-code">{{ $examCode }}</span>
        </div>
    </div>

    <div class="header-kop" style="display: flex; align-items: center; justify-content: center; position: relative; border-bottom: 3px double #000; padding-bottom: 6px; margin-bottom: 8px;">
        @if($logoBase64)
            <div style="position: absolute; left: 10px; top: 0;">
                <img src="{{ $logoBase64 }}" alt="Logo Madrasah" style="height: 64px; width: auto; object-fit: contain;">
            </div>
        @endif
        <div style="text-align: center; width: 100%; padding: 0 80px;">
            <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2;">
                MADRASAH TSANAWIYAH AL HASANAH
            </div>
            <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2; margin-top: 2px;">
                KECAMATAN CIOMAS KABUPATEN BOGOR
            </div>
            <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2; margin-top: 2px;">
                <span id="display-event-title">{{ $fullTitle }}</span>
            </div>
            <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2; margin-top: 2px;">
                TAHUN PELAJARAN {{ $package->academicYear->year ?? '2026/2027' }}
            </div>
        </div>
    </div>

    <table class="meta-table" style="font-size: 9.5pt; margin-bottom: 8px;">
        <tr>
            <td style="width: 17%; white-space: nowrap; padding-right: 4px;"><strong>MATA PELAJARAN</strong></td>
            <td style="width: 1.5%; text-align: center; padding-left: 0; padding-right: 2px;">:</td>
            <td style="width: 46.5%; padding-right: 8px;">{{ strtoupper($package->subject->name ?? 'INFORMATIKA') }}</td>
            <td style="width: 15.5%; white-space: nowrap; padding-right: 4px;"><strong>HARI/TANGGAL</strong></td>
            <td style="width: 1.5%; text-align: center; padding-left: 0; padding-right: 2px;">:</td>
            <td style="width: 18%;">________________</td>
        </tr>
        <tr>
            <td style="white-space: nowrap;"><strong>NAMA</strong></td>
            <td style="text-align: center; padding-left: 0; padding-right: 0;">:</td>
            <td>______________________</td>
            <td style="white-space: nowrap;"><strong>WAKTU</strong></td>
            <td style="text-align: center; padding-left: 0; padding-right: 0;">:</td>
            <td>90 Menit</td>
        </tr>
        <tr>
            <td style="white-space: nowrap;"><strong>KELAS/FASE</strong></td>
            <td style="text-align: center; padding-left: 0; padding-right: 0;">:</td>
            <td>{{ $classDisplay }}</td>
            <td style="white-space: nowrap;"><strong>PUKUL</strong></td>
            <td style="text-align: center; padding-left: 0; padding-right: 0;">:</td>
            <td>____ – ____</td>
        </tr>
    </table>

    <div class="petunjuk" style="margin-bottom: 12px; font-size: 8.5pt; padding: 5px 10px;">
        <strong>PETUNJUK UMUM :</strong>
        <ol style="margin: 2px 0 0 16px; padding: 0;">
            <li>Bacalah Do’a sebelum dan sesudah mengerjakan Soal</li>
            <li>Jawaban di kerjakan langsung pada Soal</li>
            <li>Isilah nama dengan lengkap dan jelas, lalu lingkari dalam satu pilihan kelas</li>
            <li>Pergunakan ballpoint untuk mengisi</li>
            <li>Dahulukan menjawab soal – soal yang anda anggap mudah</li>
        </ol>
    </div>

    @php
        $secLetters = ['A', 'B', 'C', 'D', 'E', 'F'];
        $secIdx = 0;
        if (!function_exists('format_word_math_print_html')) {
            function format_word_math_print_html($html) {
                $htmlStr = (string) $html;
                if ($htmlStr === '') return '';
                $supBackMap = [
                    '⁰' => '0', '¹' => '1', '²' => '2', '³' => '3', '⁴' => '4',
                    '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8', '⁹' => '9',
                    '⁺' => '+', '⁻' => '-', '⁼' => '=', '⁽' => '(', '⁾' => ')',
                    'ⁿ' => 'n', 'ⁱ' => 'i', 'ᵒ' => 'o',
                ];
                $subBackMap = [
                    '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4',
                    '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9',
                    '₊' => '+', '₋' => '-', '₌' => '=', '₍' => '(', '₎' => ')',
                ];

                $parts = preg_split('/(<[^>]+>)/u', $htmlStr, -1, PREG_SPLIT_DELIM_CAPTURE);
                if (!is_array($parts)) {
                    return $htmlStr;
                }

                foreach ($parts as $idx => $part) {
                    if ($idx % 2 === 1 || $part === '') {
                        continue;
                    }
                    // 1. Compound algebraic parenthesized fractions containing digits or operators: (x + 1)/(x - 2)
                    $seg = preg_replace_callback(
                        '/\(([^()<>]*[\d+\-*×÷=][^()<>]*)\)\s*\/\s*\(([^()<>]*[\d+\-*×÷=][^()<>]*)\)/u',
                        function ($m) {
                            return '<span class="math-frac"><span class="math-frac-num">' . trim($m[1]) . '</span><span class="math-frac-den">' . trim($m[2]) . '</span></span>';
                        },
                        $part
                    );
                    // 2. Numeric / simple variable fractions (e.g. 3/6, 7 4/6, 25/32, 26/100), skipping dates & 4-digit school years
                    $seg = preg_replace_callback(
                        '/(?<![\p{L}\d\/.,°])(?<!No\.\s)(?<!no\.\s)(?<!Hal\.\s)(?<!TP\s)(?<!Kelas\s)(\d{1,4}(?:[a-zA-Z])?)\s*\/\s*(\d{1,4}(?:[a-zA-Z])?)(?![\p{L}\d\/.])/u',
                        function ($m) {
                            $num = $m[1];
                            $den = $m[2];
                            if (ctype_digit($num) && ctype_digit($den) && intval($num) >= 1900 && intval($den) >= 1900) {
                                return $m[0];
                            }
                            return '<span class="math-frac"><span class="math-frac-num">' . $num . '</span><span class="math-frac-den">' . $den . '</span></span>';
                        },
                        (string) $seg
                    );
                    // 3. Render Unicode superscript/subscript runs uniformly using Times New Roman <sup>/<sub>
                    $seg = preg_replace_callback('/([⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁼⁽⁾ⁿⁱᵒ]+)/u', function ($m) use ($supBackMap) {
                        return '<sup>' . strtr($m[1], $supBackMap) . '</sup>';
                    }, (string) $seg);
                    $seg = preg_replace_callback('/([₀₁₂₃₄₅₆₇₈₉₊₋₌₍₎]+)/u', function ($m) use ($subBackMap) {
                        return '<sub>' . strtr($m[1], $subBackMap) . '</sub>';
                    }, (string) $seg);
                    // 4. Render [IMG:exam-questions/...] markers (e.g. embedded key diagrams) cleanly as images
                    $seg = preg_replace_callback(
                        '/\[IMG:(exam-questions\/[A-Za-z0-9_\-\.]+\.(?:png|jpe?g|gif|webp))\]/iu',
                        function ($m) {
                            $url = \App\Models\ExamPackage::resolveQuestionImageUrl($m[1]);
                            return $url ? ('<img src="' . e($url) . '" alt="Gambar Kunci" class="q-key-img">') : '';
                        },
                        (string) $seg
                    );

                    $parts[$idx] = $seg;
                }

                return implode('', $parts);
            }
        }
        if (!function_exists('render_exam_question_html')) {
            function render_exam_question_html($text) {
                if (!$text) return 'Soal belum diisi.';
                if (strip_tags($text) !== $text) {
                    $allowed = '<b><strong><i><em><u><s><strike><sub><sup><span><p><div><br><img><table><thead><tbody><tr><th><td><ul><ol><li>';
                    $cleaned = strip_tags($text, $allowed);
                    $cleaned = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned);
                    $cleaned = preg_replace('/text-indent\s*:\s*-[^;"]+;?/i', 'text-indent:0;', $cleaned);
                    $cleaned = preg_replace('/margin-left\s*:\s*-[^;"]+;?/i', 'margin-left:0;', $cleaned);
                    return format_word_math_print_html($cleaned);
                }
                return format_word_math_print_html(nl2br(e($text)));
            }
        }
        if (!function_exists('to_arabic_indic_digits')) {
            function to_arabic_indic_digits($val) {
                return strtr((string) $val, [
                    '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
                    '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
                ]);
            }
        }
        if (!function_exists('render_table_stimulus_box')) {
            function render_table_stimulus_box($stimulusHtml) {
                $raw = trim((string) $stimulusHtml);
                if ($raw === '') return '';
                $plain = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $plainCollapsed = trim((string) preg_replace('/\s+/u', ' ', $plain));
                $noHarakat = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $plainCollapsed);
                $isShortInstruction = mb_strlen($plainCollapsed) <= 260 && (bool) preg_match('/^(?:[A-F]\.\s*)?(?:اختر|إختر|اكتب|أكتب|إكتب|اكمل|أكمل|اجب|أجب|صل|ضع|بين|Pilihlah|Tentukan|Berilah|Pasangkan|Jodohkan|Cocokkan|Isilah|Jawablah|Bacalah\s+pernyataan)/iu', $noHarakat);
                if ($isShortInstruction) {
                    return '<div class="stimulus-compact-inline" dir="auto">' . e($plainCollapsed) . '</div>';
                }
                return '<div class="stimulus-compact-box" dir="auto"><strong style="display: block; margin-bottom: 1px;">Wacana / Bacaan:</strong>' . render_exam_question_html($raw) . '</div>';
            }
        }
        if (!function_exists('render_exam_question_stem')) {
            function render_exam_question_stem($q, $inlineNum = true) {
                $latinNum = e($q->question_number) . '.';
                $arabNum = to_arabic_indic_digits($q->question_number) . '.';
                $numHtml = $inlineNum
                    ? '<span class="q-number" data-latin="' . $latinNum . '" data-arab="' . $arabNum . '">' . $latinNum . '</span>'
                    : '';
                $textHtml = render_exam_question_html($q->question_text);
                $imgUrl = !empty($q->question_image) ? \App\Models\ExamPackage::resolveQuestionImageUrl($q->question_image) : null;
                $imgPos = in_array($q->image_position ?? 'below', ['below', 'right', 'left', 'above'], true)
                    ? ($q->image_position ?? 'below')
                    : 'below';
                $customH = !empty($q->image_height) ? max(25, min(300, intval($q->image_height))) : null;
                $customAttr = $customH ? (' data-custom-height="' . $customH . '" style="max-height: ' . $customH . 'px !important; width: auto !important; max-width: none !important;"') : '';

                if ($imgUrl && in_array($imgPos, ['right', 'left'], true)) {
                    $imgTag = '<img src="' . e($imgUrl) . '" class="q-img q-img-side"' . $customAttr . ' alt="Stimulus No ' . e($q->question_number) . '">';
                    $leftTdClass = $imgPos === 'left' ? ' is-img-left' : '';
                    $textCell = '<td class="q-side-text-cell' . $leftTdClass . '"><div class="q-side-text-inner" dir="auto">' . $textHtml . '</div></td>';
                    $imgCell = '<td class="q-side-img-cell' . $leftTdClass . '">' . $imgTag . '</td>';
                    $row = $imgPos === 'left' ? ($imgCell . $textCell) : ($textCell . $imgCell);
                    $tbl = '<table class="q-side-layout-table" dir="ltr" border="0" cellspacing="0" cellpadding="0"><tbody><tr>' . $row . '</tr></tbody></table>';
                    return $inlineNum
                        ? $numHtml . '<div class="q-side-box">' . $tbl . '</div>'
                        : $tbl;
                }

                $imgTag = $imgUrl
                    ? '<img src="' . e($imgUrl) . '" class="q-img' . ($imgPos === 'above' ? ' q-img-above' : '') . '"' . $customAttr . ' alt="Stimulus No ' . e($q->question_number) . '">'
                    : '';

                if ($imgUrl && $imgPos === 'above') {
                    return $inlineNum
                        ? $numHtml . '<div class="q-text" dir="auto">' . $imgTag . $textHtml . '</div>'
                        : '<div style="margin-bottom:3px;">' . $imgTag . '</div>' . $textHtml;
                }

                return $inlineNum
                    ? $numHtml . '<div class="q-text" dir="auto">' . $textHtml . '</div>' . $imgTag
                    : $textHtml . ($imgTag ? '<div style="margin-top:3px;">' . $imgTag . '</div>' : '');
            }
        }
    @endphp

    <div class="content-container {{ $layout === '2col' ? 'col-2' : '' }}">
        <!-- 1. BAGIAN: PILIHAN GANDA TUNGGAL -->
        @if ($pgQuestions->isNotEmpty())
            <div class="section-title">{{ $secLetters[$secIdx++] }}. Pilihan Ganda</div>
            <p class="section-desc" style="font-weight: bold; margin: 4px 0 8px 0;">Pilihlah salah satu jawaban yang paling tepat!</p>

            @foreach ($pgQuestions as $q)
                @php
                    $isQArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlStem($q->question_text);
                    $rawOpts = is_array($q->options) ? $q->options : json_decode($q->options, true);
                    $isOptsArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlOptions($rawOpts);
                @endphp
                <div class="question-item {{ $isQArabic ? 'is-arabic-rtl' : '' }}">
                    {!! render_exam_question_stem($q, true) !!}

                    @php
                        $alphaMap = ['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd', 'E' => 'e'];
                        $hijaiyahMap = ['A' => 'أ', 'B' => 'ب', 'C' => 'ج', 'D' => 'د', 'E' => 'هـ'];
                        $validOpts = [];
                        $maxOptLen = 0;
                        $hasComplexHtml = false;

                        if (!empty($rawOpts)) {
                            foreach ($alphaMap as $uKey => $lKey) {
                                if (isset($rawOpts[$uKey]) && trim((string)$rawOpts[$uKey]) !== '') {
                                    $val = $rawOpts[$uKey];
                                    $clean = trim(strip_tags($val));
                                    $len = mb_strlen($clean);
                                    if ($len > $maxOptLen) {
                                        $maxOptLen = $len;
                                    }
                                    if (preg_match('/<table|<ul|<ol|<div|<p|<br\s*\/?>/i', $val)) {
                                        $hasComplexHtml = true;
                                    }
                                    $hKey = $hijaiyahMap[$uKey] ?? $lKey;
                                    $formattedVal = strip_tags($val) !== $val ? render_exam_question_html($val) : format_word_math_print_html(e($val));
                                    $validOpts[] = [
                                        'upper' => $uKey,
                                        'lower' => $lKey,
                                        'latin_label' => $lKey . '.',
                                        'arab_label' => $hKey . '.',
                                        'label' => $isOptsArabic ? ($hKey . '.') : ($lKey . '.'),
                                        'val' => $formattedVal,
                                        'is_correct' => ($showKeys && strtoupper($q->correct_answer ?? '') === $uKey),
                                    ];
                                }
                            }
                        }

                        $isShortOpts = (count($validOpts) >= 3 && count($validOpts) <= 5 && !$hasComplexHtml && $maxOptLen <= 32);
                    @endphp
                    @if (!empty($validOpts))
                        <div class="options-container {{ $isOptsArabic ? 'is-opts-rtl' : '' }}">
                            @if ($isShortOpts)
                                <table class="options-grid-table" style="width: 100%; border-collapse: collapse; border: none; margin: 2px 0;">
                                    <tbody>
                                        @php
                                            $half = (int) ceil(count($validOpts) / 2);
                                        @endphp
                                        @for ($r = 0; $r < $half; $r++)
                                            @php
                                                $leftOpt = $validOpts[$r] ?? null;
                                                $rightOpt = $validOpts[$r + $half] ?? null;
                                            @endphp
                                            <tr>
                                                <td style="width: 50%; vertical-align: top; border: none;">
                                                    @if ($leftOpt)
                                                        <span class="opt-label" data-latin="{{ $leftOpt['latin_label'] }}" data-arab="{{ $leftOpt['arab_label'] }}">{{ $leftOpt['label'] }}</span>
                                                        <span class="opt-text" dir="auto">{!! $leftOpt['val'] !!}</span>
                                                        @if ($leftOpt['is_correct'])
                                                            <span class="key-badge">✓ (Kunci)</span>
                                                        @endif
                                                    @endif
                                                </td>
                                                <td style="width: 50%; vertical-align: top; border: none;">
                                                    @if ($rightOpt)
                                                        <span class="opt-label" data-latin="{{ $rightOpt['latin_label'] }}" data-arab="{{ $rightOpt['arab_label'] }}">{{ $rightOpt['label'] }}</span>
                                                        <span class="opt-text" dir="auto">{!! $rightOpt['val'] !!}</span>
                                                        @if ($rightOpt['is_correct'])
                                                            <span class="key-badge">✓ (Kunci)</span>
                                                        @endif
                                                    @endif
                                                </td>
                                            </tr>
                                        @endfor
                                    </tbody>
                                </table>
                            @else
                                <ul class="options-list">
                                    @foreach ($validOpts as $opt)
                                        <li>
                                            <span class="opt-label" data-latin="{{ $opt['latin_label'] }}" data-arab="{{ $opt['arab_label'] }}">{{ $opt['label'] }}</span>
                                            <span class="opt-text" dir="auto">{!! $opt['val'] !!}</span>
                                            @if ($opt['is_correct'])
                                                <span class="key-badge">✓ (Kunci)</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        @endif

        <!-- 2. BAGIAN: PILIHAN GANDA KOMPLEKS (AKM) -->
        @if (isset($pgComplexQuestions) && $pgComplexQuestions->isNotEmpty())
            <div class="section-title">{{ $secLetters[$secIdx++] }}. Pilihan Ganda Kompleks</div>
            <p class="section-desc" style="font-weight: bold; margin: 4px 0 8px 0;">Pilihlah lebih dari satu jawaban yang benar dengan memberi tanda centang (✓) pada kotak pilihan jawaban!</p>

            @foreach ($pgComplexQuestions as $q)
                @php
                    $isQArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlStem($q->question_text);
                    $rawOpts = is_array($q->options) ? $q->options : json_decode($q->options, true);
                    $isOptsArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlOptions($rawOpts);
                @endphp
                <div class="question-item {{ $isQArabic ? 'is-arabic-rtl' : '' }}">
                    {!! render_exam_question_stem($q, true) !!}

                    @php
                        $alphaMap = ['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd', 'E' => 'e'];
                        $hijaiyahMap = ['A' => 'أ', 'B' => 'ب', 'C' => 'ج', 'D' => 'د', 'E' => 'هـ'];
                        $keys = array_map('trim', explode(',', strtoupper($q->correct_answer ?? '')));
                        $validOpts = [];
                        $maxOptLen = 0;
                        $hasComplexHtml = false;

                        if (!empty($rawOpts)) {
                            foreach ($alphaMap as $uKey => $lKey) {
                                if (isset($rawOpts[$uKey]) && trim((string)$rawOpts[$uKey]) !== '') {
                                    $val = $rawOpts[$uKey];
                                    $clean = trim(strip_tags($val));
                                    $len = mb_strlen($clean);
                                    if ($len > $maxOptLen) {
                                        $maxOptLen = $len;
                                    }
                                    if (preg_match('/<table|<ul|<ol|<div|<p|<br\s*\/?>/i', $val)) {
                                        $hasComplexHtml = true;
                                    }
                                    $hKey = $hijaiyahMap[$uKey] ?? $lKey;
                                    $formattedVal = strip_tags($val) !== $val ? render_exam_question_html($val) : format_word_math_print_html(e($val));
                                    $validOpts[] = [
                                        'upper' => $uKey,
                                        'lower' => $lKey,
                                        'latin_label' => $lKey . '.',
                                        'arab_label' => $hKey . '.',
                                        'label' => $isOptsArabic ? ($hKey . '.') : ($lKey . '.'),
                                        'val' => $formattedVal,
                                        'is_correct' => ($showKeys && in_array($uKey, $keys)),
                                    ];
                                }
                            }
                        }

                        $isShortOpts = (count($validOpts) >= 3 && count($validOpts) <= 5 && !$hasComplexHtml && $maxOptLen <= 32);
                    @endphp
                    @if (!empty($validOpts))
                        <div class="options-container {{ $isOptsArabic ? 'is-opts-rtl' : '' }}">
                            @if ($isShortOpts)
                                <table class="options-grid-table" style="width: 100%; border-collapse: collapse; border: none; margin: 2px 0;">
                                    <tbody>
                                        @php
                                            $half = (int) ceil(count($validOpts) / 2);
                                        @endphp
                                        @for ($r = 0; $r < $half; $r++)
                                            @php
                                                $leftOpt = $validOpts[$r] ?? null;
                                                $rightOpt = $validOpts[$r + $half] ?? null;
                                            @endphp
                                            <tr>
                                                <td style="width: 50%; vertical-align: top; border: none;">
                                                    @if ($leftOpt)
                                                        <div style="display: flex; align-items: flex-start;">
                                                            <span class="opt-label-complex">
                                                                <span class="opt-box">{{ $leftOpt['is_correct'] ? '✓' : '' }}</span><span class="opt-letter" data-latin="{{ $leftOpt['latin_label'] }}" data-arab="{{ $leftOpt['arab_label'] }}">{{ $leftOpt['label'] }}</span>
                                                            </span>
                                                            <span class="opt-text" dir="auto">{!! $leftOpt['val'] !!}</span>
                                                            @if ($leftOpt['is_correct'])
                                                                <span class="key-badge">✓</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </td>
                                                <td style="width: 50%; vertical-align: top; border: none;">
                                                    @if ($rightOpt)
                                                        <div style="display: flex; align-items: flex-start;">
                                                            <span class="opt-label-complex">
                                                                <span class="opt-box">{{ $rightOpt['is_correct'] ? '✓' : '' }}</span><span class="opt-letter" data-latin="{{ $rightOpt['latin_label'] }}" data-arab="{{ $rightOpt['arab_label'] }}">{{ $rightOpt['label'] }}</span>
                                                            </span>
                                                            <span class="opt-text" dir="auto">{!! $rightOpt['val'] !!}</span>
                                                            @if ($rightOpt['is_correct'])
                                                                <span class="key-badge">✓</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endfor
                                    </tbody>
                                </table>
                            @else
                                <ul class="options-list">
                                    @foreach ($validOpts as $opt)
                                        <li style="display: flex; align-items: flex-start; margin-bottom: 2px;">
                                            <span class="opt-label-complex">
                                                <span class="opt-box">{{ $opt['is_correct'] ? '✓' : '' }}</span><span class="opt-letter" data-latin="{{ $opt['latin_label'] }}" data-arab="{{ $opt['arab_label'] }}">{{ $opt['label'] }}</span>
                                            </span>
                                            <span class="opt-text" dir="auto">{!! $opt['val'] !!}</span>
                                            @if ($opt['is_correct'])
                                                <span class="key-badge">✓</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        @endif

        <!-- 3. BAGIAN: BENAR / SALAH -->
        @if (isset($trueFalseQuestions) && $trueFalseQuestions->isNotEmpty())
            <div class="section-title">{{ $secLetters[$secIdx++] }}. Pernyataan Benar - Salah</div>

            @php
                $singleTfList = [];
                $matrixTfList = [];
                foreach ($trueFalseQuestions as $q) {
                    $opts = is_array($q->options) ? $q->options : json_decode($q->options, true);
                    $statements = $opts['statements'] ?? [];
                    $isMat = ($opts['mode'] ?? '') === 'matrix' || count($statements) > 1;
                    if ($isMat) {
                        $matrixTfList[] = $q;
                    } else {
                        $singleTfList[] = $q;
                    }
                }
            @endphp

            {{-- 3A. TABEL UTUH BENAR / SALAH MODE PER-NOMOR (Mendukung multi sub-tabel seperti Kalimat Terbuka/Tertutup & Benar/Salah) --}}
            @if (!empty($singleTfList))
                @php
                    $tfTableGroups = [];
                    foreach ($singleTfList as $tfQ) {
                        $tfOpts = is_array($tfQ->options) ? $tfQ->options : json_decode($tfQ->options, true);
                        $lLbl = trim((string) ($tfOpts['left_label'] ?? ''));
                        $rLbl = trim((string) ($tfOpts['right_label'] ?? ''));
                        $stm = trim((string) ($tfOpts['stimulus'] ?? ''));
                        $sig = $lLbl . '|' . $rLbl;
                        $lastIdx = count($tfTableGroups) - 1;
                        if ($lastIdx >= 0 && $tfTableGroups[$lastIdx]['sig'] === $sig && $stm === '') {
                            $tfTableGroups[$lastIdx]['items'][] = $tfQ;
                        } else {
                            $tfTableGroups[] = [
                                'sig' => $sig,
                                'left_label' => $lLbl !== '' ? $lLbl : 'Benar',
                                'right_label' => $rLbl !== '' ? $rLbl : 'Salah',
                                'is_custom_labels' => ($lLbl !== '' && $rLbl !== ''),
                                'stimulus' => $stm !== '' ? $stm : null,
                                'items' => [$tfQ],
                            ];
                        }
                    }
                @endphp

                @foreach ($tfTableGroups as $gIdx => $tfGroup)
                    @if ($tfGroup['stimulus'])
                        {!! render_table_stimulus_box($tfGroup['stimulus']) !!}
                    @elseif ($gIdx === 0)
                        <p class="section-desc" style="font-weight: bold; margin: 4px 0 8px 0;">Bacalah setiap pernyataan berikut dengan teliti, kemudian berikan tanda centang (✓) pada kolom Benar jika pernyataan sesuai atau pada kolom Salah jika pernyataan tidak sesuai!</p>
                    @endif

                    @php
                        $stmtColW = $tfGroup['is_custom_labels'] ? '66%' : '74%';
                        $optColW = $tfGroup['is_custom_labels'] ? '14%' : '10%';
                    @endphp
                    <table class="akm-table" style="margin-bottom: {{ !$loop->last ? '8px' : '0' }};">
                        <thead>
                            <tr>
                                <th width="6%" style="text-align: center;">No</th>
                                <th width="{{ $stmtColW }}" style="text-align: left;">Pernyataan</th>
                                <th width="{{ $optColW }}" style="text-align: center;">{{ $tfGroup['left_label'] }}</th>
                                <th width="{{ $optColW }}" style="text-align: center;">{{ $tfGroup['right_label'] }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tfGroup['items'] as $q)
                                <tr>
                                    <td align="center" style="font-weight: bold; vertical-align: top;">
                                        <span class="q-num-inline" data-latin="{{ $q->question_number }}." data-arab="{{ to_arabic_indic_digits($q->question_number) }}.">{{ $q->question_number }}.</span>
                                    </td>
                                    <td style="vertical-align: top;">
                                        {!! render_exam_question_stem($q, false) !!}
                                    </td>
                                    <td align="center" style="vertical-align: middle; font-weight: bold; font-size: 11pt; color: #059669;">
                                        @if ($showKeys && strtoupper($q->correct_answer) === 'B')
                                            ✓
                                        @endif
                                    </td>
                                    <td align="center" style="vertical-align: middle; font-weight: bold; font-size: 11pt; color: #dc2626;">
                                        @if ($showKeys && strtoupper($q->correct_answer) === 'S')
                                            ✓
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            @endif

            {{-- 3B. JIKA ADA SOAL MODE MATRIKS AKM (1 Soal Banyak Pernyataan) --}}
            @if (!empty($matrixTfList))
                @foreach ($matrixTfList as $q)
                    @php $isQArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlStem($q->question_text); @endphp
                    <div class="question-item {{ $isQArabic ? 'is-arabic-rtl' : '' }}">
                        {!! render_exam_question_stem($q, true) !!}

                        @php
                            $opts = is_array($q->options) ? $q->options : json_decode($q->options, true);
                            $statements = $opts['statements'] ?? [];
                        @endphp
                        @if (!empty($statements))
                            <table class="akm-table">
                                <thead>
                                    <tr>
                                        <th width="6%">No</th>
                                        <th width="74%">Pernyataan</th>
                                        <th width="10%">B</th>
                                        <th width="10%">S</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($statements as $sIdx => $st)
                                        <tr>
                                            <td align="center">{{ $sIdx + 1 }}</td>
                                            <td>{!! format_word_math_print_html(e($st['text'] ?? '-')) !!}</td>
                                            <td align="center" style="font-weight: bold;">
                                                {{ ($showKeys && ($st['answer'] ?? '') === 'B') ? '✓' : '' }}
                                            </td>
                                            <td align="center" style="font-weight: bold;">
                                                {{ ($showKeys && ($st['answer'] ?? '') === 'S') ? '✓' : '' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                @endforeach
            @endif
        @endif

        <!-- 4. BAGIAN: MENJODOHKAN -->
        @if (isset($matchingQuestions) && $matchingQuestions->isNotEmpty())
            <div class="section-title">{{ $secLetters[$secIdx++] }}. Menjodohkan</div>

            @php
                // Pisahkan antara soal mode mandiri (No. 36-40) dan mode matriks
                $singleMatchingList = [];
                $matrixMatchingList = [];

                foreach ($matchingQuestions as $mq) {
                    $mOpts = is_array($mq->options) ? $mq->options : json_decode($mq->options, true);
                    $pairs = $mOpts['pairs'] ?? [];
                    $isMat = ($mOpts['mode'] ?? '') === 'matrix' || count($pairs) > 1;
                    if ($isMat) {
                        $matrixMatchingList[] = $mq;
                    } else {
                        $singleMatchingList[] = $mq;
                    }
                }
            @endphp

            {{-- 4A. TABEL UTUH MENJODOHKAN MODE MANDIRI DENGAN KOLOM JAWABAN DI TENGAH --}}
            @if (!empty($singleMatchingList))
                @php
                    // Kumpulkan semua pilihan kanan yang unik, diurutkan berdasarkan huruf A, B, C...
                    $rightOptions = [];
                    foreach ($singleMatchingList as $sqIdx => $sq) {
                        $sOpts = is_array($sq->options) ? $sq->options : json_decode($sq->options, true);
                        $rText = $sOpts['right_text'] ?? ($sOpts['pairs'][0]['right'] ?? '');
                        $rawKey = strtoupper($sq->correct_answer ?: ($sOpts['key'] ?? chr(65 + $sqIdx)));
                        if (!empty($rText)) {
                            if (!isset($rightOptions[$rawKey])) {
                                $rightOptions[$rawKey] = $rText;
                            } else {
                                $candKey = $rawKey;
                                for ($k = 0; $k < 26; $k++) {
                                    $c = chr(65 + $k);
                                    if (!isset($rightOptions[$c])) {
                                        $candKey = $c;
                                        break;
                                    }
                                }
                                $rightOptions[$candKey] = $rText;
                            }
                        }
                    }
                    ksort($rightOptions);
                    $rightList = [];
                    foreach ($rightOptions as $k => $text) {
                        $rightList[] = ['key' => $k, 'text' => $text];
                    }
                    $maxRows = max(count($singleMatchingList), count($rightList));

                    // Hitung rentang nomor soal dan rentang pilihan huruf secara otomatis
                    $firstMatchNo = $singleMatchingList[0]->question_number ?? 1;
                    $lastMatchItem = end($singleMatchingList);
                    $lastMatchNo = $lastMatchItem->question_number ?? count($singleMatchingList);
                    $matchRangeStr = ($firstMatchNo == $lastMatchNo) ? "Nomor {$firstMatchNo}" : "Nomor {$firstMatchNo}-{$lastMatchNo}";

                    $firstLetter = !empty($rightList) ? $rightList[0]['key'] : 'A';
                    $lastLetterItem = end($rightList);
                    $lastLetter = !empty($lastLetterItem) ? $lastLetterItem['key'] : 'E';
                    $letterRangeStr = ($firstLetter == $lastLetter) ? "Huruf {$firstLetter}" : "Huruf {$firstLetter}-{$lastLetter}";
                @endphp

                @php
                    $matchStimulus = null;
                    foreach ($singleMatchingList as $mqStim) {
                        $mqOpts = is_array($mqStim->options) ? $mqStim->options : json_decode($mqStim->options, true);
                        if (!empty($mqOpts['stimulus'])) {
                            $matchStimulus = $mqOpts['stimulus'];
                            break;
                        }
                    }
                @endphp
                <p class="section-desc" style="font-weight: bold; margin: 4px 0 8px 0;">
                    Pasangkan pernyataan/istilah pada Lajur Kiri ({{ $matchRangeStr }}) dengan pilihan jawaban yang paling tepat pada Lajur Kanan ({{ $letterRangeStr }})! Tuliskan huruf pilihannya saja pada kolom Jawaban di tengah!
                </p>

                @if ($matchStimulus)
                    {!! render_table_stimulus_box($matchStimulus) !!}
                @endif

                <table class="akm-table">
                    <thead>
                        <tr>
                            <th width="6%" style="text-align: center;">No</th>
                            <th width="38%" style="text-align: left;">Pernyataan / Istilah</th>
                            <th width="10%" style="text-align: center;">Jawaban</th>
                            <th width="46%" style="text-align: left;">Pilihan Pasangan Jawaban</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($r = 0; $r < $maxRows; $r++)
                            @php
                                $leftQ = $singleMatchingList[$r] ?? null;
                                $rightItem = $rightList[$r] ?? null;
                            @endphp
                            <tr>
                                <td align="center" style="font-weight: bold; vertical-align: top;">
                                    @if ($leftQ)
                                        <span class="q-num-inline" data-latin="{{ $leftQ->question_number }}." data-arab="{{ to_arabic_indic_digits($leftQ->question_number) }}.">{{ $leftQ->question_number }}.</span>
                                    @endif
                                </td>
                                <td style="vertical-align: top;">
                                    @if ($leftQ)
                                        {!! render_exam_question_stem($leftQ, false) !!}
                                    @endif
                                </td>
                                <td align="center" style="vertical-align: middle; font-weight: bold; font-size: 11pt;">
                                    @if ($leftQ)
                                        @if ($showKeys)
                                            <span style="color: #059669; font-weight: bold;">{{ strtoupper($leftQ->correct_answer ?: '-') }}</span>
                                        @else
                                            &nbsp;
                                        @endif
                                    @endif
                                </td>
                                <td style="vertical-align: top;">
                                    @if ($rightItem)
                                        <strong>{{ $rightItem['key'] }}.</strong> {!! format_word_math_print_html(e($rightItem['text'])) !!}
                                    @endif
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            @endif

            {{-- 4B. JIKA ADA SOAL MENJODOHKAN MODE MATRIKS (1 Soal Banyak Pasangan) --}}
            @if (!empty($matrixMatchingList))
                @if (empty($singleMatchingList))
                    <p class="section-desc" style="font-weight: bold; margin: 4px 0 8px 0;">
                        Pasangkan pernyataan pada Kolom Kiri dengan pilihan jawaban yang paling tepat pada Kolom Kanan! Tuliskan huruf pilihannya saja pada kolom Jawaban di tengah!
                    </p>
                @endif
                @foreach ($matrixMatchingList as $q)
                    @php $isQArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlStem($q->question_text); @endphp
                    <div class="question-item {{ $isQArabic ? 'is-arabic-rtl' : '' }}">
                        {!! render_exam_question_stem($q, true) !!}

                        @php
                            $opts = is_array($q->options) ? $q->options : json_decode($q->options, true);
                            $pairs = $opts['pairs'] ?? [];
                        @endphp
                        @if (!empty($pairs))
                            <table class="akm-table">
                                <thead>
                                    <tr>
                                        <th width="45%" style="text-align: left;">Kolom Kiri (Pernyataan)</th>
                                        <th width="12%" style="text-align: center;">Jawaban</th>
                                        <th width="43%" style="text-align: left;">Kolom Kanan (Pilihan Jawaban)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pairs as $pIdx => $pair)
                                        @php
                                            $pairKey = strtoupper(trim((string) ($pair['key'] ?? '')));
                                        @endphp
                                        <tr>
                                            <td style="vertical-align: top;"><strong>{{ $pIdx + 1 }}.</strong> {!! format_word_math_print_html(e($pair['left'] ?? '-')) !!}</td>
                                            <td align="center" style="vertical-align: middle; font-weight: bold; font-size: 11pt;">
                                                @if ($showKeys)
                                                    <span style="color: #059669; font-weight: bold;">{{ $pairKey ?: '-' }}</span>
                                                @else
                                                    &nbsp;
                                                @endif
                                            </td>
                                            <td style="vertical-align: top;"><strong>{{ chr(65 + $pIdx) }}.</strong> {!! format_word_math_print_html(e($pair['right'] ?? '-')) !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @if ($showKeys && !empty($q->correct_answer))
                                <div style="font-size: 8.5pt; color: #059669; font-weight: bold; margin-top: 3px;">
                                    Kunci Pasangan: {{ $q->correct_answer }}
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach
            @endif
        @endif

        <!-- 5. BAGIAN: ISIAN SINGKAT -->
        @if (isset($shortAnswerQuestions) && $shortAnswerQuestions->isNotEmpty())
            <div class="section-title">{{ $secLetters[$secIdx++] }}. Isian Singkat</div>
            <p class="section-desc" style="font-weight: bold; margin: 4px 0 8px 0;">Jawablah pertanyaan-pertanyaan berikut dengan singkat dan tepat!</p>

            @foreach ($shortAnswerQuestions as $q)
                @php $isQArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlStem($q->question_text); @endphp
                <div class="question-item {{ $isQArabic ? 'is-arabic-rtl' : '' }}">
                    {!! render_exam_question_stem($q, true) !!}

                    <div class="short-answer-line">
                        <strong>Jawaban:</strong>
                        <span class="short-answer-dots"></span>
                    </div>
                    @if ($showKeys && !empty($q->correct_answer))
                        <div class="answer-key-box" style="font-size: 8.5pt; color: #059669; font-weight: bold; margin-top: 2px;">
                            Kunci: {!! format_word_math_print_html(e($q->correct_answer)) !!}
                        </div>
                    @endif
                </div>
            @endforeach
        @endif

        <!-- 6. BAGIAN: URAIAN / ESSAY -->
        @if ($essayQuestions->isNotEmpty())
            <div class="section-title">{{ $secLetters[$secIdx++] }}. Uraian</div>
            <p class="section-desc" style="font-weight: bold; margin: 4px 0 8px 0;">Jawablah pertanyaan-pertanyaan berikut dengan jelas dan tepat!</p>

            @foreach ($essayQuestions as $q)
                @php $isQArabic = $isArabicSubject && \App\Services\ExamDocxService::isArabicRtlStem($q->question_text); @endphp
                <div class="question-item {{ $isQArabic ? 'is-arabic-rtl' : '' }}">
                    {!! render_exam_question_stem($q, true) !!}

                    @if ($showKeys && !empty($q->correct_answer))
                        <div class="answer-key-box" style="margin-top: 4px; padding: 4px 8px; background: #f0fdf4; border: 1px solid #bbf7d0; font-size: 9pt;">
                            <strong>Kunci / Pedoman Penskoran:</strong> {!! format_word_math_print_html(nl2br(e($q->correct_answer))) !!}
                        </div>
                    @endif
                </div>
            @endforeach
        @endif
    </div>

    <!-- RUNNING FOOTER -->
    <div style="text-align: center; font-style: italic; font-size: 8pt; margin-top: 6px; color: #333; border-top: 1px dotted #888; padding-top: 3px;">
        Kerjakan lah soal dengan teliti dan benar, jangan terburu-buru
    </div>
    </div> <!-- END #print-sheet -->

    <script>
        function setPaper(size) {
            const styleEl = document.getElementById('page-size-style');
            const btnF4 = document.getElementById('btn-paper-f4');
            const btnA4 = document.getElementById('btn-paper-a4');
            const sheet = document.getElementById('print-sheet');

            if (size === 'f4') {
                styleEl.innerHTML = '@page { size: 215mm 330mm; margin: 5mm 10mm 8mm 10mm; }';
                btnF4.classList.add('active');
                btnA4.classList.remove('active');
                sheet.style.maxWidth = '215mm';
                sheet.style.minHeight = '330mm';
            } else {
                styleEl.innerHTML = '@page { size: 210mm 297mm; margin: 5mm 10mm 8mm 10mm; }';
                btnA4.classList.add('active');
                btnF4.classList.remove('active');
                sheet.style.maxWidth = '210mm';
                sheet.style.minHeight = '297mm';
            }
        }

        function setDensity(mode) {
            const btnCompact = document.getElementById('btn-den-compact');
            const btnNormal = document.getElementById('btn-den-normal');

            if (mode === 'compact') {
                document.body.classList.add('density-compact');
                document.body.classList.remove('density-normal');
                btnCompact.classList.add('active', 'active-green');
                btnNormal.classList.remove('active');
            } else {
                document.body.classList.remove('density-compact');
                document.body.classList.add('density-normal');
                btnNormal.classList.add('active');
                btnCompact.classList.remove('active', 'active-green');
            }
        }

        function setScale(val) {
            ['100', '95', '90', '85'].forEach(s => {
                document.body.classList.remove('scale-' + s);
                const b = document.getElementById('btn-scale-' + s);
                if (b) b.classList.remove('active');
            });

            document.body.classList.add('scale-' + val);
            const activeBtn = document.getElementById('btn-scale-' + val);
            if (activeBtn) activeBtn.classList.add('active');
        }

        function setLayout(cols) {
            const container = document.querySelector('.content-container');
            const btn2 = document.getElementById('btn-layout-2');
            const btn1 = document.getElementById('btn-layout-1');

            if (cols === '2col') {
                container.classList.add('col-2');
                btn2.classList.add('active');
                btn1.classList.remove('active');
            } else {
                container.classList.remove('col-2');
                btn1.classList.add('active');
                btn2.classList.remove('active');
            }
        }

        function setImageSize(mode) {
            ['small', 'normal', 'large'].forEach(m => {
                document.body.classList.remove('img-size-' + m);
                const b = document.getElementById('btn-img-' + m);
                if (b) b.classList.remove('active');
            });
            document.body.classList.add('img-size-' + mode);
            document.body.dataset.imgSize = mode;
            const activeBtn = document.getElementById('btn-img-' + mode);
            if (activeBtn) activeBtn.classList.add('active');
        }

        function setArabicMode(mode) {
            const btnAuto = document.getElementById('btn-rtl-auto');
            const btnOn = document.getElementById('btn-rtl-on');
            const btnOff = document.getElementById('btn-rtl-off');
            document.body.classList.remove('arabic-auto', 'arabic-rtl');
            [btnAuto, btnOn, btnOff].forEach(b => b && b.classList.remove('active', 'active-green'));
            if (mode === 'auto') {
                document.body.classList.add('arabic-auto');
                if (btnAuto) btnAuto.classList.add('active', 'active-green');
            } else if (mode === 'rtl') {
                document.body.classList.add('arabic-rtl');
                if (btnOn) btnOn.classList.add('active', 'active-green');
            } else {
                if (btnOff) btnOff.classList.add('active');
            }
        }

        function setArabicDigits(useArab) {
            const btnArab = document.getElementById('btn-num-arab');
            const btnLatin = document.getElementById('btn-num-latin');
            document.querySelectorAll('.q-number[data-latin][data-arab], .q-num-inline[data-latin][data-arab]').forEach(el => {
                el.textContent = useArab ? el.getAttribute('data-arab') : el.getAttribute('data-latin');
            });
            if (btnArab && btnLatin) {
                btnArab.classList.toggle('active', !!useArab);
                btnLatin.classList.toggle('active', !useArab);
            }
        }

        function setArabicOptionLabels(mode) {
            const btnAuto = document.getElementById('btn-opt-auto');
            const btnHij = document.getElementById('btn-opt-hijaiyah');
            const btnLat = document.getElementById('btn-opt-latin');
            document.querySelectorAll('.opt-label[data-latin][data-arab], .opt-letter[data-latin][data-arab]').forEach(el => {
                if (mode === 'hijaiyah') {
                    el.textContent = el.getAttribute('data-arab');
                } else if (mode === 'latin') {
                    el.textContent = el.getAttribute('data-latin');
                } else {
                    const container = el.closest('.options-container');
                    const useArab = container && container.classList.contains('is-opts-rtl');
                    el.textContent = useArab ? el.getAttribute('data-arab') : el.getAttribute('data-latin');
                }
            });
            if (btnAuto) btnAuto.classList.toggle('active', mode === 'auto');
            if (btnHij) btnHij.classList.toggle('active', mode === 'hijaiyah');
            if (btnLat) btnLat.classList.toggle('active', mode === 'latin');
        }

        function updateExamEvent() {
            const eventVal = document.getElementById('select-event').value;
            const semVal = document.getElementById('select-semester').value;
            const titleEl = document.getElementById('display-event-title');
            const codeEl = document.getElementById('display-exam-code');
            
            let titleText = '';
            let semNum = semVal === 'GENAP' ? '2' : '1';

            if (eventVal === 'ASAS') {
                titleText = 'ASESMEN SUMATIF AKHIR SEMESTER ' + semVal + ' (ASAS)';
            } else if (eventVal === 'ASTS') {
                titleText = 'ASESMEN SUMATIF TENGAH SEMESTER ' + semVal + ' (ASTS)';
            } else if (eventVal === 'ASAT') {
                titleText = 'ASESMEN SUMATIF AKHIR TAHUN (ASAT)';
            } else if (eventVal === 'AM') {
                titleText = 'ASESMEN MADRASAH (AM)';
            } else if (eventVal === 'FORMATIF') {
                titleText = 'ASESMEN FORMATIF / ULANGAN HARIAN';
            }

            if (titleEl) {
                titleEl.textContent = titleText;
            }

            if (codeEl) {
                const yearShort = '{{ $yearShort }}';
                const subjCode = '{{ $subjCode }}';
                codeEl.textContent = eventVal + '-' + semNum + '.' + yearShort + '- ' + subjCode;
            }
        }

        // Sinkronisasi nilai default dropdown sesuai paket soal
        document.addEventListener('DOMContentLoaded', function() {
            const evEl = document.getElementById('select-event');
            const smEl = document.getElementById('select-semester');
            if (evEl) evEl.value = '{{ $currentEvent }}';
            if (smEl) smEl.value = '{{ $semesterLabel }}';
        });

        // Fungsi Ekspor Resmi Naskah Soal ke Microsoft Word (.doc)
        function downloadNaskahWord() {
            const btnWord = document.getElementById('btn-unduh-word');
            const originalText = btnWord ? btnWord.innerHTML : '';
            if (btnWord) {
                btnWord.innerHTML = '⏳ Menyiapkan Word...';
                btnWord.disabled = true;
            }

            try {
                const isA4 = document.getElementById('btn-paper-a4')?.classList.contains('active');
                const paperName = isA4 ? 'A4' : 'F4';
                const paperSizeCss = isA4 ? '210mm 297mm' : '215.9mm 330.2mm';
                const paperMarginCss = '12mm 15mm 12mm 15mm';

                const is2Col = document.getElementById('btn-layout-2')?.classList.contains('active');
                const layoutName = is2Col ? '2Kolom' : '1Kolom';

                const isCompact = document.body.classList.contains('density-compact');
                const fontSizeCss = '10pt';
                const lineHeightCss = isCompact ? '1.22' : '1.25';

                const subjectName = @json($package->subject->name ?? 'Informatika');
                const classDisplay = @json($classDisplay ?? 'Kelas');
                const academicYear = @json($package->academicYear->year ?? '2026/2027');
                const examCode = document.getElementById('display-exam-code')?.textContent.trim() || @json($examCode);
                const eventTitle = document.getElementById('display-event-title')?.textContent.trim() || @json($fullTitle);

                // Kloning container butir soal
                const originalContainer = document.querySelector('.content-container');
                if (!originalContainer) throw new Error('Kontainer soal tidak ditemukan');
                const cloneContainer = originalContainer.cloneNode(true);

                // Koleksi dan bundle gambar
                const imgParts = [];
                let imgSeq = 1;

                // 1. Logo Madrasah
                const logoBase64Data = @json($logoBase64);
                let logoFileName = '';
                if (logoBase64Data) {
                    logoFileName = 'logo_madrasah.png';
                    const cleanLogoB64 = logoBase64Data.replace(/^data:image\/[a-z]+;base64,/, '');
                    imgParts.push({
                        name: logoFileName,
                        type: 'image/png',
                        base64: cleanLogoB64
                    });
                }

                // 2. Gambar stimulus soal
                const realImgs = originalContainer.querySelectorAll('img.q-img');
                const cloneImgs = cloneContainer.querySelectorAll('img.q-img');
                cloneImgs.forEach((img, idx) => {
                    let b64 = '';
                    const src = img.getAttribute('src') || '';
                    if (src.startsWith('data:image')) {
                        b64 = src;
                    } else if (realImgs[idx]) {
                        try {
                            const c = document.createElement('canvas');
                            c.width = realImgs[idx].naturalWidth || realImgs[idx].width || 120;
                            c.height = realImgs[idx].naturalHeight || realImgs[idx].height || 120;
                            const ctx = c.getContext('2d');
                            ctx.drawImage(realImgs[idx], 0, 0);
                            b64 = c.toDataURL('image/png');
                        } catch(e) {}
                    }

                    if (b64) {
                        const fileName = 'stimulus_' + (imgSeq++) + '.png';
                        const cleanB64 = b64.replace(/^data:image\/[a-z0-9-+.]+;base64,/i, '');
                        imgParts.push({
                            name: fileName,
                            type: 'image/png',
                            base64: cleanB64
                        });
                        img.setAttribute('src', fileName);
                    }
                    const customPx = parseInt(img.getAttribute('data-custom-height') || '0', 10);
                    const globalSize = document.body.dataset.imgSize || 'normal';
                    if (img.classList.contains('q-img-side')) {
                        const sideH = customPx > 0 ? customPx : (globalSize === 'small' ? 48 : (globalSize === 'large' ? 120 : 75));
                        img.style.maxWidth = '140pt';
                        img.style.maxHeight = Math.round(sideH * 0.75) + 'pt';
                        img.style.width = 'auto';
                        img.style.height = 'auto';
                        img.style.display = 'inline-block';
                        img.style.margin = '0';
                        img.style.border = 'none';
                        img.style.padding = '0';
                    } else {
                        const blockH = customPx > 0 ? customPx : (globalSize === 'small' ? 60 : (globalSize === 'large' ? 165 : (document.body.classList.contains('density-compact') ? 100 : 140)));
                        img.style.maxWidth = '95%';
                        img.style.maxHeight = Math.round(blockH * 0.75) + 'pt';
                        img.style.width = 'auto';
                        img.style.height = 'auto';
                        img.style.display = 'block';
                        img.style.margin = img.classList.contains('q-img-above') ? '0 0 4pt 0' : '4pt 0 4pt 15pt';
                        img.style.border = '1pt solid #ccc';
                        img.style.padding = '2pt';
                    }
                });

                // Perapian tabel AKM & Soal di dalam Word (kecuali tabel opsi jawaban & layout gambar menyamping)
                cloneContainer.querySelectorAll('table:not(.options-grid-table):not(.q-side-layout-table)').forEach(tbl => {
                    tbl.setAttribute('border', '1');
                    tbl.setAttribute('cellspacing', '0');
                    tbl.setAttribute('cellpadding', '2');
                    tbl.style.borderCollapse = 'collapse';
                    tbl.style.border = '1pt solid #000000';
                    tbl.style.pageBreakInside = 'avoid';
                    tbl.style.breakInside = 'avoid';
                    tbl.style.fontFamily = "'Times New Roman', Times, serif";
                    tbl.style.fontSize = '9pt';
                    tbl.querySelectorAll('th, td').forEach(c => {
                        c.style.border = '1pt solid #000000';
                        c.style.padding = '2.5pt 4pt';
                        c.style.fontFamily = "'Times New Roman', Times, serif";
                    });
                });

                cloneContainer.querySelectorAll('table.q-side-layout-table').forEach(tbl => {
                    tbl.setAttribute('border', '0');
                    tbl.setAttribute('cellspacing', '0');
                    tbl.setAttribute('cellpadding', '0');
                    tbl.style.borderCollapse = 'collapse';
                    tbl.style.border = 'none';
                    tbl.style.width = '100%';
                    tbl.style.pageBreakInside = 'avoid';
                    tbl.style.breakInside = 'avoid';
                    tbl.querySelectorAll('td').forEach(c => {
                        c.style.border = 'none';
                        c.style.verticalAlign = 'bottom';
                        c.style.padding = c.classList.contains('q-side-img-cell') ? '0' : '0 6pt 2pt 6pt';
                    });
                });

                const isFullArabicRtl = document.body.classList.contains('arabic-rtl');
                const isAutoArabic = document.body.classList.contains('arabic-auto');

                cloneContainer.querySelectorAll('table.options-grid-table').forEach(tbl => {
                    const parentOpt = tbl.closest('.options-container');
                    const tblRtl = isFullArabicRtl || (isAutoArabic && parentOpt && parentOpt.classList.contains('is-opts-rtl'));
                    tbl.setAttribute('border', '0');
                    tbl.setAttribute('cellspacing', '0');
                    tbl.setAttribute('cellpadding', '0');
                    tbl.style.borderCollapse = 'collapse';
                    tbl.style.border = 'none';
                    tbl.style.width = '100%';
                    tbl.style.direction = tblRtl ? 'rtl' : 'ltr';
                    tbl.style.pageBreakInside = 'avoid';
                    tbl.style.breakInside = 'avoid';
                    tbl.style.fontFamily = "'Times New Roman', Times, serif";
                    tbl.querySelectorAll('td').forEach(c => {
                        c.style.border = 'none';
                        c.style.padding = tblRtl ? '1.5pt 0 1.5pt 6pt' : '1.5pt 6pt 1.5pt 0';
                        c.style.verticalAlign = 'top';
                        c.style.textAlign = tblRtl ? 'right' : 'left';
                        c.style.fontFamily = "'Times New Roman', Times, serif";
                    });
                });

                // Perapian proteksi putus nomor butir soal (per-butir pada mode otomatis Bahasa Arab)
                cloneContainer.querySelectorAll('.question-item').forEach(qi => {
                    const qRtl = isFullArabicRtl || (isAutoArabic && qi.classList.contains('is-arabic-rtl'));
                    qi.style.pageBreakInside = 'avoid';
                    qi.style.breakInside = 'avoid';
                    qi.style.marginBottom = '6pt';
                    qi.style.direction = qRtl ? 'rtl' : 'ltr';
                    qi.style.textAlign = qRtl ? 'right' : 'justify';
                    qi.style.fontFamily = "'Times New Roman', Times, serif";

                    const qNum = qi.querySelector(':scope > .q-number');
                    if (qNum) {
                        qNum.style.float = qRtl ? 'right' : 'left';
                        qNum.style.textAlign = qRtl ? 'right' : 'left';
                    }
                    qi.querySelectorAll(':scope > .q-text, :scope > .q-side-box').forEach(el => {
                        el.style.marginLeft = qRtl ? '0pt' : '20pt';
                        el.style.marginRight = qRtl ? '20pt' : '0pt';
                        el.style.textAlign = qRtl ? 'right' : 'left';
                    });
                    const optCont = qi.querySelector(':scope > .options-container');
                    if (optCont) {
                        const optRtl = isFullArabicRtl || (isAutoArabic && optCont.classList.contains('is-opts-rtl'));
                        optCont.style.direction = optRtl ? 'rtl' : 'ltr';
                        optCont.style.textAlign = optRtl ? 'right' : 'left';
                        optCont.style.marginLeft = optRtl ? '0pt' : '20pt';
                        optCont.style.marginRight = optRtl ? '20pt' : '0pt';
                    }
                });

                // Perapian baris jawaban isian singkat & kotak kunci pada ekspor Word
                cloneContainer.querySelectorAll('.short-answer-line').forEach(el => {
                    const parentQi = el.closest('.question-item');
                    const qRtl = isFullArabicRtl || (isAutoArabic && parentQi && parentQi.classList.contains('is-arabic-rtl'));
                    el.style.marginLeft = qRtl ? '0pt' : '16pt';
                    el.style.marginRight = qRtl ? '18pt' : '0pt';
                    el.style.direction = qRtl ? 'rtl' : 'ltr';
                    el.style.marginTop = '3pt';
                    el.style.fontSize = '9.5pt';
                    const dots = el.querySelector('.short-answer-dots');
                    if (dots) {
                        dots.textContent = is2Col
                            ? ' ........................................'
                            : ' ......................................................................................';
                        dots.style.borderBottom = 'none';
                    }
                });
                cloneContainer.querySelectorAll('.answer-key-box').forEach(el => {
                    const parentQi = el.closest('.question-item');
                    const qRtl = isFullArabicRtl || (isAutoArabic && parentQi && parentQi.classList.contains('is-arabic-rtl'));
                    el.style.marginLeft = qRtl ? '0pt' : '16pt';
                    el.style.marginRight = qRtl ? '18pt' : '0pt';
                });

                let wordHtml = `
<html xmlns:o="urn:schemas-microsoft-com:office:office"
xmlns:w="urn:schemas-microsoft-com:office:word"
xmlns="http://www.w3.org/TR/REC-html40">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
  <title>Naskah Soal - ${subjectName}</title>
  <!--[if gte mso 9]>
  <xml>
    <w:WordDocument>
      <w:View>Print</w:View>
      <w:Zoom>100</w:Zoom>
      <w:DoNotOptimizeForBrowser/>
    </w:WordDocument>
  </xml>
  <![endif]-->
  <style>
    @page Section1 {
      size: ${paperSizeCss};
      mso-page-orientation: portrait;
      margin: ${paperMarginCss};
      mso-header-margin: 0.2in;
      mso-footer-margin: 0.2in;
    }
    div.Section1 {
      page: Section1;
      font-family: 'Times New Roman', Times, serif;
      font-size: ${fontSizeCss};
      line-height: ${lineHeightCss};
      color: #000000;
    }
    table {
      border-collapse: collapse;
      mso-table-lspace: 0pt;
      mso-table-rspace: 0pt;
      font-family: 'Times New Roman', Times, serif;
    }
    .content-container.col-2 {
      column-count: 2;
      column-gap: 18pt;
      mso-column-count: 2;
      mso-column-gap: 18pt;
      text-align: ${isFullArabicRtl ? 'right' : 'justify'};
      direction: ${isFullArabicRtl ? 'rtl' : 'ltr'};
    }
    .content-container {
      width: 100%;
      text-align: ${isFullArabicRtl ? 'right' : 'justify'};
      direction: ${isFullArabicRtl ? 'rtl' : 'ltr'};
      font-family: 'Times New Roman', Times, serif;
    }
    .question-item {
      page-break-inside: avoid;
      break-inside: avoid;
      mso-pagination: lines-together;
      margin-bottom: 6pt;
      text-align: ${isFullArabicRtl ? 'right' : 'justify'};
      direction: ${isFullArabicRtl ? 'rtl' : 'ltr'};
      font-family: 'Times New Roman', Times, serif;
      font-size: ${fontSizeCss};
    }
    .q-number {
      font-weight: bold;
      float: ${isFullArabicRtl ? 'right' : 'left'};
      width: 18pt;
      text-align: ${isFullArabicRtl ? 'right' : 'left'};
      font-family: 'Times New Roman', Times, serif;
    }
    .q-text, .q-side-box {
      margin-left: ${isFullArabicRtl ? '0pt' : '20pt'};
      margin-right: ${isFullArabicRtl ? '20pt' : '0pt'};
      display: block;
      text-indent: 0pt;
      text-align: ${isFullArabicRtl ? 'right' : 'left'};
      font-family: 'Times New Roman', Times, serif;
    }
    .q-text p, .q-text div, .q-text span {
      text-indent: 0pt !important;
      font-family: 'Times New Roman', Times, serif !important;
    }
    .options-container {
      margin-left: ${isFullArabicRtl ? '0pt' : '20pt'};
      margin-right: ${isFullArabicRtl ? '20pt' : '0pt'};
      direction: ${isFullArabicRtl ? 'rtl' : 'ltr'};
      text-align: ${isFullArabicRtl ? 'right' : 'left'};
    }
    .options-grid-table {
      width: 100%;
      border-collapse: collapse;
      border: none;
      margin: 2pt 0;
      direction: ${isFullArabicRtl ? 'rtl' : 'ltr'};
    }
    .options-grid-table td {
      border: none;
      vertical-align: top;
      padding: ${isFullArabicRtl ? '1.5pt 0 1.5pt 6pt' : '1.5pt 6pt 1.5pt 0'};
      text-align: ${isFullArabicRtl ? 'right' : 'left'};
      font-family: 'Times New Roman', Times, serif;
      font-size: ${fontSizeCss};
    }
    .options-list {
      list-style: none;
      margin: 2pt 0 0 0;
      padding-left: 0;
    }
    .options-list li {
      margin-bottom: 1.5pt;
      line-height: 1.15;
      font-family: 'Times New Roman', Times, serif;
      font-size: ${fontSizeCss};
    }
    .opt-label {
      font-weight: bold;
      display: inline-block;
      width: 15pt;
      font-family: 'Times New Roman', Times, serif;
    }
    .opt-label-complex {
      font-weight: bold;
      display: inline-block;
      width: 26pt;
      white-space: nowrap;
      font-family: 'Times New Roman', Times, serif;
    }
    .opt-box {
      display: inline-block;
      width: 9.5pt;
      height: 9.5pt;
      border: 1pt solid #000;
      text-align: center;
      line-height: 9pt;
      font-size: 7.5pt;
      margin-right: 3pt;
      vertical-align: middle;
      font-family: 'Times New Roman', Times, serif;
      background: #ffffff;
    }
    .opt-text {
      font-family: 'Times New Roman', Times, serif;
    }
    .section-title {
      font-weight: bold;
      font-size: 10pt;
      text-transform: uppercase;
      margin: 8pt 0 2pt 0;
      border-bottom: 1pt solid #000;
      padding-bottom: 1pt;
      direction: ltr;
      text-align: left;
      font-family: 'Times New Roman', Times, serif;
    }
    .section-desc {
      font-size: 9pt;
      font-weight: bold;
      font-style: italic;
      margin: 2pt 0 4pt 0;
      direction: ltr;
      text-align: left;
      font-family: 'Times New Roman', Times, serif;
    }
    table.akm-table {
      width: 100%;
      border-collapse: collapse;
      border: 1pt solid #000000;
      margin: 4pt 0 6pt 0;
      font-size: 9pt;
      font-family: 'Times New Roman', Times, serif;
    }
    table.akm-table th, table.akm-table td {
      border: 1pt solid #000000;
      padding: 2.5pt 4pt;
      font-family: 'Times New Roman', Times, serif;
    }
  </style>
</head>
<body style="font-family: 'Times New Roman', Times, serif; color: #000000; margin: 0; padding: 0;">
  <div class="Section1">
    <!-- KODE UJIAN (KOTAK PERSEGI PANJANG) -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 4pt; border: none;">
      <tr>
        <td style="text-align: right; border: none; padding: 0;">
          <table style="display: inline-table; border: 1.5pt solid #000000; border-collapse: collapse;">
            <tr>
              <td style="border: 1.5pt solid #000000; padding: 2pt 8pt; font-size: 9.5pt; font-family: 'Times New Roman', Times, serif; font-weight: bold; text-align: center;">
                ${examCode}
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <!-- KOP RESMI MADRASAH -->
    <table style="width: 100%; border-collapse: collapse; border-bottom: 3pt double #000000; padding-bottom: 5pt; margin-bottom: 7pt; border-top: none; border-left: none; border-right: none;">
      <tr>
        <td style="width: 65px; vertical-align: middle; text-align: center; border: none; padding-right: 8px;">
          ${logoFileName ? `<img src="${logoFileName}" width="60" height="60" style="width: 60px; height: 60px; display: block;" alt="Logo">` : ''}
        </td>
        <td style="vertical-align: middle; text-align: center; border: none; padding: 0 5px;">
          <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2;">
            MADRASAH TSANAWIYAH AL HASANAH
          </div>
          <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2; margin-top: 2px;">
            KECAMATAN CIOMAS KABUPATEN BOGOR
          </div>
          <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2; margin-top: 2px;">
            ${eventTitle}
          </div>
          <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase; font-family: 'Times New Roman', serif; line-height: 1.2; margin-top: 2px;">
            TAHUN PELAJARAN ${academicYear}
          </div>
        </td>
        <td style="width: 65px; border: none;"></td>
      </tr>
    </table>

    <!-- IDENTITAS SISWA -->
    <table style="width: 100%; border-collapse: collapse; font-size: 9pt; font-family: 'Times New Roman', serif; margin-bottom: 6pt; border: none;">
      <tr>
        <td style="width: 17%; border: none; padding: 1.5pt 4pt 1.5pt 0; white-space: nowrap; vertical-align: top;"><strong>MATA PELAJARAN</strong></td>
        <td style="width: 1.5%; border: none; padding: 1.5pt 2pt 1.5pt 0; text-align: center; vertical-align: top;">:</td>
        <td style="width: 46.5%; border: none; padding: 1.5pt 8pt 1.5pt 0; vertical-align: top;">${subjectName.toUpperCase()}</td>
        <td style="width: 15.5%; border: none; padding: 1.5pt 4pt 1.5pt 0; white-space: nowrap; vertical-align: top;"><strong>HARI/TANGGAL</strong></td>
        <td style="width: 1.5%; border: none; padding: 1.5pt 2pt 1.5pt 0; text-align: center; vertical-align: top;">:</td>
        <td style="width: 18%; border: none; padding: 1.5pt 0; vertical-align: top;">________________</td>
      </tr>
      <tr>
        <td style="border: none; padding: 1.5pt 0; white-space: nowrap; vertical-align: top;"><strong>NAMA</strong></td>
        <td style="border: none; padding: 1.5pt 0; text-align: center; vertical-align: top;">:</td>
        <td style="border: none; padding: 1.5pt 4pt 1.5pt 0; vertical-align: top;">______________________</td>
        <td style="border: none; padding: 1.5pt 0; white-space: nowrap; vertical-align: top;"><strong>WAKTU</strong></td>
        <td style="border: none; padding: 1.5pt 0; text-align: center; vertical-align: top;">:</td>
        <td style="border: none; padding: 1.5pt 0; vertical-align: top;">90 Menit</td>
      </tr>
      <tr>
        <td style="border: none; padding: 1.5pt 0; white-space: nowrap; vertical-align: top;"><strong>KELAS</strong></td>
        <td style="border: none; padding: 1.5pt 0; text-align: center; vertical-align: top;">:</td>
        <td colspan="4" style="border: none; padding: 1.5pt 0; vertical-align: top;">${classDisplay}</td>
      </tr>
    </table>

    <!-- PETUNJUK UMUM -->
    <div style="border: 1pt solid #000000; background-color: #fafafa; padding: 4pt 8pt; font-size: 7.5pt; font-family: 'Times New Roman', serif; margin-bottom: 7pt;">
      <strong>PETUNJUK UMUM :</strong>
      <ol style="margin: 2pt 0 0 16pt; padding: 0;">
        <li>Bacalah Do’a sebelum dan sesudah mengerjakan Soal</li>
        <li>Jawaban di kerjakan langsung pada Soal</li>
        <li>Isilah nama dengan lengkap dan jelas, lalu lingkari dalam satu pilihan kelas</li>
        <li>Pergunakan ballpoint untuk mengisi</li>
        <li>Dahulukan menjawab soal – soal yang anda anggap mudah</li>
      </ol>
    </div>

    <!-- BUTIR SOAL -->
    <div class="content-container ${is2Col ? 'col-2' : ''}" ${isFullArabicRtl ? 'dir="rtl"' : ''}>
      ${cloneContainer.innerHTML}
    </div>
  </div>
</body>
</html>`;

                // Kemas Dokumen MHTML Word (.doc)
                const boundary = "----=_NextPart_SiakadMts_Naskah_" + Date.now();
                let mhtml = "";

                mhtml += "MIME-Version: 1.0\r\n";
                mhtml += `Content-Type: multipart/related; boundary="${boundary}"\r\n\r\n`;

                // Part 1: Main HTML Body
                mhtml += `--${boundary}\r\n`;
                mhtml += "Content-Type: text/html; charset=utf-8\r\n";
                mhtml += "Content-Transfer-Encoding: 8bit\r\n\r\n";
                mhtml += wordHtml + "\r\n\r\n";

                // Part 2+: Gambar (Logo & Stimulus)
                imgParts.forEach(part => {
                    const wrappedB64 = part.base64.replace(/(.{76})/g, "$1\r\n");
                    mhtml += `--${boundary}\r\n`;
                    mhtml += `Content-Type: ${part.type}\r\n`;
                    mhtml += "Content-Transfer-Encoding: base64\r\n";
                    mhtml += `Content-Location: ${part.name}\r\n\r\n`;
                    mhtml += wrappedB64 + "\r\n\r\n";
                });

                mhtml += `--${boundary}--\r\n`;

                const blob = new Blob([mhtml], { type: 'application/msword;charset=utf-8' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                const safeMapel = (subjectName || 'Mapel').replace(/[^a-zA-Z0-9_-]/g, '_');
                const safeClass = (classDisplay || 'Kelas').replace(/[^a-zA-Z0-9_-]/g, '_');
                const safeEvent = (document.getElementById('select-event')?.value || 'ASAS').replace(/[^a-zA-Z0-9_-]/g, '_');
                a.href = url;
                a.download = `Naskah_Soal_${safeMapel}_${safeClass}_${safeEvent}_${paperName}_${layoutName}.doc`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);

                if (btnWord) {
                    btnWord.innerHTML = '✅ Terunduh!';
                    setTimeout(() => {
                        btnWord.innerHTML = originalText;
                        btnWord.disabled = false;
                    }, 2000);
                }
            } catch (err) {
                console.error('Word export error:', err);
                alert('Gagal mengunduh dokumen Word. Silakan coba kembali.');
                if (btnWord) {
                    btnWord.innerHTML = originalText;
                    btnWord.disabled = false;
                }
            }
        }
    </script>
</body>
</html>
