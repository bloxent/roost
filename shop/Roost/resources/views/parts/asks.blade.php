@php $tones = ['open' => 'waiting', 'replied' => 'running']; @endphp
@foreach ($tickets as $ticket)
@php $last = $ticket->messages()->latest()->first()?->created_at; @endphp
@include('roost::parts.line', ['to' => route('tickets.show', $ticket), 'name' => $ticket->subject, 'words' => ['#'.$ticket->id, $ticket->department, $last?->diffForHumans()], 'amount' => null, 'state' => [$tones[$ticket->status] ?? 'off', __('roost::shop.state.'.$ticket->status)]])
@endforeach
