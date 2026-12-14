<option value="">Select category</option>
@foreach($types->groupBy(fn ($type) => $type->vehicle_type ?: 'Other') as $group => $items)
  <optgroup label="{{ $group }}">
    @foreach($items as $type)
      <option value="{{ $type->id }}" data-capacity="{{ $type->passenger_capacity }}">{{ $type->display_name }}</option>
    @endforeach
  </optgroup>
@endforeach
