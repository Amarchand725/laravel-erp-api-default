<h2>Follow-Up Reminder</h2>

<p>Hello {{ $data['user']->name }},</p>

<p>This is a reminder for your upcoming follow-up.</p>

<p><strong>Lead Name:</strong> {{ $data['lead']->name }}</p>
<p><strong>Lead Email:</strong> {{ $data['lead']->email ?? '-' }}</p>
<p><strong>Scheduled Date & Time:</strong> {{ \Carbon\Carbon::parse($data['followup']->date)->format('d-M-Y H:i') }}</p>

@if($data['followup']->description)
<p><strong>Notes:</strong> {{ $data['followup']->description }}</p>
@endif

<p>Thanks,<br>{{ config('app.name') }}</p>