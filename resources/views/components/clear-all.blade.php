@props(['action', 'small' => false, 'buttonClass' => ''])

<form action="{{ $action }}" method="POST" {{ $attributes->merge(['class' => 'd-inline']) }} onsubmit="confirmClearAll(event, this)">
  @csrf
  {{ $slot }}
  <button type="submit" class="btn {{ $small ? 'btn-sm' : '' }} btn-outline-danger {{ $buttonClass }}">
    <i data-lucide="trash-2" class="icon-xs me-1"></i> Clear All
  </button>
</form>
