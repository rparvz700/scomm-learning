<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Transcript</title>
<style>
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #232835; margin: 36px; }
  h1 { color: #2b388f; font-size: 22px; margin: 0 0 4px; }
  p.meta { color: #666; margin: 0 0 18px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { text-align: left; padding: 7px 6px; border-bottom: 1px solid #d9dbe8; }
  th { background: #f3f4fa; }
  .foot { margin-top: 24px; color: #888; font-size: 10px; }
</style></head>
<body>
<h1>Learning transcript</h1>
<p class="meta">{{ $user->name }}@if($user->emp_id) &middot; Employee ID {{ $user->emp_id }}@endif &middot; Printed {{ now()->format('j F Y') }}</p>
<table>
    <thead><tr><th>Course</th><th>Completed</th><th>Certificate no.</th></tr></thead>
    <tbody>
    @foreach($records as $record)
        <tr><td>{{ $record->item->title }}</td><td>{{ $record->completed_at?->format('j F Y') }}</td><td>{{ $certificates->get($record->learning_item_id)?->code }}</td></tr>
    @endforeach
    </tbody>
</table>
<p class="foot">Learning and development, Summit Communications Limited. Certificate numbers can be checked at {{ url('/verify') }}/&lt;number&gt;.</p>
</body></html>
