@if(session('status'))
<div class="toast show" data-auto-hide role="status" aria-live="polite">{{ session('status') }}</div>
@endif
@if($errors->any())
<div class="panel" style="margin-bottom:16px;border-color:var(--red);background:var(--red2)">
  <div class="panel-heading" style="margin-bottom:8px"><h3 style="color:var(--red)">Revisa la información</h3></div>
  <ul class="rules" style="color:var(--red)">
    @foreach($errors->all() as $error)
      <li>{{ $error }}</li>
    @endforeach
  </ul>
</div>
@endif
