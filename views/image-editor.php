<dialog id="image-editor" class="image-editor" aria-labelledby="image-editor-title" aria-describedby="image-editor-help">
    <h2 id="image-editor-title">Ajusta tu imagen</h2>
    <p id="image-editor-help" class="muted">Arrastra la imagen o usa los controles para elegir el encuadre.</p>
    <canvas id="crop-canvas" width="500" height="500" aria-label="Vista previa del recorte"></canvas>
    <div class="crop-controls">
        <label>Zoom<input id="crop-zoom" type="range" min="1" max="4" step="0.01" value="1"></label>
        <label>Posición horizontal<input id="crop-x" type="range" min="0" max="100" step="0.1" value="50"></label>
        <label>Posición vertical<input id="crop-y" type="range" min="0" max="100" step="0.1" value="50"></label>
    </div>
    <p id="crop-status" class="muted" role="status"></p>
    <div class="actions"><button type="button" id="crop-apply">Usar recorte</button><button type="button" id="crop-cancel" class="secondary">Cancelar</button></div>
</dialog>
