<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Dokumen Koreksi Ujian Seluruh Mata Pelajaran</title>
    <style>
        @page {
            margin: {{ $isPortrait ? ($isF4 ? '8mm 8mm 9mm 8mm' : '8mm 7mm 9mm 7mm') : ($isF4 ? '7mm 8mm 8mm 8mm' : '6mm 7mm 7mm 7mm') }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #0f172a;
            background: #ffffff;
            margin: 0;
            padding: 0;
            font-size: {{ $isPortrait ? ($isF4 ? '8.5px' : '8px') : ($isF4 ? '9.5px' : '8.5px') }};
            line-height: 1.25;
        }
        .page-break {
            page-break-after: always;
        }
        .avoid-break {
            page-break-inside: avoid;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .kop-foundation {
            font-size: {{ $isPortrait ? '9px' : '10px' }};
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #334155;
        }
        .kop-school {
            font-size: {{ $isPortrait ? '15px' : '17px' }};
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            margin: 1px 0;
        }
        .kop-sub {
            font-size: {{ $isPortrait ? '8px' : '9px' }};
            color: #475569;
        }
        .kop-divider {
            border-top: 2px solid #0f172a;
            border-bottom: 1px solid #0f172a;
            height: 2px;
            margin: 5px 0 7px 0;
        }
        .doc-title-wrap {
            text-align: center;
            margin-bottom: 7px;
        }
        .doc-title {
            display: inline-block;
            font-size: {{ $isPortrait ? '11px' : '12.5px' }};
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 2px;
            color: #0f172a;
        }
        .doc-subtitle {
            font-size: {{ $isPortrait ? '8.5px' : '9.5px' }};
            font-weight: bold;
            text-transform: uppercase;
            color: #334155;
            margin-top: 3px;
        }
        .meta-box {
            width: 100%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            margin-bottom: 7px;
        }
        .meta-box td {
            border: none;
            padding: 3px 6px;
            vertical-align: top;
            font-size: {{ $isPortrait ? '8px' : '9px' }};
        }
        .meta-inner td {
            border: none;
            padding: 1.5px 2px;
            font-size: {{ $isPortrait ? '8px' : '9px' }};
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #334155;
            padding: {{ $isPortrait ? ($isF4 ? '2.5px 3px' : '2px 2.5px') : ($isF4 ? '3px 4px' : '2.5px 3px') }};
            font-size: {{ $isPortrait ? ($isF4 ? '7.5px' : '7px') : ($isF4 ? '8.5px' : '8px') }};
            vertical-align: middle;
        }
        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #0f172a;
            text-align: center;
        }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-weight: bold;
            font-size: {{ $isPortrait ? '6.5px' : '7.5px' }};
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-tuntas {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #6ee7b7;
        }
        .badge-rem {
            background-color: #fff1f2;
            color: #be123c;
            border: 1px solid #fda4af;
        }
        .badge-tuntas-rem {
            background-color: #f0fdfa;
            color: #0f766e;
            border: 1px solid #5eead4;
        }
        .badge-idle {
            background-color: #f8fafc;
            color: #94a3b8;
            border: 1px solid #cbd5e1;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 10px;
        }
        .summary-table td {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 4px 6px;
            text-align: center;
            width: 25%;
        }
        .summary-label {
            font-size: {{ $isPortrait ? '7px' : '7.5px' }};
            color: #64748b;
            text-transform: uppercase;
        }
        .summary-val {
            font-size: {{ $isPortrait ? '9px' : '10.5px' }};
            font-weight: bold;
            color: #0f172a;
            margin-top: 1px;
        }
        .sig-table {
            width: 100%;
            margin-top: 8px;
        }
        .sig-table td {
            border: none;
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: {{ $isPortrait ? '8px' : '9px' }};
        }
        .sig-space {
            height: {{ $isPortrait ? '36px' : '42px' }};
        }
        .chart-box {
            border: 1px solid #cbd5e1;
            padding: 6px;
            margin-bottom: 7px;
            background: #ffffff;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: DejaVu Sans Mono, monospace; }
        .uppercase { text-transform: uppercase; }
    </style>
</head>
<body>
@php
    $sheets = [];
    foreach ($reports as $rep) {
        foreach ($reportTypes as $rtype) {
            $sheets[] = ['report' => $rep, 'type' => $rtype];
        }
    }
    $totalSheets = count($sheets);
    $logoSrc = $schoolProfile['app_logo_data_uri'] ?? null;
    $logoDim = $isPortrait ? '52px' : '60px';
@endphp

@foreach ($sheets as $sheetIdx => $sheet)
    @php
        $rep = $sheet['report'];
        $rtype = $sheet['type'];
        $exam = $rep['exam'];
        $qTypes = $rep['question_types'];
        $students = $rep['students'];
        $stats = $rep['stats'];
        $adjStats = $rep['adjusted_stats'];
        $analysis = $rep['analysis_data'];
        $qAnalysis = $analysis['questions_analysis'] ?? [];
        $diffDist = $analysis['difficulty_distribution'] ?? [];
        $isLastSheet = ($sheetIdx === $totalSheets - 1);

        $titleMap = [
            'grade_list' => 'LEMBAR ANALISIS CAPAIAN NILAI ASESMEN PER BENTUK SOAL',
            'adjusted' => 'DAFTAR REKAPITULASI NILAI ASESMEN (NILAI JADI RAPOR)',
            'analysis' => 'LAPORAN ANALISIS BUTIR SOAL & DAYA SERAP ASESMEN',
            'recap' => 'REKAPITULASI KOREKSI NILAI ASLI & REMIDIAL ASESMEN',
        ];
    @endphp

    <div class="@if(!$isLastSheet) page-break @endif">
        {{-- KOP MADRASAH --}}
        <table class="kop-table">
            <tr>
                <td width="{{ $isPortrait ? '64' : '74' }}" align="center">
                    @if ($logoSrc)
                        <img src="{{ $logoSrc }}" style="width: {{ $logoDim }}; height: {{ $logoDim }}; object-fit: contain;" alt="Logo">
                    @else
                        <div style="width: {{ $logoDim }}; height: {{ $logoDim }}; line-height: {{ $logoDim }}; background:#115e59; color:#fff; font-weight:bold; font-size:14px; text-align:center;">MTS</div>
                    @endif
                </td>
                <td align="center">
                    <div class="kop-foundation">{{ $schoolProfile['school_foundation'] }}</div>
                    <div class="kop-school">{{ $schoolProfile['school_name'] }}</div>
                    <div class="kop-sub font-bold">{{ $schoolProfile['school_tagline'] }} &bull; Status: {{ $schoolProfile['school_accreditation'] }}</div>
                    <div class="kop-sub">{{ $schoolProfile['school_address'] }}</div>
                    <div class="kop-sub font-mono">Telp: {{ $schoolProfile['school_phone'] }} &bull; Email: {{ $schoolProfile['school_email'] }}</div>
                </td>
                <td width="{{ $isPortrait ? '64' : '74' }}">&nbsp;</td>
            </tr>
        </table>
        <div class="kop-divider"></div>

        {{-- JUDUL DOKUMEN --}}
        <div class="doc-title-wrap">
            <div class="doc-title">{{ $titleMap[$rtype] ?? 'DOKUMEN KOREKSI ASESMEN' }}</div>
            <div class="doc-subtitle">{{ $exam['exam_type_full'] }} &bull; SEMESTER {{ $exam['semester_label'] }} &bull; TAHUN PELAJARAN {{ $exam['academic_year_label'] }}</div>
        </div>

        {{-- METADATA --}}
        <table class="meta-box">
            <tr>
                <td width="50%">
                    <table class="meta-inner">
                        <tr><td width="95" class="font-bold">Mata Pelajaran</td><td width="8">:</td><td class="font-bold">{{ $exam['subject']['name'] ?? '-' }}</td></tr>
                        <tr><td class="font-bold">Kelas / Rombel</td><td>:</td><td class="font-bold">Kelas {{ $exam['class_room']['name'] ?? '-' }}</td></tr>
                        <tr><td class="font-bold">Guru Pengampu</td><td>:</td><td>{{ $exam['teacher']['full_name'] ?? ($exam['teacher']['name'] ?? '-') }}</td></tr>
                        <tr><td class="font-bold">Nama Paket Ujian</td><td>:</td><td class="font-mono">{{ $exam['title'] ?? '-' }}</td></tr>
                    </table>
                </td>
                <td width="50%">
                    <table class="meta-inner">
                        <tr><td width="110" class="font-bold">Jenis Asesmen</td><td width="8">:</td><td class="font-bold">{{ $exam['exam_type_full'] }}</td></tr>
                        <tr><td class="font-bold">KKM / KKTP</td><td>:</td><td><strong style="background:#ecfdf5; color:#065f46; border:1px solid #6ee7b7; padding:0 5px;">{{ $exam['kkm'] }}</strong></td></tr>
                        @if ($rtype === 'adjusted')
                            <tr><td class="font-bold">Peserta / Rata-rata</td><td>:</td><td class="font-bold">{{ $adjStats['completed_students'] }} Siswa &bull; Rata-rata: {{ $adjStats['adjusted_avg'] }}</td></tr>
                            <tr><td class="font-bold">Ketuntasan Rapor</td><td>:</td><td style="color:#047857; font-weight:bold;">{{ $adjStats['adjusted_passed_count'] }} Tuntas ({{ $adjStats['adjusted_pass_pct'] }}%)</td></tr>
                        @elseif ($rtype === 'analysis')
                            <tr><td class="font-bold">Peserta / Rata-rata</td><td>:</td><td class="font-bold">{{ $analysis['summary']['total_students'] ?? count($students) }} Siswa &bull; Rata-rata: {{ $analysis['summary']['avg_score'] ?? 0 }}</td></tr>
                            <tr><td class="font-bold">Ketuntasan Kelas</td><td>:</td><td style="color:#047857; font-weight:bold;">{{ $analysis['summary']['passed_count'] ?? 0 }} Tuntas ({{ $analysis['summary']['pass_percentage'] ?? 0 }}%) &bull; Rem: {{ $analysis['summary']['remedial_count'] ?? 0 }}</td></tr>
                        @else
                            <tr><td class="font-bold">Bobot Penilaian</td><td>:</td><td>Objektif: <strong>{{ $exam['pg_weight'] }}%</strong> &bull; Uraian: <strong>{{ $exam['essay_weight'] }}%</strong></td></tr>
                            <tr><td class="font-bold">Komposisi Soal</td><td>:</td><td>{{ $exam['total_questions'] }} Butir ({{ collect($qTypes)->map(fn($t) => "{$t['count']} {$t['label']}")->implode(', ') }})</td></tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        {{-- ================= TIPE 1: DAFTAR NILAI (1 KOLOM NILAI AKHIR) ================= --}}
        @if ($rtype === 'grade_list')
            @php $qColCount = max(1, count($qTypes)); @endphp
            <table class="data-table">
                <thead>
                    <tr>
                        <th rowspan="2" width="4%">No</th>
                        <th rowspan="2" width="11%">NISN</th>
                        <th rowspan="2" width="25%" class="text-left">Nama Siswa</th>
                        <th rowspan="2" width="4%">L/P</th>
                        <th colspan="{{ $qColCount }}" style="background-color:#e2e8f0;">Capaian Nilai per Bentuk Soal (Poin / Maks)</th>
                        <th rowspan="2" width="8%" style="background-color:#e2e8f0;">TOTAL NILAI</th>
                        <th rowspan="2" width="9%">Keterangan</th>
                    </tr>
                    <tr>
                        @forelse ($qTypes as $qt)
                            <th style="background-color:#f8fafc;">
                                <div class="uppercase">{{ $qt['label'] }}</div>
                                <div style="font-weight:normal; color:#475569; font-size:{{ $isPortrait ? '6.5px' : '7.5px' }};">({{ $qt['count'] }} Soal &bull; Maks {{ $qt['max_score'] }})</div>
                            </th>
                        @empty
                            <th>-</th>
                        @endforelse
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $sIdx => $st)
                        <tr style="background-color: {{ $sIdx % 2 === 1 ? '#f8fafc' : '#ffffff' }};">
                            <td class="text-center font-bold">{{ $sIdx + 1 }}</td>
                            <td class="text-center font-mono">{{ $st['nisn'] ?? '-' }}</td>
                            <td class="text-left font-bold uppercase">{{ $st['name'] }}</td>
                            <td class="text-center font-bold">{{ $st['gender'] ?? '-' }}</td>
                            @forelse ($qTypes as $qt)
                                @php $ts = $st['type_scores'][$qt['key']] ?? ['earned' => 0, 'percentage' => 0]; @endphp
                                <td class="text-center">
                                    <div class="font-bold">{{ $ts['earned'] }}</div>
                                    <div style="color:#64748b; font-size:{{ $isPortrait ? '6.5px' : '7px' }};">({{ $ts['percentage'] }}%)</div>
                                </td>
                            @empty
                                <td class="text-center">-</td>
                            @endforelse
                            <td class="text-center font-bold" style="background-color:#f1f5f9; font-size:{{ $isPortrait ? '8.5px' : '9.5px' }};">{{ $st['final_grade'] }}</td>
                            <td class="text-center">
                                @if ($st['status'] === 'TUNTAS' || $st['status'] === 'TUNTAS (REM)')
                                    <span class="badge badge-tuntas">TUNTAS</span>
                                @elseif ($st['status'] === 'REMEDIAL')
                                    <span class="badge badge-rem">REMEDIAL</span>
                                @else
                                    <span class="badge badge-idle">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 6 + $qColCount }}" class="text-center" style="padding:14px; color:#64748b;">Tidak ada data siswa pada kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="avoid-break">
                <div class="font-bold uppercase" style="font-size:{{ $isPortrait ? '8px' : '9px' }};">Rekapitulasi Ketuntasan Klasikal:</div>
                <table class="summary-table">
                    <tr>
                        <td><div class="summary-label">Total Siswa Peserta</div><div class="summary-val">{{ $stats['participated'] }} / {{ $stats['total'] }} Siswa</div></td>
                        <td><div class="summary-label">Tuntas Belajar</div><div class="summary-val" style="color:#047857;">{{ $stats['total_passed'] }} Siswa ({{ $stats['pass_percentage'] }}%)</div></td>
                        <td><div class="summary-label">Belum Tuntas (Remedial)</div><div class="summary-val" style="color:#be123c;">{{ $stats['remedial_count'] }} Siswa</div></td>
                        <td><div class="summary-label">Rata-rata / Tertinggi / Terendah</div><div class="summary-val">{{ $stats['avg_score'] }} / {{ $stats['max_score'] }} / {{ $stats['min_score'] }}</div></td>
                    </tr>
                </table>
            </div>

        {{-- ================= TIPE 2: NILAI JADI (RAPOR BEBAS REMEDIAL) ================= --}}
        @elseif ($rtype === 'adjusted')
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th width="13%">NISN</th>
                        <th class="text-left">Nama Lengkap Siswa</th>
                        <th width="5%">L/P</th>
                        <th width="13%" style="background-color:#fffbeb; color:#78350f;">Nilai Akhir (Rapor)</th>
                        <th width="15%">Predikat</th>
                        <th width="13%">Status</th>
                        <th width="18%" class="text-left">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $sIdx => $st)
                        <tr style="background-color: {{ $sIdx % 2 === 1 ? '#f8fafc' : '#ffffff' }};">
                            <td class="text-center font-bold">{{ $sIdx + 1 }}</td>
                            <td class="text-center font-mono">{{ $st['nisn'] ?? '-' }}</td>
                            <td class="text-left font-bold uppercase">{{ $st['name'] }}</td>
                            <td class="text-center">{{ $st['gender'] ?? '-' }}</td>
                            <td class="text-center font-bold" style="background-color:#fffbeb; font-size:{{ $isPortrait ? '9px' : '10px' }};">{{ $st['adjusted_grade'] }}</td>
                            <td class="text-center">
                                @if ($st['adjusted_has_record'])
                                    <strong>{{ $st['adjusted_predicate']['pred'] }}</strong>
                                    <span style="color:#475569;">({{ $st['adjusted_predicate']['label'] }})</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center">
                                @if (!$st['adjusted_has_record'])
                                    <span class="badge badge-idle">BELUM UJIAN</span>
                                @elseif ($st['adjusted_passed'])
                                    <span class="badge badge-tuntas">TUNTAS</span>
                                @else
                                    <span class="badge badge-rem">BELUM TUNTAS</span>
                                @endif
                            </td>
                            <td class="text-left">
                                @if (!$st['adjusted_has_record'])
                                    -
                                @elseif ($st['adjusted_passed'])
                                    <span style="color:#047857; font-weight:bold;">Memenuhi KKM ({{ $exam['kkm'] }})</span>
                                @else
                                    <span style="color:#be123c; font-weight:bold;">Di Bawah KKM ({{ $exam['kkm'] }})</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center" style="padding:14px; color:#64748b;">Tidak ada data siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="avoid-break">
                <div class="font-bold uppercase" style="font-size:{{ $isPortrait ? '8px' : '9px' }};">Rekapitulasi Ketercapaian Hasil Belajar:</div>
                <table class="summary-table">
                    <tr>
                        <td><div class="summary-label">Total Peserta</div><div class="summary-val">{{ $adjStats['total_students'] }} Siswa</div></td>
                        <td><div class="summary-label">Rata-rata Nilai Jadi</div><div class="summary-val" style="color:#115e59;">{{ $adjStats['adjusted_avg'] }}</div></td>
                        <td><div class="summary-label">Siswa Tuntas</div><div class="summary-val" style="color:#047857;">{{ $adjStats['adjusted_passed_count'] }} Siswa ({{ $adjStats['adjusted_pass_pct'] }}%)</div></td>
                        <td><div class="summary-label">Siswa Belum Tuntas</div><div class="summary-val" style="color:{{ $adjStats['adjusted_rem_count'] > 0 ? '#be123c' : '#334155' }};">{{ $adjStats['adjusted_rem_count'] > 0 ? "{$adjStats['adjusted_rem_count']} Siswa" : '0 Siswa (Tidak Ada)' }}</div></td>
                    </tr>
                </table>
            </div>

        {{-- ================= TIPE 3: ANALISIS BUTIR SOAL & GRAFIK ================= --}}
        @elseif ($rtype === 'analysis')
            <div class="chart-box avoid-break">
                <table style="border:none; margin-bottom:4px;">
                    <tr>
                        <td style="border:none; font-weight:bold; text-transform:uppercase; font-size:{{ $isPortrait ? '7.5px' : '8.5px' }};">Visual Grafik Ketercapaian Daya Serap Butir Soal (% Siswa Menjawab Benar):</td>
                        <td style="border:none; text-align:right; font-size:{{ $isPortrait ? '7px' : '8px' }};">
                            <span style="display:inline-block; width:8px; height:8px; background:#10b981;"></span> Mudah (&ge;70%) &nbsp;
                            <span style="display:inline-block; width:8px; height:8px; background:#f59e0b;"></span> Sedang (30-69%) &nbsp;
                            <span style="display:inline-block; width:8px; height:8px; background:#ef4444;"></span> Sukar (&lt;30%)
                        </td>
                    </tr>
                </table>

                @if (count($qAnalysis) > 0)
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            @foreach ($qAnalysis as $qa)
                                @php
                                    $pct = (int) ($qa['difficulty_pct'] ?? 0);
                                    $barColor = ($qa['difficulty_category'] === 'Mudah') ? '#10b981' : (($qa['difficulty_category'] === 'Sedang') ? '#f59e0b' : '#ef4444');
                                    $barH = max(3, (int) round($pct * 0.78));
                                @endphp
                                <td valign="bottom" align="center" style="border:none; height:92px; vertical-align:bottom; padding:0 1px;">
                                    <div style="font-size:{{ count($qAnalysis) > 35 ? '5.2px' : '6.2px' }}; font-weight:bold; color:#334155; margin-bottom:1px;">{{ $pct }}%</div>
                                    <div style="height:{{ $barH }}px; width:100%; background-color:{{ $barColor }};"></div>
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach ($qAnalysis as $qa)
                                <td align="center" style="border-top:1.5px solid #1e293b; border-left:none; border-right:none; border-bottom:none; padding-top:2px; font-size:{{ count($qAnalysis) > 35 ? '5.5px' : '6.5px' }}; font-weight:bold;">
                                    <div>#{{ $qa['question_number'] }}</div>
                                    <div style="color:#115e59; font-family:DejaVu Sans Mono, monospace; font-size:{{ count($qAnalysis) > 35 ? '5px' : '6px' }};">{{ $qa['chart_key'] }}</div>
                                </td>
                            @endforeach
                        </tr>
                    </table>
                @else
                    <div class="text-center" style="padding:14px; color:#64748b;">Belum ada data jawaban siswa untuk grafik analisis.</div>
                @endif
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th width="11%">Bentuk Soal</th>
                        <th width="10%">Kunci</th>
                        <th width="6%">Benar</th>
                        <th width="6%">Salah</th>
                        <th width="8%">Daya Serap</th>
                        <th width="7%">Indeks (P)</th>
                        <th width="11%">Kesukaran</th>
                        <th width="7%">Pembeda (D)</th>
                        <th width="13%">Kat. Pembeda</th>
                        <th class="text-left">Rekomendasi Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($qAnalysis as $qa)
                        <tr>
                            <td class="text-center font-bold">{{ $qa['question_number'] }}</td>
                            <td class="text-center">{{ $qa['question_type_label'] }}</td>
                            <td class="text-center font-mono font-bold" style="color:#115e59;">{{ $qa['table_key'] }}</td>
                            <td class="text-center font-bold" style="color:#047857;">{{ $qa['correct_count'] }}</td>
                            <td class="text-center font-bold" style="color:#be123c;">{{ $qa['wrong_count'] }}</td>
                            <td class="text-center font-bold">{{ $qa['difficulty_pct'] }}%</td>
                            <td class="text-center font-mono">{{ $qa['difficulty_index'] }}</td>
                            <td class="text-center font-bold" style="color:{{ $qa['difficulty_category'] === 'Mudah' ? '#047857' : ($qa['difficulty_category'] === 'Sedang' ? '#b45309' : '#be123c') }};">{{ $qa['difficulty_category'] }}</td>
                            <td class="text-center font-mono">{{ $qa['discrimination_index'] }}</td>
                            <td class="text-center">{{ $qa['discrimination_category'] }}</td>
                            <td class="text-left font-bold">
                                @if ($qa['difficulty_index'] < 0.30)
                                    <span style="color:#be123c;">Prioritas Remedial</span>
                                @elseif ($qa['discrimination_index'] < 0.20)
                                    <span style="color:#b45309;">Perlu Revisi Butir</span>
                                @else
                                    <span style="color:#047857;">Diterima Baik</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center" style="padding:14px; color:#64748b;">Belum ada data analisis butir soal.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="avoid-break">
                <div class="font-bold uppercase" style="font-size:{{ $isPortrait ? '8px' : '9px' }};">Kesimpulan Komposisi &amp; Evaluasi Guru:</div>
                <table class="summary-table">
                    <tr>
                        <td style="width:33.3%;"><div class="summary-label">Kategori Mudah</div><div class="summary-val" style="color:#047857;">{{ $diffDist['mudah'] ?? 0 }} Butir ({{ $diffDist['mudah_pct'] ?? 0 }}%)</div></td>
                        <td style="width:33.3%;"><div class="summary-label">Kategori Sedang</div><div class="summary-val" style="color:#b45309;">{{ $diffDist['sedang'] ?? 0 }} Butir ({{ $diffDist['sedang_pct'] ?? 0 }}%)</div></td>
                        <td style="width:33.4%;"><div class="summary-label">Kategori Sukar</div><div class="summary-val" style="color:#be123c;">{{ $diffDist['sukar'] ?? 0 }} Butir ({{ $diffDist['sukar_pct'] ?? 0 }}%)</div></td>
                    </tr>
                </table>
                @if (!empty($diffDist['hard_questions']))
                    <div style="font-size:{{ $isPortrait ? '7.5px' : '8.5px' }}; color:#9f1239; margin-bottom:6px;">
                        * Catatan: Butir soal nomor <strong>{{ collect($diffDist['hard_questions'])->map(fn($n) => "#{$n}")->implode(', ') }}</strong> memiliki tingkat kesalahan tinggi (&gt; 70% salah). Diperlukan pendalaman konsep pada remedial klasikal.
                    </div>
                @endif
            </div>

        {{-- ================= TIPE 4: NILAI ASLI & REMIDIAL ================= --}}
        @else
            @php $qColCount = max(1, count($qTypes)); @endphp
            <table class="data-table">
                <thead>
                    <tr>
                        <th rowspan="2" width="4%">No</th>
                        <th rowspan="2" width="10%">NISN</th>
                        <th rowspan="2" width="22%" class="text-left">Nama Siswa</th>
                        <th rowspan="2" width="4%">L/P</th>
                        <th colspan="{{ $qColCount }}" style="background-color:#e2e8f0;">Capaian per Bentuk Soal</th>
                        <th rowspan="2" width="7%">Nilai Asli</th>
                        <th rowspan="2" width="7%">Remedial</th>
                        <th rowspan="2" width="7%" style="background-color:#e2e8f0;">Nilai Akhir</th>
                        <th rowspan="2" width="10%">Keterangan</th>
                    </tr>
                    <tr>
                        @forelse ($qTypes as $qt)
                            <th style="background-color:#f8fafc;">{{ $qt['label'] }}<br><span style="font-weight:normal; color:#475569;">({{ $qt['count'] }} &bull; {{ $qt['max_score'] }})</span></th>
                        @empty
                            <th>-</th>
                        @endforelse
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $sIdx => $st)
                        <tr style="background-color: {{ $sIdx % 2 === 1 ? '#f8fafc' : '#ffffff' }};">
                            <td class="text-center font-bold">{{ $sIdx + 1 }}</td>
                            <td class="text-center font-mono">{{ $st['nisn'] ?? '-' }}</td>
                            <td class="text-left font-bold uppercase">{{ $st['name'] }}</td>
                            <td class="text-center">{{ $st['gender'] ?? '-' }}</td>
                            @forelse ($qTypes as $qt)
                                @php $ts = $st['type_scores'][$qt['key']] ?? ['earned' => 0, 'percentage' => 0]; @endphp
                                <td class="text-center"><strong>{{ $ts['earned'] }}</strong> ({{ $ts['percentage'] }}%)</td>
                            @empty
                                <td class="text-center">-</td>
                            @endforelse
                            <td class="text-center font-bold" style="color:{{ ($st['total_score'] !== null && $st['total_score'] < $exam['kkm']) ? '#be123c' : '#0f172a' }};">
                                {{ $st['has_submitted'] || $st['total_score'] !== null ? ($st['total_score'] ?? 0) : '-' }}
                            </td>
                            <td class="text-center font-bold" style="color:#0f766e;">
                                {{ ($st['remedial_score'] !== null && $st['remedial_score'] !== '') ? $st['remedial_score'] : '-' }}
                            </td>
                            <td class="text-center font-bold" style="background-color:#f1f5f9;">{{ $st['final_grade'] }}</td>
                            <td class="text-center">
                                @if ($st['status'] === 'TUNTAS')
                                    <span class="badge badge-tuntas">TUNTAS</span>
                                @elseif ($st['status'] === 'TUNTAS (REM)')
                                    <span class="badge badge-tuntas-rem">TUNTAS (REM)</span>
                                @elseif ($st['status'] === 'REMEDIAL')
                                    <span class="badge badge-rem">REMEDIAL</span>
                                @else
                                    <span class="badge badge-idle">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 8 + $qColCount }}" class="text-center" style="padding:14px; color:#64748b;">Tidak ada data siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="avoid-break">
                <div class="font-bold uppercase" style="font-size:{{ $isPortrait ? '8px' : '9px' }};">Rekapitulasi Ketuntasan Klasikal (Nilai Asli &amp; Remedial):</div>
                <table class="summary-table">
                    <tr>
                        <td><div class="summary-label">Total Peserta</div><div class="summary-val">{{ $stats['participated'] }} / {{ $stats['total'] }} Siswa</div></td>
                        <td><div class="summary-label">Tuntas (Murni / Rem)</div><div class="summary-val" style="color:#047857;">{{ $stats['total_passed'] }} Siswa ({{ $stats['pass_percentage'] }}%)</div></td>
                        <td><div class="summary-label">Perlu Remedial</div><div class="summary-val" style="color:#be123c;">{{ $stats['remedial_count'] }} Siswa</div></td>
                        <td><div class="summary-label">Rata-rata / Max / Min</div><div class="summary-val">{{ $stats['avg_score'] }} / {{ $stats['max_score'] }} / {{ $stats['min_score'] }}</div></td>
                    </tr>
                </table>
            </div>
        @endif

        {{-- BLOK TANDA TANGAN RESMI --}}
        <table class="sig-table avoid-break">
            <tr>
                <td>
                    <div style="color:#ffffff;">Ciomas, {{ $printedDate }}</div>
                    <div class="font-bold">Mengetahui,</div>
                    <div>Kepala MTs Al - Hasanah</div>
                    <div class="sig-space">&nbsp;</div>
                    <div class="font-bold" style="text-decoration:underline;">{{ $schoolProfile['principal_name'] }}</div>
                </td>
                <td>
                    <div>Ciomas, {{ $printedDate }}</div>
                    <div class="font-bold">Guru Pengampu,</div>
                    <div>Mata Pelajaran {{ $exam['subject']['name'] ?? '' }}</div>
                    <div class="sig-space">&nbsp;</div>
                    <div class="font-bold" style="text-decoration:underline;">{{ $exam['teacher']['full_name'] ?? ($exam['teacher']['name'] ?? 'Guru Mata Pelajaran') }}</div>
                </td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
