<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Attendance</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #0f172a;
            margin: 48px;
            line-height: 1.6;
        }

        .document {
            border: 2px solid #cbd5e1;
            padding: 40px;
        }

        .heading {
            text-align: center;
            margin-bottom: 32px;
        }

        .heading h1 {
            font-size: 28px;
            margin: 0 0 8px;
            letter-spacing: 0;
        }

        .heading p {
            color: #475569;
            margin: 0;
        }

        .signature {
            margin-top: 56px;
        }

        .signature-line {
            width: 240px;
            border-top: 1px solid #0f172a;
            margin-top: 48px;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="document">
        <div class="heading">
            <h1>Certificate of Attendance</h1>
            <p>{{ config('app.name', 'HRIS Tool') }}</p>
        </div>

        <p>To whom it may concern:</p>

        <p>
            This is to certify that <strong>{{ $certificateRequest->user->name }}</strong>
            was recorded in the attendance system for the period covering
            <strong>{{ $certificateRequest->start_date->format('F j, Y') }}</strong> to
            <strong>{{ $certificateRequest->end_date->format('F j, Y') }}</strong>.
        </p>

        <p>
            This certificate is issued upon the request of the employee for
            <strong>{{ $certificateRequest->purpose ?: 'official reference' }}</strong>.
        </p>

        <p>
            Approved on <strong>{{ $certificateRequest->reviewed_at?->format('F j, Y h:i A') ?? now()->format('F j, Y h:i A') }}</strong>
            by <strong>{{ $certificateRequest->reviewer?->name ?? 'HR/Admin' }}</strong>.
        </p>

        <div class="signature">
            <div class="signature-line">
                {{ $certificateRequest->reviewer?->name ?? 'HR/Admin' }}<br>
                Authorized Signatory
            </div>
        </div>
    </div>
</body>
</html>
