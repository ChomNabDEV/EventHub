<!doctype html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>EventHub reminder</title></head>
<body style="margin:0;background:#f3f6f8;color:#182337;font-family:Arial,'Kantumruy Pro',sans-serif;padding:28px 14px">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #e5ebf0">
            <tr><td style="padding:26px 32px;background:#101c31;color:#fff"><div style="font-size:12px;letter-spacing:2px;color:#6ce0c8;font-weight:bold">EVENTHUB</div><div style="font-size:24px;font-weight:bold;margin-top:11px">{{ $locale === 'km' ? 'ព្រឹត្តិការណ៍របស់អ្នកជិតមកដល់ហើយ!' : 'Your event is coming up!' }}</div></td></tr>
            <tr><td style="padding:30px 32px">
                <p style="font-size:15px;line-height:1.8">{{ $locale === 'km' ? 'សួស្តី' : 'Hello' }} <strong>{{ $registration->full_name }}</strong>,</p>
                <p style="font-size:14px;line-height:1.8;color:#64748b">{{ $locale === 'km' ? 'នេះជាការរំលឹកថាព្រឹត្តិការណ៍ដែលអ្នកបានចុះឈ្មោះនឹងចាប់ផ្តើមក្នុងពេលឆាប់ៗនេះ។' : 'This is a friendly reminder that an event you registered for will begin soon.' }}</p>
                <div style="padding:20px;background:#f1faf7;border:1px solid #d5f0e8;border-radius:12px;margin:22px 0">
                    <div style="font-size:20px;font-weight:bold;margin-bottom:12px">{{ $event->title }}</div>
                    <div style="font-size:13px;line-height:1.9;color:#46566b">{{ $event->starts_at->format('D, d M Y · g:i A') }}<br>{{ $event->venue }}<br>{{ $event->address }}</div>
                    <div style="margin-top:16px;padding-top:14px;border-top:1px dashed #b8dcd2;font-size:16px;font-weight:bold;color:#0d927b">{{ $registration->ticket_code }}</div>
                </div>
                <a href="{{ route('registrations.confirmation', $registration->ticket_code) }}" style="display:inline-block;background:#12a889;color:#fff;text-decoration:none;padding:13px 20px;border-radius:9px;font-size:13px;font-weight:bold">{{ $locale === 'km' ? 'បើកសំបុត្រ' : 'Open ticket' }} →</a>
                <p style="margin-top:25px;font-size:12px;color:#94a3b8;line-height:1.7">{{ $locale === 'km' ? 'សូមបង្ហាញ QR ឬលេខសំបុត្រនៅកន្លែងចុះឈ្មោះចូលរួម។' : 'Show your QR code or ticket code at the event check-in desk.' }}</p>
            </td></tr>
            <tr><td style="padding:17px 32px;background:#f8fafc;color:#94a3b8;font-size:11px">© {{ now()->year }} EventHub</td></tr>
        </table>
    </td></tr></table>
</body>
</html>
