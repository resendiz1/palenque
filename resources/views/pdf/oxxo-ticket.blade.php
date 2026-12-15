<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 34px 42px; }
  * { box-sizing: border-box; }
  body { font-family: 'DejaVu Sans', sans-serif; color: #12241A; font-size: 12px; margin: 0; }
  .brand { font-size: 26px; font-weight: bold; letter-spacing: 2px; color: #006847; }
  .brand small { display: block; font-size: 9px; letter-spacing: 3px; color: #5F7064; font-weight: normal; margin-top: 3px; }
  .folio { text-align: right; font-size: 9px; letter-spacing: 2px; color: #5F7064; }
  .folio b { display: block; font-size: 18px; letter-spacing: 1px; color: #12241A; margin-top: 4px; }
  .rule { height: 4px; background: #006847; margin: 14px 0 20px; border-radius: 2px; }
  h1 { font-size: 17px; margin: 0 0 6px; color: #12241A; }
  .lead { font-size: 12px; color: #3D5047; margin: 0 0 18px; line-height: 1.5; }
  .card { border: 1px solid #D7E0D7; border-radius: 10px; background: #F7F9F6; }
  .card td { padding: 16px 18px; vertical-align: top; }
  .label { font-size: 9px; letter-spacing: 1.5px; color: #5F7064; text-transform: uppercase; margin-bottom: 5px; }
  .big { font-size: 19px; font-weight: bold; letter-spacing: 1px; color: #12241A; }
  .mono { font-family: 'DejaVu Sans Mono', monospace; }
  .data { margin-top: 14px; border-collapse: collapse; }
  .data td { padding: 5px 0; border: none; }
  .data .k { width: 38%; color: #5F7064; font-size: 11px; }
  .data .v { color: #12241A; font-size: 12px; font-weight: bold; }
  .qr-box { border: 1px solid #D7E0D7; border-radius: 10px; background: #FFFFFF; padding: 12px; text-align: center; }
  .qr-box img { display: block; margin: 0 auto; }
  h2 { font-size: 13px; color: #006847; letter-spacing: 1px; text-transform: uppercase; margin: 24px 0 10px; }
  ol { margin: 0 0 0 18px; padding: 0; }
  ol li { margin-bottom: 7px; line-height: 1.55; color: #3D5047; }
  .note { margin-top: 16px; padding: 12px 14px; border-left: 4px solid #CE1126; background: #FBEAEC; color: #7A2230; font-size: 11px; line-height: 1.5; }
  .footer { margin-top: 26px; padding-top: 10px; border-top: 1px solid #D7E0D7; text-align: center; font-size: 9px; letter-spacing: 1px; color: #5F7064; }
</style>
</head>
<body>
  <table width="100%">
    <tr>
      <td>
        <div class="brand">PALENQUE<small>FICHA DE DEPÓSITO</small></div>
      </td>
      <td align="right" valign="top">
        <div class="folio">FOLIO<b>{{ $reference }}</b></div>
      </td>
    </tr>
  </table>

  <div class="rule"></div>

  <h1>Instrucciones para realizar tu depósito</h1>
  <p class="lead">
    Realiza un pago por <strong>${{ number_format($amount, 2) }} MXN</strong> con los datos de esta ficha.
    Cuando lo hagas, sube tu comprobante en la plataforma para acreditar tu saldo.
  </p>

  <table class="card" width="100%">
    <tr>
      <td width="62%">
        <div class="label">CLABE interbancaria</div>
        <div class="big mono">{{ $clabe ?: 'Sin configurar' }}</div>

        <table class="data" width="100%">
          <tr><td class="k">Titular</td><td class="v">{{ $holder ?: '—' }}</td></tr>
          <tr><td class="k">Banco</td><td class="v">{{ $bank ?: '—' }}</td></tr>
          <tr><td class="k">Importe exacto</td><td class="v">${{ number_format($amount, 2) }} MXN</td></tr>
          <tr><td class="k">Referencia / folio</td><td class="v">{{ $reference }}</td></tr>
          <tr><td class="k">Fecha de solicitud</td><td class="v">{{ $issuedAt?->format('d/m/Y H:i') }}</td></tr>
        </table>
      </td>
      <td width="38%" align="center">
        <div class="qr-box">
          <div class="label">Escanea para pagar</div>
          <img src="{{ $qr }}" width="150" height="150" alt="Código QR de la ficha de depósito">
        </div>
      </td>
    </tr>
  </table>

  <h2>Cómo pagar</h2>
  <ol>
    <li>Acude a cualquier OXXO o realiza una transferencia SPEI a la CLABE indicada.</li>
    <li>Usa la referencia <strong>{{ $reference }}</strong> y paga el importe exacto de la ficha.</li>
    <li>Conserva tu comprobante y súbelo en <strong>Cuenta → Depósitos pendientes</strong>.</li>
  </ol>

  <p class="note">
    Tu depósito quedará en revisión administrativa hasta que se valide el comprobante.
    El saldo no se acredita de forma automática.
  </p>

  <div class="footer">PALENQUE · Ficha generada el {{ now()->format('d/m/Y H:i') }} · Documento informativo</div>
</body>
</html>
