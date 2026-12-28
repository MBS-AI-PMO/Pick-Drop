@extends('layout.master')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">Settings</h4>
    <p class="text-secondary mb-0">Edit the wording of the emails the system sends</p>
  </div>
</div>

@include('pickdrop.settings.partials-tabs')

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr><th>Template</th><th>When it is sent</th><th>Status</th><th class="text-end"></th></tr>
      </thead>
      <tbody>
        @foreach($templates as $key => $template)
          <tr>
            <td class="fw-semibold">{{ $template['name'] }}</td>
            <td class="text-secondary">{{ $template['description'] }}</td>
            <td>
              @if(in_array($key, $customised, true))
                <span class="badge bg-primary">Customised</span>
              @else
                <span class="badge bg-secondary">Default</span>
              @endif
            </td>
            <td class="text-end"><a href="{{ route('email-templates.edit', $key) }}" class="btn btn-sm btn-outline-primary">Edit</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
<p class="text-secondary small mt-3 mb-0">Invoice, receipt, partial-payment and refund emails contain tables and PDFs and are not editable here.</p>
@endsection
