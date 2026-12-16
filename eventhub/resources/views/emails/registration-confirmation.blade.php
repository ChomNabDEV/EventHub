<!doctype html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>EventHub registration</title></head>
<body style="margin:0;background:#f3f6f8;color:#182337;font-family:Arial,'Kantumruy Pro',sans-serif;padding:28px 14px">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #e5ebf0">
            <tr><td style="padding:26px 32px;background:#101c31;color:#fff"><div style="font-size:12px;letter-spacing:2px;color:#6ce0c8;font-weight:bold">EVENTHUB</div><div style="font-size:25px;font-weight:bold;margin-top:11px">{{ $locale === 'km' ? 'ការចុះឈ្មោះបានជោគជ័យ!' : 'Your seat is confirmed.' }}</div></td></tr>
            <tr><td style="padding:30px 32px">
                <p style="font-size:15px;line-height:1.8">{{ $locale === 'km' ? 'សួស្តី' : 'Hello' }} <strong>{{ $registration->full_name }}</strong>,</p>
                <p style="font-size:14px;line-height:1.8;color:#64748b">{{ $locale === 'km' ? 'ការចុះឈ្មោះរបស់អ្នកត្រូវបានរក្សាទុក។ សូមរក្សាទុកលេខសំបុត្រនេះសម្រាប់ចូលរួមកម្មវិធី។' : 'Your registration has been saved. Keep your ticket code ready for event check-in.' }}</p>
                <div style="padding:20px;background:#f1faf7;border:1px solid #d5f0e8;border-radius:12px;margin:22px 0">
                    <div style="font-size:11px;color:#0d927b;font-weight:bold;letter-spacing:1px">{{ $locale === 'km' ? 'ព្រឹត្តិការណ៍' : 'EVENT' }}</div>
                    <div style="font-size:20px;font-weight:bold;margin:8px 0 14px">{{ $registration->event->title }}</div>
                    <div style="font-size:13px;line-height:1.9;color:#46566b">{{ $registration->event->starts_at->format('D, d M Y · g:i A') }}<br>{{ $registration->event->venue }}<br>{{ $registration->event->address }}</div>
                    <div style="margin-top:17px;padding-top:15px;border-top:1px dashed #b8dcd2;font-size:18px;font-weight:bold;letter-spacing:1.4px;color:#0d927b">{{ $registration->ticket_code }}</div>
                </div>
                <a href="{{ route('registrations.confirmation', $registration->ticket_code) }}" style="display:inline-block;background:#12a889;color:#fff;text-decoration:none;padding:13px 20px;border-radius:9px;font-size:13px;font-weight:bold">{{ $locale === 'km' ? 'មើលសំបុត្ររបស់អ្នក' : 'View your ticket' }} →</a>
                <p style="margin-top:25px;font-size:12px;color:#94a3b8;line-height:1.7">{{ $locale === 'km' ? 'សូមអរគុណដែលបានចុះឈ្មោះជាមួយ EventHub។' : 'Thank you for registering with EventHub.' }}</p>
            </td></tr>
            <tr><td style="padding:17px 32px;background:#f8fafc;color:#94a3b8;font-size:11px">© {{ now()->year }} EventHub · {{ $registration->email }}</td></tr>
        </table>
    </td></tr></table>
</body>
</html>
