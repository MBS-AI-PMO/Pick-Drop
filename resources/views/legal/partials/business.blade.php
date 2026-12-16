@php $biz = $portal ?? \App\Models\PlatformSetting::current(); @endphp
<div class="business-details">
  <strong>{{ filled($biz->business_name) ? $biz->business_name : $biz->portalName() }}</strong>
  @if(filled($biz->registration_number)) · Reg. no. {{ $biz->registration_number }}@endif
  @if(filled($biz->address))<br>{{ $biz->address }}@endif
  @if(filled($biz->support_email) || filled($biz->support_phone))
    <br>
    @if(filled($biz->support_email))<a href="mailto:{{ $biz->support_email }}">{{ $biz->support_email }}</a>@endif
    @if(filled($biz->support_email) && filled($biz->support_phone)) · @endif
    @if(filled($biz->support_phone))<a href="tel:{{ preg_replace('/[^\d+]/', '', $biz->support_phone) }}">{{ $biz->support_phone }}</a>@endif
  @endif
</div>
