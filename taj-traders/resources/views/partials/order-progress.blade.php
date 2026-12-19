@if ($order->is_cancelled)
  <div class="alert alert-danger mb-0">This order was cancelled.</div>
@else
  @php $steps = ['pending','confirmed','processing','shipped','delivered']; $at = array_search($order->status, $steps); @endphp
  <ol class="list-unstyled d-flex justify-content-between text-center small mb-0 panel p-3 gap-1">
    @foreach ($steps as $i => $s)
      <li class="flex-fill {{ $i <= $at ? 'fw-bold' : 'text-secondary' }}">
        <i class="bi {{ $i <= $at ? 'bi-check-circle-fill text-success' : 'bi-circle' }} d-block fs-5"></i>{{ ucfirst($s) }}
      </li>
    @endforeach
  </ol>
@endif
