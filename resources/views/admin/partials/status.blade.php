@php $map = ['pending' => 'orange', 'processing' => 'purple', 'shipped' => 'rose', 'completed' => 'green', 'cancelled' => 'red', 'refunded' => 'red', 'on-hold' => '']; @endphp
<span class="pill {{ $map[$s] ?? '' }}">{{ \App\Models\Order::STATUSES[$s] ?? ucfirst($s) }}</span>
