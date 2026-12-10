@php $colors = ['success' => 'success', 'partial' => 'warning', 'failed' => 'danger', 'running' => 'info']; @endphp
<span class="badge text-bg-{{ $colors[$status] ?? 'secondary' }}">{{ $status }}</span>
