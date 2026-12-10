@php $colors = ['pending' => 'warning', 'resolved' => 'success', 'rejected' => 'secondary']; @endphp
<span class="badge text-bg-{{ $colors[$status] ?? 'light' }}">{{ ucfirst($status) }}</span>
