@if (session('status'))
<div class="pa-alert success" role="alert"><i class="fa-solid fa-circle-check"></i><span>{{ session('status') }}</span></div>
@endif
