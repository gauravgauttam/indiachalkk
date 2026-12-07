<!doctype html>
<html><body style="margin:0;background:#EBE7D8;font-family:Arial,Helvetica,sans-serif;color:#1C1B17">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-left:4px solid #E51467">
    <tr><td style="padding:28px 32px 8px">
        <p style="margin:0;font-size:13px;color:#5C5A52">{{ \App\Models\Lead::TYPES[$lead->type] ?? 'Lead' }} · {{ $lead->reference }}</p>
        <h1 style="margin:6px 0 0;font-size:24px">{{ $lead->name ?: $lead->email }}</h1>
    </td></tr>
    <tr><td style="padding:16px 32px">
        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:14px">
            @foreach([
                'Email' => $lead->email, 'Phone' => $lead->phone, 'From' => $lead->country, 'Month' => $lead->travel_month,
                'Nights' => $lead->nights, 'Adults' => $lead->adults, 'Children' => $lead->children, 'Budget' => $lead->budget,
                'Asked about' => $lead->context, 'Heard about us' => $lead->heard_about, 'Interests' => implode(', ', $lead->interests ?? []), 'Journey' => $lead->itinerary?->title, 'Experience' => $lead->experience?->title,
                'Page' => $lead->source_url,
            ] as $label => $value)
                @if($value !== null && $value !== '')
                    <tr><td style="color:#5C5A52;width:120px;vertical-align:top">{{ $label }}</td><td>{{ $value }}</td></tr>
                @endif
            @endforeach
        </table>
        @if($lead->trip_plan)
            <h2 style="font-size:16px;margin:20px 0 8px">Their plan</h2>
            <ol style="margin:0;padding-left:20px;font-size:14px;line-height:1.6">
                @foreach($lead->planStops() as $s)
                    <li><strong>{{ $s['destination'] }}</strong>, {{ $s['nights'] }} nights @if($s['experiences'])<br><span style="color:#5C5A52">{{ implode(' · ', $s['experiences']) }}</span>@endif</li>
                @endforeach
            </ol>
        @endif
        @if($lead->message)
            <h2 style="font-size:16px;margin:20px 0 8px">Message</h2>
            <p style="font-size:14px;line-height:1.6;white-space:pre-line;margin:0">{{ $lead->message }}</p>
        @endif
    </td></tr>
    <tr><td style="padding:8px 32px 32px">
        <a href="{{ route('admin.leads.show', $lead) }}" style="display:inline-block;background:#1C1B17;color:#fff;text-decoration:none;padding:12px 20px;font-size:14px">Open in admin</a>
        <p style="font-size:12px;color:#5C5A52;margin:16px 0 0">Reply to this email to write to {{ $lead->name ?: 'them' }} directly.</p>
    </td></tr>
</table>
</td></tr></table>
</body></html>
