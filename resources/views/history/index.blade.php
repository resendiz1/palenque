@extends('layouts.app')

@section('title', 'Historial')
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <b>Historial</b>@endsection

@section('content')
<div class="page" id="historial">
  <section class="welcome">
    <div><div class="eyebrow">PLATAFORMA</div><h1>Historial</h1><p>Registro de participaciones, premios y movimientos de saldo.</p></div>
    <a class="button button-quiet" href="{{ route('account.index') }}">◈ Ver estado de cuenta</a>
  </section>

  <section class="panel">
    <div class="section-heading"><div><h2>Actividad reciente</h2><p>Detalle de cada operación de tu cuenta.</p></div><span class="tiny-muted">MXN</span></div>
    <div class="filters">
      <a class="filter {{ $filter === 'todos' ? 'active' : '' }}" href="{{ route('history.index') }}">Todos <b>{{ $counts['todos'] }}</b></a>
      <a class="filter {{ $filter === 'apuestas' ? 'active' : '' }}" href="{{ route('history.index', ['type' => 'apuestas']) }}">Participaciones <b>{{ $counts['apuestas'] }}</b></a>
      <a class="filter {{ $filter === 'premios' ? 'active' : '' }}" href="{{ route('history.index', ['type' => 'premios']) }}">Premios <b>{{ $counts['premios'] }}</b></a>
      <a class="filter {{ $filter === 'saldos' ? 'active' : '' }}" href="{{ route('history.index', ['type' => 'saldos']) }}">Saldos <b>{{ $counts['saldos'] }}</b></a>
      <div class="filter-spacer"></div>
    </div>

    @forelse($movements as $movement)
      @include('partials.movement-row', ['movement' => $movement])
    @empty
      <div class="empty-state"><b>Sin movimientos</b><p>No hay operaciones para este filtro.</p></div>
    @endforelse

    @include('partials.pagination', ['paginator' => $movements])
  </section>
</div>
@endsection
