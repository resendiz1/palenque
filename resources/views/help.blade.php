@extends('layouts.app')

@section('title', 'Ayuda y soporte')
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <b>Ayuda y soporte</b>@endsection

@section('content')
<div class="page" id="ayuda">
  <section class="welcome">
    <div><div class="eyebrow">MI CUENTA</div><h1>Ayuda y soporte</h1><p>Respuestas a las preguntas frecuentes sobre la plataforma.</p></div>
    <a class="button button-quiet" href="{{ route('streams.index') }}">◉ Ver transmisiones</a>
  </section>

  <div class="content-grid">
    <section class="primary-column">
      <section class="panel">
        <div class="panel-heading"><div><h3>Preguntas frecuentes</h3><p>Información general de la plataforma.</p></div><span class="tiny-muted">7 temas</span></div>
        <div class="faq-item"><b>¿Cómo funciona el emparejamiento directo?</b><p>Una oferta de un lado espera una contraparte del lado contrario por las mismas fichas. No existe una casa que tome el lado opuesto.</p></div>
        <div class="faq-item"><b>¿Cuándo se libera el saldo retenido?</b><p>El crédito permanece retenido mientras la oferta está activa. Se libera al resolverse la transmisión según las reglas publicadas.</p></div>
        <div class="faq-item"><b>¿Qué ocurre en caso de tablas?</b><p>Si el resultado se declara en tablas, se devuelve la participación menos una comisión por lado (2.5% por lado con la tasa estándar).</p></div>
        <div class="faq-item"><b>¿Qué significa "caída" de una transmisión?</b><p>Si la transmisión se interrumpe y se declara caída, las fichas se devuelven sin comisión.</p></div>
        <div class="faq-item"><b>¿Cómo se calcula la comisión?</b><p>En participaciones clásicas, la comisión es 5% por lado sobre la participación. En DAR/AGARRAR, la comisión se cobra al ganador sobre el premio ganado (porcentaje de la sala, 10% por defecto). En tablas se cobra 2.5% por lado; en caída no hay comisión.</p></div>
        <div class="faq-item"><b>¿Cómo se publica el resultado?</b><p>Cuando cierran las participaciones, el administrador confirma el ganador. Mientras se revisa verás el aviso "Confirmando ganador". Los premios se acreditan al aprobarse el pago.</p></div>
        <div class="faq-item"><b>¿Dónde consulto mis movimientos?</b><p>En Estado de cuenta encuentras el resumen de saldos y en Historial el detalle de cada operación.</p></div>
      </section>
    </section>

    <aside class="right-column">
      <section class="panel">
        <div class="panel-heading"><h3>Temas relacionados</h3></div>
        <div class="profile-links">
          <a href="{{ route('account.index') }}">Estado de cuenta <span>→</span></a>
          <a href="{{ route('history.index') }}">Historial de movimientos <span>→</span></a>
          <a href="{{ route('bets.index') }}">Mis participaciones <span>→</span></a>
          <a href="{{ route('profile.edit') }}">Mi perfil <span>→</span></a>
        </div>
      </section>
      <section class="panel">
        <div class="panel-heading"><h3>Contacto</h3></div>
        <p>Esta plataforma opera con datos de demostración. Los depósitos, retiros y liquidaciones requieren aprobación administrativa y no mueven dinero real.</p>
        <small class="form-note">Sin envío de correos ni mensajería.</small>
      </section>
    </aside>
  </div>
</div>
@endsection
