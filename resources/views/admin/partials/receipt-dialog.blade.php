<dialog class="admin-dialog receipt-dialog" id="receipt-dialog" aria-labelledby="receipt-dialog-title">
  <div class="modal-head"><div><h3 id="receipt-dialog-title">Comprobante</h3><p id="receipt-dialog-name">Archivo adjunto</p></div><button class="modal-close" type="button" data-close-receipt aria-label="Cerrar">✕</button></div>
  <div class="receipt-viewer">
    <img id="receipt-image" alt="Comprobante" hidden>
    <iframe id="receipt-frame" title="Comprobante PDF" hidden></iframe>
  </div>
  <div class="form-actions">
    <a class="button button-outline" id="receipt-open" href="#" target="_blank" rel="noopener">Abrir en nueva pestaña</a>
    <button class="button button-outline" type="button" data-close-receipt>Cerrar</button>
  </div>
</dialog>
