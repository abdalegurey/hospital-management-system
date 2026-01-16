<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Patient Surgery Letter</title>

    <style>
        @page {
            margin: 1cm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #111;
            line-height: 1.6;
        }

        .box {
            padding: 12px;
            margin-bottom: 12px;
            background: #f8fafc;
            border-left: 4px solid #0ea5e9;
        }

        .box.red {
            background: #fef2f2;
            border-left-color: #dc2626;
        }

        .box.blue {
            background: #f0f9ff;
        }

        /* SIGNATURES */
        .signature-wrapper {
            margin-top: 60px;
            page-break-inside: avoid;
        }

        .signature-row {
            width: 100%;
            display: table;
            table-layout: fixed;
            margin-bottom: 40px;
        }

        .signature-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            padding: 10px 25px;
        }

        .signature-line {
            border-top: 1px solid #000;
            padding-top: 6px;
            font-size: 11px;
        }

        .signature-date {
            margin-top: 25px;
            font-size: 11px;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #6b7280;
        }
    </style>
</head>

<body>

<!-- DESCRIPTION -->
<div class="box">
    <strong>Description:</strong>
    {{ $surgery->description ?? 'N/A' }}
</div>

<!-- NOTES -->
<div class="box red">
    <strong>Notes:</strong>
    {{ $surgery->notes ?? 'N/A' }}
</div>

<!-- CONSENT TEXT -->
<div class="box blue">
    <p>
        <strong>Anigoo ah bukaanka magaciisu kor ku xusan yahay,</strong>
        waxaan si buuxda u ogolahay in la i qaloo.
    </p>

    <p>
        <strong>Dr:</strong> ____________________________
        &nbsp;&nbsp;&nbsp;
        <strong>Iga Qalo:</strong> ____________________________
    </p>

    <p>
        Waxaan si buuxda u aqbalsanahay natiijo walba oo ka soo baxda
        hawsha qaliinka, raalina ku ahay.
    </p>
</div>

<!-- SIGNATURES -->
<div class="signature-wrapper">

    <!-- ROW 1 -->
    <div class="signature-row">
        <div class="signature-box">
            <div class="signature-line">
                <strong>Surgeon</strong><br>
                Dr. {{ $surgery->doctor->first_name ?? '' }}
                {{ $surgery->doctor->last_name ?? '' }}
            </div>
            <div class="signature-date">
                <strong>Date</strong><br>
                {{ now()->format('M d, Y') }}
            </div>
        </div>

        <div class="signature-box">
            <div class="signature-line">
                <strong>Patient</strong><br>
                {{ $surgery->patient->first_name ?? '' }}
                {{ $surgery->patient->last_name ?? '' }}
            </div>
            <div class="signature-date">
                <strong>Date</strong><br>
                {{ now()->format('M d, Y') }}
            </div>
        </div>
    </div>

    <!-- ROW 2 -->
    <div class="signature-row">
        <div class="signature-box">
            <div class="signature-line">
                <strong>Responsible Person One</strong><br>
                {{ $surgery->responsible_person_name ?? 'N/A' }}
            </div>
            <div class="signature-date">
                <strong>Date</strong><br>
                {{ now()->format('M d, Y') }}
            </div>
        </div>

        <div class="signature-box">
            <div class="signature-line">
                <strong>Second Responsible Person Two</strong><br>
                {{ $surgery->second_responsible_name ?? 'N/A' }}
            </div>
            <div class="signature-date">
                <strong>Date</strong><br>
                {{ now()->format('M d, Y') }}
            </div>
        </div>
    </div>

</div>

<!-- FOOTER -->
<div class="footer">
    Generated on {{ now()->format('M d, Y H:i:s') }}<br>
    Hospital Management System
</div>

</body>
</html>
