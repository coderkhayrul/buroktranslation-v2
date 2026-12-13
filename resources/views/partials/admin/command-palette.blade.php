<!-- Command palette (Ctrl + K) — reuse on every admin page -->
<div class="modal fade" id="cmdPalette" tabindex="-1" aria-label="Search" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable cmd-dialog">
    <div class="modal-content cmd">
      <div class="cmd-input">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="cmdInput" placeholder="Search pages and actions" aria-label="Search pages and actions" autocomplete="off" role="combobox" aria-expanded="true" aria-controls="cmdList">
        <kbd>Esc</kbd>
      </div>
      <ul class="cmd-list list-unstyled" id="cmdList" role="listbox"></ul>
      <div class="cmd-foot"><span><kbd>↑</kbd><kbd>↓</kbd> to move</span><span><kbd>Enter</kbd> to open</span></div>
    </div>
  </div>
</div>
