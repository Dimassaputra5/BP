<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 20px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; text-align: center; }
        .frame { border: 8px double #4338ca; padding: 36px 48px; height: 90%; position: relative; }
        .faculty { font-size: 13px; letter-spacing: 3px; text-transform: uppercase; color: #4338ca; font-weight: bold; }
        .title { font-size: 38px; font-weight: bold; color: #1e1b4b; margin: 12px 0 4px; letter-spacing: 4px; }
        .cert-no { font-size: 12px; color: #475569; margin-bottom: 24px; }
        .given { font-size: 14px; color: #475569; }
        .name { font-size: 30px; font-weight: bold; color: #1e1b4b; margin: 12px 0; border-bottom: 2px solid #cbd5e1; display: inline-block; padding: 0 32px 6px; }
        .institution { font-size: 13px; color: #475569; margin-bottom: 20px; }
        .event-desc { font-size: 14px; line-height: 1.6; max-width: 760px; margin: 0 auto 24px; }
        .event-title { font-weight: bold; font-size: 17px; color: #0f172a; }
        .footer { width: 100%; margin-top: 28px; }
        .footer td { vertical-align: bottom; }
        .sig-line { border-top: 1px solid #334155; width: 200px; margin: 46px auto 4px; }
        .qr-caption { font-size: 9px; color: #64748b; margin-top: 4px; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="faculty">Fakultas Sains dan Teknologi</div>
        <div class="title">SERTIFIKAT</div>
        <div class="cert-no">Nomor: {{ $certificate->certificate_number }}</div>

        <div class="given">Diberikan kepada:</div>
        <div class="name">{{ $user->name }}</div>
        <div class="institution">{{ $user->institution ?? 'Peserta Akademik' }} {{ $user->nim_nip ? '('.$user->nim_nip.')' : '' }}</div>

        <div class="event-desc">
            Atas partisipasinya sebagai <strong>PESERTA</strong> dalam kegiatan:<br>
            <span class="event-title">{{ $event->title }}</span><br>
            Diselenggarakan pada {{ $event->start_date->format('d F Y') }} di {{ $event->location }}.
        </div>

        <table class="footer">
            <tr>
                <td style="width: 35%; text-align: center;">
                    <img src="{{ $qrDataUri }}" width="96" height="96" alt="QR Verification">
                    <div class="qr-caption">Scan QR untuk validasi keaslian<br>{{ $verifyUrl }}</div>
                </td>
                <td style="width: 30%;"></td>
                <td style="width: 35%; text-align: center;">
                    <div style="font-size: 12px;">Diterbitkan: {{ $certificate->issued_at->format('d F Y') }}</div>
                    <div class="sig-line"></div>
                    <div style="font-size: 12px; font-weight: bold;">Dekan Fakultas Sains dan Teknologi</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
