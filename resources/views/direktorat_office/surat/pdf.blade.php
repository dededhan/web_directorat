<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letter->kode_tracking }} — {{ $letter->perihal }}</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #111827;
            margin: 32px 42px;
        }
        .kop {
            border-bottom: 3px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 18px;
            text-align: center;
        }
        .kop h1 {
            font-size: 13pt;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .kop h2 {
            font-size: 11pt;
            margin: 2px 0 0;
            font-weight: bold;
        }
        .kop p {
            font-size: 9pt;
            margin: 2px 0 0;
            color: #374151;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 11pt;
        }
        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .body-content {
            text-align: justify;
            margin-bottom: 32px;
        }
        .signature {
            width: 260px;
            margin-left: auto;
            text-align: left;
            font-size: 11pt;
        }
        .signature-status {
            margin: 14px 0;
            padding: 8px 10px;
            border: 1px dashed #6b7280;
            font-size: 9.5pt;
            color: #374151;
        }
    </style>
</head>
<body>
    <div class="kop">
        <h1>Kementerian Pendidikan Tinggi, Sains, dan Teknologi</h1>
        <h2>Universitas Negeri Jakarta</h2>
        <h2>Direktorat Inovasi dan Hilirisasi, Sistem Informasi dan Pemeringkatan (DITISIP)</h2>
        <p>Jl. Rawamangun Muka, Jakarta Timur 13220 · Laman: ditisip.unj.ac.id</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 110px;">Nomor</td>
            <td style="width: 14px;">:</td>
            <td>{{ $letter->nomor_surat ?? 'Belum diterbitkan (Draft)' }}</td>
            <td style="text-align: right;">Jakarta, {{ ($letter->approved_at ?? $letter->tanggal_pengajuan ?? now())->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td>Jenis</td>
            <td>:</td>
            <td colspan="2">{{ $letter->jenis_surat }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td colspan="2"><strong>{{ $letter->perihal }}</strong></td>
        </tr>
        <tr>
            <td>Tujuan</td>
            <td>:</td>
            <td colspan="2">{{ $letter->tujuan_penerima }}</td>
        </tr>
    </table>

    <div class="body-content">
        @if($letter->isi_surat)
            {!! $letter->isi_surat !!}
        @else
            <p>{{ $letter->ringkasan_isi }}</p>
        @endif
    </div>

    <div class="signature">
        <p>{{ $letter->penandatangan }},</p>
        @if($letter->approved_at)
            <div class="signature-status">
                <strong>Disetujui secara elektronik</strong><br>
                Oleh: {{ $letter->approver?->name ?? $letter->penandatangan }}<br>
                Tanggal: {{ $letter->approved_at->translatedFormat('d M Y H:i') }} WIB<br>
                Kode Tracking: {{ $letter->kode_tracking }}
            </div>
        @else
            <div class="signature-status">
                <em>Belum ditandatangani / Menunggu Approval Direktur</em>
            </div>
        @endif
        <p><strong>{{ $letter->approver?->name ?? $letter->penandatangan }}</strong></p>
    </div>
</body>
</html>
