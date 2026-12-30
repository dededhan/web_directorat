<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary Report - {{ $katsinov->title }}</title>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            font-size: 10.5pt;
            line-height: 1.4;
            color: #333;
            background: white;
        }

        /* Print Control Buttons (screen only) */
        .print-controls {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            display: flex;
            gap: 10px;
        }

        .print-controls button {
            padding: 10px 20px;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .print-controls .btn-print {
            background: #0d6efd;
        }

        .print-controls .btn-close {
            background: #6c757d;
        }
        
        .container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 15mm;
        }
        
        /* Header */
        .header {
            text-align: center;
            margin-bottom: 16px;
            border-bottom: 3px solid #277177;
            padding-bottom: 12px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        
        .header h1 {
            font-size: 19pt;
            color: #277177;
            margin-bottom: 4px;
        }
        
        .header h2 {
            font-size: 13pt;
            color: #555;
            font-weight: normal;
        }
        
        /* Innovation Details */
        .innovation-details {
            background: #f8f9fa;
            border: 1.5px solid #277177;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 16px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        
        .innovation-details h3 {
            color: #277177;
            margin-bottom: 10px;
            font-size: 12.5pt;
            padding-bottom: 5px;
            border-bottom: 1px solid #d1e3e5;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 20px;
        }
        
        .info-item {
            margin-bottom: 6px;
            font-size: 9.5pt;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        
        .info-item strong {
            color: #277177;
            display: block;
            margin-bottom: 1px;
            font-size: 9pt;
        }
        
        /* Overall Score */
        .overall-score {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border: 2px solid #2196F3;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .overall-score h3 {
            font-size: 12pt;
            color: #555;
            margin-bottom: 10px;
        }
        
        .score-display {
            font-size: 36pt;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .score-display.excellent {
            color: #4caf50;
        }
        
        .score-display.good {
            color: #ff9800;
        }
        
        .score-display.poor {
            color: #f44336;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 11pt;
        }
        
        .status-badge.excellent {
            background: #4caf50;
            color: white;
        }
        
        .status-badge.good {
            background: #ff9800;
            color: white;
        }
        
        .status-badge.poor {
            background: #f44336;
            color: white;
        }
        
        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            table-layout: fixed;
            break-inside: auto;
            page-break-inside: auto;
        }

        thead {
            display: table-header-group;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        
        table th {
            background: #277177;
            color: white;
            padding: 8px 10px;
            text-align: left;
            font-size: 9.5pt;
            vertical-align: top;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        
        table td {
            padding: 7px 10px;
            border-bottom: 1px solid #ddd;
            font-size: 9.5pt;
            vertical-align: top;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        
        table tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        /* Indicator Section */
        .indicator-section {
            margin-bottom: 20px;
        }
        
        .indicator-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 11px 15px;
            border-radius: 8px 8px 0 0;
            font-size: 11.5pt;
            font-weight: bold;
            break-inside: avoid;
            page-break-inside: avoid;
            break-after: avoid;
            page-break-after: avoid;
        }
        
        .indicator-body {
            border: 1.5px solid #667eea;
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 14px;
            -webkit-box-decoration-break: clone;
            box-decoration-break: clone;
        }
        
        /* Aspect Cards */
        .aspect-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 12px;
            align-items: start;
        }
        
        .aspect-card {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 10px;
            break-inside: avoid;
            page-break-inside: avoid;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        
        .aspect-card-header {
            border-left: 4px solid;
            padding-left: 10px;
            margin-bottom: 8px;
        }
        
        .aspect-card-header h4 {
            font-size: 11pt;
            margin-bottom: 3px;
        }
        
        .aspect-card-header .score {
            font-weight: bold;
            font-size: 10pt;
        }
        
        .question-list {
            list-style: none;
            margin-top: 8px;
        }
        
        .question-item {
            margin-bottom: 6px;
            font-size: 9pt;
        }
        
        .progress-bar {
            height: 6px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
            margin: 3px 0;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 3px;
        }
        
        /* Colors */
        .text-success { color: #4caf50; }
        .text-warning { color: #ff9800; }
        .text-danger { color: #f44336; }
        
        .bg-success { background: #4caf50; }
        .bg-warning { background: #ff9800; }
        .bg-danger { background: #f44336; }
        
        /* Chart Container */
        .chart-container {
            position: relative;
            margin: 10px auto;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .chart-container canvas {
            max-width: 100% !important;
        }
        
        .chart-wrapper {
            background: white;
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #ddd;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        
        .chart-title {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            color: #277177;
            margin-bottom: 6px;
        }

        .page-break {
            height: 0;
            margin: 0;
            padding: 0;
        }
        
        /* Print Styles */
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        @media print {
            html, body {
                margin: 0;
                padding: 0;
                background: white;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .container {
                max-width: 100%;
                width: 100%;
                padding: 0;
                margin: 0;
            }
            
            .page-break {
                page-break-before: always;
                break-before: page;
            }
            
            .no-print,
            .print-controls {
                display: none !important;
                visibility: hidden !important;
            }

            .innovation-details,
            .capaian-section,
            .capaian-card,
            .aspect-card,
            .chart-wrapper,
            .chart-container,
            .footer,
            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .supporting-page-title,
            .supporting-header,
            .supporting-subtitle,
            .indicator-header,
            h2, h3, h4 {
                break-after: avoid;
                page-break-after: avoid;
            }

            .supporting-section,
            .indicator-section {
                break-inside: auto;
                page-break-inside: auto;
            }
        }
        
        /* Capaian Form KATSINOV */
        .capaian-section {
            background: #fff;
            border: 1.5px solid #d6dde0;
            border-radius: 8px;
            padding: 13px 15px;
            margin-bottom: 16px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .capaian-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .capaian-header h3 {
            color: #1f2937;
            font-size: 12pt;
            margin-bottom: 2px;
        }

        .capaian-subtitle {
            color: #6b7280;
            font-size: 8.5pt;
        }

        .capaian-pills {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .capaian-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 7.5pt;
            font-weight: bold;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .capaian-pill.blue { background: #dbeafe; color: #1e40af; }
        .capaian-pill.green { background: #dcfce7; color: #166534; }
        .capaian-pill.red { background: #fee2e2; color: #991b1b; }

        .capaian-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .capaian-card {
            border: 1px solid #d6dde0;
            border-radius: 6px;
            padding: 9px 10px;
            break-inside: avoid;
            page-break-inside: avoid;
            overflow: hidden;
        }

        .capaian-card.passed { background: #f0fdf4; border-color: #bbf7d0; }
        .capaian-card.failed { background: #fef2f2; border-color: #fecaca; }

        .capaian-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
            margin-bottom: 5px;
            font-size: 8.5pt;
            font-weight: bold;
        }

        .capaian-score-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 4px;
            margin-bottom: 5px;
        }

        .capaian-percent {
            font-size: 15pt;
            font-weight: bold;
        }

        .capaian-percent.passed { color: #15803d; }
        .capaian-percent.failed { color: #b91c1c; }

        .capaian-min {
            font-size: 7.8pt;
            color: #6b7280;
            white-space: nowrap;
        }

        .capaian-bar {
            width: 100%;
            height: 6px;
            background: #e5e7eb;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 6px;
        }

        .capaian-bar-fill {
            height: 100%;
            border-radius: 999px;
        }

        .capaian-bar-fill.passed { background: #22c55e; }
        .capaian-bar-fill.failed { background: #ef4444; }

        .capaian-meta {
            display: flex;
            justify-content: space-between;
            gap: 4px;
            font-size: 7.8pt;
            color: #4b5563;
        }

        /* Supporting Forms */
        .supporting-page-title {
            color: #277177;
            text-align: center;
            font-size: 14pt;
            margin-bottom: 14px;
            padding-bottom: 7px;
            border-bottom: 2px solid #277177;
            break-after: avoid;
            page-break-after: avoid;
        }

        .supporting-section {
            margin-bottom: 18px;
        }

        .supporting-header {
            background: #277177;
            color: white;
            padding: 9px 14px;
            border-radius: 6px 6px 0 0;
            font-size: 11.5pt;
            font-weight: bold;
            break-inside: avoid;
            page-break-inside: avoid;
            break-after: avoid;
            page-break-after: avoid;
        }

        .supporting-body {
            border: 1.5px solid #277177;
            border-top: none;
            border-radius: 0 0 6px 6px;
            padding: 12px 14px;
            -webkit-box-decoration-break: clone;
            box-decoration-break: clone;
        }

        .supporting-subtitle {
            font-size: 10pt;
            font-weight: bold;
            color: #277177;
            margin: 12px 0 6px;
            padding-bottom: 3px;
            border-bottom: 1px solid #d1e3e5;
            break-inside: avoid;
            page-break-inside: avoid;
            break-after: avoid;
            page-break-after: avoid;
        }

        .supporting-subtitle:first-child {
            margin-top: 0;
        }

        .supporting-body table {
            border: 1px solid #d6dde0;
            margin-bottom: 10px;
            table-layout: fixed;
        }

        .supporting-body table:last-child {
            margin-bottom: 0;
        }

        .supporting-body table th,
        .supporting-body table td {
            border: 1px solid #d6dde0;
            padding: 6px 8px;
            font-size: 9pt;
            vertical-align: top;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .supporting-body table thead th {
            background: #277177;
            color: white;
            font-weight: bold;
        }

        .kv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: fixed;
        }

        .supporting-body .kv-table th,
        .supporting-body .kv-table td,
        .kv-table th,
        .kv-table td {
            border: 1px solid #d6dde0;
            padding: 6px 10px;
            font-size: 9pt;
            vertical-align: top;
            text-align: left;
            background: #fff;
            color: #333;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .supporting-body .kv-table th,
        .kv-table th {
            width: 28%;
            background: #f2f7f8;
            color: #1f4f53;
            font-weight: bold;
        }

        .supporting-body .kv-table td,
        .kv-table td {
            width: 72%;
        }

        .pre-line {
            white-space: pre-line;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        /* Footer */
        .footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 12px;
            border-top: 2px solid #277177;
            font-size: 8.5pt;
            color: #666;
            break-inside: avoid;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    {{-- Print Control Buttons - Hidden when printing --}}
    <div class="print-controls no-print">
        <button type="button" class="btn-print" onclick="window.print()">
            <span style="margin-right: 5px;">🖨️</span> Print / Download PDF
        </button>
        <button type="button" class="btn-close" onclick="window.close()">
            <span style="margin-right: 5px;">✖️</span> Close
        </button>
    </div>
    
    <div class="container">
        {{-- Header --}}
        <div class="header">
            <h1>LAPORAN SUMMARY PENILAIAN KATSINOV</h1>
            <h2>Universitas Negeri Jakarta</h2>
        </div>
        
        {{-- Informasi Detail (from Form Main) --}}
        <div class="innovation-details">
            <h3>Informasi Detail</h3>
            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <strong>Judul Inovasi:</strong>
                        {{ $katsinov->title ?: '-' }}
                    </div>
                    <div class="info-item">
                        <strong>Fokus Area:</strong>
                        {{ $katsinov->focus_area ?: '-' }}
                    </div>
                    <div class="info-item">
                        <strong>Nama Proyek:</strong>
                        {{ $katsinov->project_name ?: '-' }}
                    </div>
                    <div class="info-item">
                        <strong>Institusi:</strong>
                        {{ $katsinov->institution ?: 'Universitas Negeri Jakarta' }}
                    </div>
                </div>
                <div>
                    <div class="info-item">
                        <strong>Alamat:</strong>
                        {{ $katsinov->address ?: '-' }}
                    </div>
                    <div class="info-item">
                        <strong>Kontak:</strong>
                        {{ $katsinov->contact ?: '-' }}
                    </div>
                    <div class="info-item">
                        <strong>Tanggal Penilaian:</strong>
                        {{ $katsinov->assessment_date ? $katsinov->assessment_date->format('d M Y') : '-' }}
                    </div>
                    <div class="info-item">
                        <strong>Status:</strong>
                        {{ ucfirst($katsinov->status) }}
                    </div>
                    @if($katsinov->reviewer)
                    <div class="info-item">
                        <strong>Reviewer:</strong>
                        {{ $katsinov->reviewer->name }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
        
        {{-- Capaian Form KATSINOV (after Informasi Detail) --}}
        <div class="capaian-section">
            <div class="capaian-header">
                <div>
                    <h3>Capaian Form KATSINOV</h3>
                    <div class="capaian-subtitle">Persentase capaian dari KATSINOV 1 hingga indikator terakhir yang diisi.</div>
                </div>
                @if(($maxFilledIndicator ?? 0) > 0)
                    <div class="capaian-pills">
                        <span class="capaian-pill blue">Diisi s.d. KATSINOV {{ $maxFilledIndicator }}</span>
                        <span class="capaian-pill {{ ($highestPassedIndicator ?? 0) > 0 ? 'green' : 'red' }}">
                            {{ ($highestPassedIndicator ?? 0) > 0 ? 'Tercapai s.d. KATSINOV ' . $highestPassedIndicator : 'Belum ada indikator tercapai' }}
                        </span>
                    </div>
                @endif
            </div>

            @if(!empty($indicatorResults) && count($indicatorResults) > 0)
                <div class="capaian-grid">
                    @foreach($indicatorResults as $item)
                        @php
                            $barWidth = min(100, max(0, $item['percentage']));
                            $stateClass = $item['passed'] ? 'passed' : 'failed';
                            $pillClass = $item['passed'] ? 'green' : 'red';
                        @endphp
                        <div class="capaian-card {{ $stateClass }}">
                            <div class="capaian-card-top">
                                <span>KATSINOV {{ $item['indicator'] }}</span>
                                <span class="capaian-pill {{ $pillClass }}">
                                    @if(!$item['filled'])
                                        Belum diisi
                                    @elseif($item['passed'])
                                        Tercapai
                                    @else
                                        Belum Tercapai
                                    @endif
                                </span>
                            </div>
                            <div class="capaian-score-row">
                                <span class="capaian-percent {{ $stateClass }}">{{ number_format($item['percentage'], 1) }}%</span>
                                <span class="capaian-min">Min. {{ number_format($item['threshold'], 1) }}%</span>
                            </div>
                            <div class="capaian-bar">
                                <div class="capaian-bar-fill {{ $stateClass }}" style="width: {{ $barWidth }}%;"></div>
                            </div>
                            <div class="capaian-meta">
                                <span>Skor: {{ $item['total_score'] }} / {{ $item['max_score'] }}</span>
                                <span>Terjawab: {{ $item['answered_count'] }} / {{ $item['total_rows'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p style="font-size: 9.5pt; color: #6b7280;">Belum ada penilaian KATSINOV yang diisi.</p>
            @endif
        </div>

        {{-- Form Judul Inovasi (after Informasi Detail) --}}
        @if(!empty($inovasi))
        <div class="supporting-section">
            <div class="supporting-header">Form Judul Inovasi</div>
            <div class="supporting-body">
                <table class="kv-table">
                    <tr>
                        <th>Judul Inovasi</th>
                        <td>{{ trim($inovasi->title ?? '') ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Ringkasan</th>
                        <td class="pre-line">{{ trim($inovasi->introduction ?? '') ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Produk Teknologi</th>
                        <td class="pre-line">{{ trim($inovasi->tech_product ?? '') ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Keunggulan</th>
                        <td class="pre-line">{{ trim($inovasi->supremacy ?? '') ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Status Paten/HKI</th>
                        <td class="pre-line">{{ trim($inovasi->patent ?? '') ?: '-' }}</td>
                    </tr>
                    @if(filled($inovasi->tech_preparation))
                    <tr>
                        <th>Kesiapan Teknologi (TRL)</th>
                        <td class="pre-line">{{ trim($inovasi->tech_preparation) }}</td>
                    </tr>
                    @endif
                    @if(filled($inovasi->market_preparation))
                    <tr>
                        <th>Kesiapan Pasar (MRL)</th>
                        <td class="pre-line">{{ trim($inovasi->market_preparation) }}</td>
                    </tr>
                    @endif
                </table>

                <div class="supporting-subtitle">Kontak Person</div>
                <table class="kv-table">
                    <tr>
                        <th>Nama Lengkap</th>
                        <td>{{ $inovasi->name ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td>{{ $inovasi->email ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>No HP</th>
                        <td>{{ $inovasi->mobile ?: '-' }}</td>
                    </tr>
                </table>
            </div>
        </div>
        @endif

        {{-- Overall Score --}}
        @php
            $avgScore = $overallAverage;
            $statusClass = $avgScore >= 80 ? 'excellent' : ($avgScore >= 60 ? 'good' : 'poor');
            $statusText = $avgScore >= 80 ? 'LAYAK UNTUK DIKEMBANGKAN' : ($avgScore >= 60 ? 'CUKUP LAYAK - PERLU PERBAIKAN' : 'TIDAK LAYAK - PERLU REVISI BESAR');
        @endphp
        
        
        
        {{-- Overall Aspect Charts --}}
        <div class="page-break"></div>
        
        <h3 style="color: #277177; margin-bottom: 12px; text-align: center;">Visualisasi Skor Aspek</h3>
        
        {{-- Bar Chart --}}
        <div class="chart-wrapper" style="margin-bottom: 14px;">
            <div class="chart-title">Skor Keseluruhan Per Aspek (Bar Chart)</div>
            <div class="chart-container" style="height: 290px;">
                <canvas id="overallBarChart"></canvas>
            </div>
        </div>
        
        {{-- Radar Chart --}}
        <div class="chart-wrapper" style="margin-bottom: 16px;">
            <div class="chart-title">Skor Keseluruhan Per Aspek (Radar Chart)</div>
            <div class="chart-container" style="height: 290px;">
                <canvas id="overallRadarChart"></canvas>
            </div>
        </div>
        
        {{-- Overall Aspect Scores --}}
        <h3 style="color: #277177; margin-bottom: 10px;">Skor Per Aspek (Keseluruhan)</h3>
        <table>
            <thead>
                <tr>
                    <th style="width: 60%;">Aspek</th>
                    <th style="width: 20%; text-align: center;">Skor</th>
                    <th style="width: 20%; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $aspectNames = [
                        'technology' => ['label' => 'Technology (T)', 'icon' => '⚙️'],
                        'market' => ['label' => 'Market (M)', 'icon' => '📊'],
                        'organization' => ['label' => 'Organization (O)', 'icon' => '🏢'],
                        'manufacturing' => ['label' => 'Manufacturing (Mf)', 'icon' => '🏭'],
                        'partnership' => ['label' => 'Partnership (P)', 'icon' => '🤝'],
                        'investment' => ['label' => 'Investment (I)', 'icon' => '💰'],
                        'risk' => ['label' => 'Risk (R)', 'icon' => '⚠️'],
                    ];
                @endphp
                @foreach($aspectNames as $key => $info)
                    @php
                        $score = $overallAspectScores[$key] ?? 0;
                        $statusClass = $score >= 80 ? 'text-success' : ($score >= 60 ? 'text-warning' : 'text-danger');
                        $statusText = $score >= 80 ? 'Ready' : ($score >= 60 ? 'Developing' : 'Needs Review');
                    @endphp
                    <tr>
                        <td>{{ $info['icon'] }} <strong>{{ $info['label'] }}</strong></td>
                        <td style="text-align: center;"><strong class="{{ $statusClass }}">{{ number_format($score, 1) }}%</strong></td>
                        <td style="text-align: center;">{{ $statusText }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        
        {{-- Page Break --}}
        <div class="page-break"></div>
        
        {{-- Detailed Indicators --}}
        @php
            $indicatorTitles = [
                1 => 'Basic Research & Technology Development',
                2 => 'Technology Demonstration',
                3 => 'Technology Refinement & Implementation',
                4 => 'Market Introduction & Commercialization',
                5 => 'Market Expansion & Support',
                6 => 'Sustainable Market & Future Planning',
            ];
        @endphp
        
        @foreach($indicatorScores as $index => $data)
            <div class="indicator-section">
                <div class="indicator-header">
                    KATSINOV {{ $index }}: {{ $indicatorTitles[$index] }}
                </div>
                <div class="indicator-body">
                    {{-- Charts Row: Spider Chart + Bar Chart --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                        <div class="chart-wrapper">
                            <div class="chart-title">Spider Chart - KATSINOV {{ $index }}</div>
                            <div class="chart-container" style="height: 270px;">
                                <canvas id="indicator{{ $index }}SpiderChart"></canvas>
                            </div>
                        </div>
                        <div class="chart-wrapper">
                            <div class="chart-title">Bar Chart - KATSINOV {{ $index }}</div>
                            <div class="chart-container" style="height: 270px;">
                                <canvas id="indicator{{ $index }}BarChart"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Aspect Summary Table --}}
                    <h4 style="margin-bottom: 10px;">Ringkasan Aspek</h4>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 60%;">Aspek</th>
                                <th style="width: 20%; text-align: center;">Skor</th>
                                <th style="width: 20%; text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($aspectNames as $key => $info)
                                @php
                                    $score = $indicatorAspectScores[$index][$key] ?? 0;
                                    $statusClass = $score >= 80 ? 'text-success' : ($score >= 60 ? 'text-warning' : 'text-danger');
                                    $statusText = $score >= 80 ? 'Ready' : ($score >= 60 ? 'Developing' : 'Needs Review');
                                @endphp
                                <tr>
                                    <td>{{ $info['icon'] }} <strong>{{ $info['label'] }}</strong></td>
                                    <td style="text-align: center;"><strong class="{{ $statusClass }}">{{ number_format($score, 1) }}%</strong></td>
                                    <td style="text-align: center;">{{ $statusText }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    
                    {{-- Detailed Aspects with Questions --}}
                    <h4 style="margin-top: 15px; margin-bottom: 10px;">Detail Per Aspek</h4>
                    <div class="aspect-grid">
                        @foreach($aspectNames as $aspectKey => $aspectInfo)
                            @php
                                $aspectQuestions = $questionScores[$index][$aspectKey] ?? [];
                                if (empty($aspectQuestions)) continue;
                                
                                $aspectScore = $indicatorAspectScores[$index][$aspectKey] ?? 0;
                                $statusClass = $aspectScore >= 80 ? 'text-success' : ($aspectScore >= 60 ? 'text-warning' : 'text-danger');
                                $borderColor = $aspectScore >= 80 ? '#4caf50' : ($aspectScore >= 60 ? '#ff9800' : '#f44336');
                            @endphp
                            
                            <div class="aspect-card">
                                <div class="aspect-card-header" style="border-color: {{ $borderColor }};">
                                    <h4>{{ $aspectInfo['icon'] }} {{ $aspectInfo['label'] }}</h4>
                                    <div class="score {{ $statusClass }}">
                                        Overall: {{ number_format($aspectScore, 1) }}% 
                                        ({{ $aspectScore >= 80 ? 'Ready' : ($aspectScore >= 60 ? 'Developing' : 'Needs Review') }})
                                    </div>
                                </div>
                                
                                {{-- Mini Line Chart for Questions --}}
                                <div class="chart-container" style="height: 120px; margin: 10px 0;">
                                    <canvas id="chart_{{ $index }}_{{ $aspectKey }}"></canvas>
                                </div>
                                
                                <ul class="question-list">
                                    @foreach($aspectQuestions as $qIndex => $questionScore)
                                        @php
                                            $scorePercent = $questionScore * 20;
                                            $barClass = $scorePercent >= 80 ? 'bg-success' : ($scorePercent >= 60 ? 'bg-warning' : 'bg-danger');
                                            $questionText = $questionTexts[$index][$aspectKey][$qIndex] ?? 'Pertanyaan ' . ($qIndex + 1);
                                        @endphp
                                        <li class="question-item" style="margin-bottom: 10px;">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px;">
                                                <span><strong>Q{{ $qIndex + 1 }}</strong></span>
                                                <span><strong>{{ $questionScore }}/5 ({{ $scorePercent }}%)</strong></span>
                                            </div>
                                            <div style="margin-bottom: 3px; font-size: 9pt; color: #444;">
                                                {{ $questionText }}
                                            </div>
                                            <div class="progress-bar">
                                                <div class="progress-fill {{ $barClass }}" style="width: {{ $scorePercent }}%;"></div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            
            @if(!$loop->last)
                <div class="page-break"></div>
            @endif
        @endforeach
        
        {{-- Form Pendukung Lainnya --}}
        @if(!empty($informasi) || (isset($lampiran) && $lampiran->count() > 0))
            <div class="page-break"></div>
            <h2 class="supporting-page-title">
                LAMPIRAN FORM PENDUKUNG
            </h2>

            {{-- Form Informasi Dasar --}}
            @if(!empty($informasi))
            <div class="supporting-section">
                <div class="supporting-header">1. Form Informasi Dasar</div>
                <div class="supporting-body">
                    <div class="supporting-subtitle">a) Informasi Inovator</div>
                    <table class="kv-table">
                        <tr>
                            <th>Nama Penanggungjawab</th>
                            <td>{{ $informasi->pic ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Institusi</th>
                            <td>{{ $informasi->institution ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Alamat Kontak</th>
                            <td class="pre-line">{{ $informasi->address ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Phone</th>
                            <td>{{ $informasi->phone ?: '-' }}</td>
                        </tr>
                    </table>

                    @if(!empty($informasi_team) && count($informasi_team) > 0)
                    <div class="supporting-subtitle">b) Anggota Tim</div>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 7%;">No</th>
                                <th style="width: 47%;">Nama</th>
                                <th style="width: 46%;">Keahlian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($informasi_team as $idx => $member)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $member['name'] ?? '-' }}</td>
                                <td>{{ $member['skill'] ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif

                    <div class="supporting-subtitle">c) Informasi Tentang Inovasi Yang Dilaksanakan</div>
                    <table class="kv-table">
                        <tr>
                            <th>Judul Inovasi</th>
                            <td>{{ $informasi->innovation_title ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Nama Program</th>
                            <td>{{ $informasi->innovation_name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Jenis Inovasi</th>
                            <td>{{ $informasi->innovation_type ? ucfirst($informasi->innovation_type) : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Bidang Inovasi</th>
                            <td>{{ $informasi->innovation_field ? ucfirst($informasi->innovation_field) : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Aplikasi dan Manfaat Inovasi</th>
                            <td class="pre-line">{{ $informasi->innovation_application ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Lama Program</th>
                            <td>{{ filled($informasi->innovation_duration) ? $informasi->innovation_duration . ' tahun' : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Tahun Berjalan ke-</th>
                            <td>{{ $informasi->innovation_year ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Ringkasan Inovasi</th>
                            <td class="pre-line">{{ $informasi->innovation_summary ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Kebaruan Inovasi</th>
                            <td class="pre-line">{{ $informasi->innovation_novelty ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Keunggulan Inovasi</th>
                            <td class="pre-line">{{ $informasi->innovation_supremacy ?: '-' }}</td>
                        </tr>
                    </table>

                    @if(!empty($informasi_program) && count($informasi_program) > 0)
                    <div class="supporting-subtitle">Sumber Pendanaan</div>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 7%;">No</th>
                                <th style="width: 17%;">Tahun ke-</th>
                                <th style="width: 28%;">Total Dana</th>
                                <th style="width: 48%;">Sumber Dana</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($informasi_program as $idx => $program)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $program['year'] ?? '-' }}</td>
                                <td>{{ $program['funds'] ?? '-' }}</td>
                                <td>{{ $program['source'] ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif

                    @if(!empty($informasi_partner) && count($informasi_partner) > 0)
                    <div class="supporting-subtitle">Mitra Dalam Inovasi</div>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 7%;">No</th>
                                <th style="width: 23%;">Nama Mitra</th>
                                <th style="width: 26%;">Alamat Mitra</th>
                                <th style="width: 24%;">Peran Mitra</th>
                                <th style="width: 20%;">Status Kerjasama</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($informasi_partner as $idx => $partner)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $partner['name'] ?? '-' }}</td>
                                <td>{{ $partner['address'] ?? '-' }}</td>
                                <td>{{ $partner['role'] ?? '-' }}</td>
                                <td>{{ $partner['cooperation'] ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif

                    @php
                        $techLabels = [
                            0 => 'Pengembangan prinsip dasar / Ide teknologi (misal: berupa tulisan, makalah menyangkut sifat dasar suatu teknologi)',
                            1 => 'Formulasi Konsep dan/ atau aplikasi teknologi',
                            2 => 'Pembuatan prototipe',
                            3 => 'Hasil uji Prototipe dapat berfungsi baik',
                            4 => 'Percobaan fungsi utama prototipe dalam lingkungan yang relevan (simulasi)',
                            5 => 'Validasi prototipe pada lingkungan yang relevan (simulasi)',
                            6 => 'Validasi prototipe pada lingkungan yang sebenarnya',
                            7 => 'Ujicoba/ demonstrasi prototipe pada lingkungan yg relevan',
                            8 => 'Ujicoba/ demonstrasi prototipe pada lingkungan yg sebenarnya',
                            9 => 'Telah dimanfaatkan sesuai fungsi yang dirancang / telah teruji / proven',
                        ];
                        $marketLabels = [
                            0 => 'Kebutuhan dan permintaan pelanggan teramati',
                            1 => 'Pelanggan akhir teridentifikasi',
                            2 => 'Telah dikeluarkan rencana luncuran pasar secara rinci',
                            3 => 'Kebutuhan khusus dan keperluan pelanggan telah diketahui',
                            4 => 'Segmen, ukuran dan pangsa pasar telah diprediksi',
                            5 => 'Telah dikeluarkan harga dan luncuran produk',
                            6 => 'Posisioning pasar',
                            7 => 'Model bisnis ditetapkan',
                            8 => 'Pemasaran ditekankan pada pengenalan dengan baik para pelanggannya',
                            9 => 'Pesaing diidentifikasi dengan baik',
                            10 => 'Menggunakan kemitraan untuk memasuki pasar',
                            11 => 'Diferensiasi produk',
                            12 => 'Menyediakan pelayanan dan solusi',
                            13 => 'Dilakukan review secara periodik',
                            14 => 'Penyempurnaan model bisnis',
                            15 => 'Menggunakan kemitraan untuk berkompetisi',
                            16 => 'Penurunan pasar telah dikonfirmasi',
                            17 => 'Riset pasar untuk persetujuan inovasi ulang (incremental/breakthrough innovation)',
                            18 => 'Review permintaan pasar',
                            19 => 'Identifikasi peluang tumbuhnya pasar atau ekspansi pasar baru',
                        ];
                    @endphp

                    @if(!empty($informasi_tech) && count($informasi_tech) > 0)
                    <div class="supporting-subtitle">d) Kemajuan Inovasi - Pengembangan Teknologi</div>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 7%;">No</th>
                                <th style="width: 51%;">Uraian</th>
                                <th style="width: 16%;">Status</th>
                                <th style="width: 26%;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($techLabels as $idx => $label)
                                @if(isset($informasi_tech[$idx]))
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $label }}</td>
                                    <td>{{ isset($informasi_tech[$idx]['status']) ? ucfirst($informasi_tech[$idx]['status']) : '-' }}</td>
                                    <td>{{ $informasi_tech[$idx]['explanation'] ?? '-' }}</td>
                                </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                    @endif

                    @if(!empty($informasi_market) && count($informasi_market) > 0)
                    <div class="supporting-subtitle">e) Kemajuan Inovasi - Evolusi Pasar</div>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 7%;">No</th>
                                <th style="width: 51%;">Uraian</th>
                                <th style="width: 16%;">Status</th>
                                <th style="width: 26%;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($marketLabels as $idx => $label)
                                @if(isset($informasi_market[$idx]))
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $label }}</td>
                                    <td>{{ isset($informasi_market[$idx]['status']) ? ucfirst($informasi_market[$idx]['status']) : '-' }}</td>
                                    <td>{{ $informasi_market[$idx]['explanation'] ?? '-' }}</td>
                                </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
            @endif

            {{-- Form Lampiran --}}
            <div class="supporting-section">
                <div class="supporting-header">2. Form Lampiran</div>
                <div class="supporting-body">
                    @php
                        $lampiranByAspek = isset($lampiran) ? $lampiran->groupBy('type') : collect();
                        $aspekLabels = [
                            'aspek_teknologi' => 'Aspek Teknologi',
                            'aspek_pasar' => 'Aspek Pasar',
                            'aspek_organisasi' => 'Aspek Organisasi',
                            'aspek_mitra' => 'Aspek Kemitraan',
                            'aspek_manufaktur' => 'Aspek Manufaktur',
                            'aspek_investasi' => 'Aspek Investasi',
                            'aspek_risiko' => 'Aspek Risiko',
                        ];
                    @endphp
                    @if($lampiranByAspek->count() > 0)
                        @foreach($aspekLabels as $aspekKey => $aspekLabel)
                            @if(isset($lampiranByAspek[$aspekKey]) && $lampiranByAspek[$aspekKey]->count() > 0)
                                <div class="supporting-subtitle">{{ $aspekLabel }}</div>
                                <table>
                                    <thead>
                                        <tr>
                                            <th style="width: 7%;">No</th>
                                            <th style="width: 28%;">Kategori</th>
                                            <th style="width: 45%;">Nama File</th>
                                            <th style="width: 20%;">Tanggal Upload</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($lampiranByAspek[$aspekKey] as $idx => $item)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td>{{ ucwords(str_replace('_', ' ', $item->category)) }}</td>
                                            <td>{{ basename($item->path) }}</td>
                                            <td>{{ \Carbon\Carbon::parse($item->created_at)->format('d M Y, H:i') }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        @endforeach
                    @else
                        <p style="font-size: 9.5pt; color: #666;">Tidak ada lampiran yang diunggah.</p>
                    @endif
                </div>
            </div>
        @endif

        {{-- Footer --}}
        <div class="footer">
            <p>Dokumen ini digenerate secara otomatis oleh Sistem Katsinov V2</p>
            <p>Universitas Negeri Jakarta - Direktorat Riset, Teknologi, dan Inovasi</p>
            <p>Tanggal Cetak: {{ \Carbon\Carbon::now()->format('d F Y, H:i') }} WIB</p>
        </div>
    </div>
    
    {{-- Chart.js Scripts --}}
    <script>
        // Chart Colors
        const aspectColors = [
            'rgb(255, 99, 132)',   // Technology
            'rgb(54, 162, 235)',   // Market
            'rgb(255, 206, 86)',   // Organization
            'rgb(75, 192, 192)',   // Manufacturing
            'rgb(153, 102, 255)',  // Partnership
            'rgb(255, 159, 64)',   // Investment
            'rgb(70, 150, 130)'    // Risk
        ];
        
        const aspectLabels = ['Technology', 'Market', 'Organization', 'Manufacturing', 'Partnership', 'Investment', 'Risk'];
        
        // Parse data from PHP
        const overallAspectScores = {!! json_encode($overallAspectScores) !!};
        const indicatorAspectScores = {!! json_encode($indicatorAspectScores) !!};
        
        // Prepare overall aspect data
        const aspectData = [
            overallAspectScores.technology || 0,
            overallAspectScores.market || 0,
            overallAspectScores.organization || 0,
            overallAspectScores.manufacturing || 0,
            overallAspectScores.partnership || 0,
            overallAspectScores.investment || 0,
            overallAspectScores.risk || 0
        ];
        
        // Wait for DOM and Chart.js to be ready
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Overall Bar Chart
            const barCtx = document.getElementById('overallBarChart');
            if (barCtx) {
                new Chart(barCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: aspectLabels,
                        datasets: [{
                            label: 'Skor Aspek (%)',
                            data: aspectData,
                            backgroundColor: aspectColors.map(color => color.replace('rgb', 'rgba').replace(')', ', 0.7)')),
                            borderColor: aspectColors,
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom'
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + context.parsed.y.toFixed(1) + '%';
                                    }
                                }
                            }
                        }
                    }
                });
            }
            
            // 2. Overall Radar Chart
            const radarCtx = document.getElementById('overallRadarChart');
            if (radarCtx) {
                new Chart(radarCtx.getContext('2d'), {
                    type: 'radar',
                    data: {
                        labels: aspectLabels,
                        datasets: [{
                            label: 'Skor Aspek (%)',
                            data: aspectData,
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgb(54, 162, 235)',
                            borderWidth: 2,
                            pointBackgroundColor: 'rgb(54, 162, 235)',
                            pointBorderColor: '#fff',
                            pointHoverBackgroundColor: '#fff',
                            pointHoverBorderColor: 'rgb(54, 162, 235)',
                            pointRadius: 5,
                            pointHoverRadius: 7
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            r: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    stepSize: 20,
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom'
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + context.parsed.r.toFixed(1) + '%';
                                    }
                                }
                            }
                        }
                    }
                });
            }
            
            // 3. Spider Charts for Each Indicator
            for (let i = 1; i <= 6; i++) {
                const indScores = indicatorAspectScores[i] || {};
                const indicatorData = [
                    indScores.technology || 0,
                    indScores.market || 0,
                    indScores.organization || 0,
                    indScores.manufacturing || 0,
                    indScores.partnership || 0,
                    indScores.investment || 0,
                    indScores.risk || 0
                ];
                
                const ctx = document.getElementById('indicator' + i + 'SpiderChart');
                if (ctx) {
                    new Chart(ctx.getContext('2d'), {
                        type: 'radar',
                        data: {
                            labels: aspectLabels,
                            datasets: [{
                                label: 'Indikator ' + i + ' (%)',
                                data: indicatorData,
                                backgroundColor: 'rgba(102, 126, 234, 0.2)',
                                borderColor: 'rgb(102, 126, 234)',
                                borderWidth: 2,
                                pointBackgroundColor: aspectColors,
                                pointBorderColor: '#fff',
                                pointHoverBackgroundColor: '#fff',
                                pointHoverBorderColor: aspectColors,
                                pointRadius: 5,
                                pointHoverRadius: 7
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                r: {
                                    beginAtZero: true,
                                    max: 100,
                                    ticks: {
                                        stepSize: 20,
                                        callback: function(value) {
                                            return value + '%';
                                        }
                                    },
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return aspectLabels[context.dataIndex] + ': ' + context.parsed.r.toFixed(1) + '%';
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
                
                // Create Bar Chart for this indicator
                const barCtx = document.getElementById('indicator' + i + 'BarChart');
                if (barCtx) {
                    new Chart(barCtx.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: aspectLabels,
                            datasets: [{
                                label: 'Indikator ' + i + ' (%)',
                                data: indicatorData,
                                backgroundColor: aspectColors.map(color => color.replace('rgb', 'rgba').replace(')', ', 0.7)')),
                                borderColor: aspectColors,
                                borderWidth: 2,
                                borderRadius: 5
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    max: 100,
                                    ticks: {
                                        callback: function(value) {
                                            return value + '%';
                                        },
                                        stepSize: 20
                                    }
                                },
                                y: {
                                    grid: {
                                        display: false
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return context.label + ': ' + context.parsed.x.toFixed(1) + '%';
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
            }
            
            // 4. Mini Line Charts for Each Aspect per Indicator (Question Performance)
            const questionScores = {!! $questionScoresJson !!};
            const aspects = ['technology', 'market', 'organization', 'manufacturing', 'partnership', 'investment', 'risk'];
            const aspectChartColors = {
                'technology': 'rgb(255, 99, 132)',
                'market': 'rgb(54, 162, 235)',
                'organization': 'rgb(255, 206, 86)',
                'manufacturing': 'rgb(75, 192, 192)',
                'partnership': 'rgb(153, 102, 255)',
                'investment': 'rgb(255, 159, 64)',
                'risk': 'rgb(70, 150, 130)'
            };
            
            for (let i = 1; i <= 6; i++) {
                const indQuestions = questionScores[i] || {};
                aspects.forEach(aspect => {
                    const scores = indQuestions[aspect] || [];
                    if (scores.length === 0) return;
                    
                    const labels = scores.map((_, index) => 'Q' + (index + 1));
                    const percentages = scores.map(score => score * 20);
                    
                    const canvasId = 'chart_' + i + '_' + aspect;
                    const canvas = document.getElementById(canvasId);
                    if (!canvas) return;
                    
                    const ctx = canvas.getContext('2d');
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Score (%)',
                                data: percentages,
                                backgroundColor: aspectChartColors[aspect].replace('rgb', 'rgba').replace(')', ', 0.3)'),
                                borderColor: aspectChartColors[aspect],
                                borderWidth: 2,
                                pointBackgroundColor: aspectChartColors[aspect],
                                pointBorderColor: '#fff',
                                pointRadius: 3,
                                pointHoverRadius: 5,
                                fill: true,
                                tension: 0.3
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 100,
                                    ticks: {
                                        callback: function(value) {
                                            return value + '%';
                                        },
                                        stepSize: 25
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return 'Score: ' + context.parsed.y.toFixed(1) + '%';
                                        }
                                    }
                                }
                            }
                        }
                    });
                });
            }
            
            // Charts rendered - ready for printing
            // Auto-print removed - user can click Print button manually
        });
    </script>
</body>
</html>

