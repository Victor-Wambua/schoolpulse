@if(session('status'))<div class="callout ok" role="status">{{ session('status') }}</div>@endif
@if(session('warning'))<div class="callout warn" role="status">{{ session('warning') }}</div>@endif
@if($errors->any())
<div class="callout bad errors" role="alert"><b>Please fix the following:</b><ul style="margin:4px 0 0;padding-left:18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
