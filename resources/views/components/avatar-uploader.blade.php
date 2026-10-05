@props([
    'name' => 'avatar',
    'currentAvatarUrl' => null,
    'currentInitials' => '?',
    'allowRemove' => false,
])

<div class="avatar-uploader-component" id="uploader-{{ $name }}">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;padding:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
        <!-- Avatar Preview Area -->
        <div style="position:relative;width:96px;height:96px;flex-shrink:0;">
            <div id="{{ $name }}-preview-container"
                 style="width:96px;height:96px;border-radius:50%;overflow:hidden;background:#e0f2fe;color:#0369a1;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:750;box-shadow:0 0 0 3px #ffffff, 0 2px 8px rgba(0,0,0,0.08);border:1px solid #bae6fd;">
                <img id="{{ $name }}-preview-img"
                     src="{{ $currentAvatarUrl ?? '' }}"
                     alt="Avatar Preview"
                     style="width:100%;height:100%;object-fit:cover;{{ $currentAvatarUrl ? 'display:block;' : 'display:none;' }}">
                <span id="{{ $name }}-preview-initials"
                      style="{{ $currentAvatarUrl ? 'display:none;' : 'display:inline-flex;' }}">
                    {{ $currentInitials ?: '?' }}
                </span>
            </div>
        </div>

        <!-- Controls & Crop / Upload Actions -->
        <div style="flex:1;min-width:240px;">
            <div style="margin-bottom:8px;">
                <strong style="display:block;font-size:14px;color:#1e293b;font-weight:700;">Profile Picture</strong>
                <span style="font-size:12px;color:#64748b;">Supported: JPEG, PNG, WebP (Max 5MB). Photo preview and circular crop tools available.</span>
            </div>

            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="file"
                       id="{{ $name }}-file-input"
                       name="{{ $name }}"
                       accept="image/png,image/jpeg,image/webp"
                       style="display:none;">

                <!-- Hidden field for cropped Base64 image payload -->
                <input type="hidden"
                       id="{{ $name }}-cropped-input"
                       name="{{ $name }}_cropped"
                       value="">

                @if($allowRemove)
                    <!-- Hidden field for remove avatar flag -->
                    <input type="hidden"
                           id="{{ $name }}-remove-input"
                           name="remove_{{ $name }}"
                           value="0">
                @endif

                <button type="button"
                        class="secondary-button"
                        onclick="document.getElementById('{{ $name }}-file-input').click()"
                        style="min-height:36px;padding:6px 14px;font-size:12px;display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                    <span>📷</span>
                    <span id="{{ $name }}-upload-btn-text">{{ $currentAvatarUrl ? 'Change Photo' : 'Upload Photo' }}</span>
                </button>

                <button type="button"
                        id="{{ $name }}-crop-btn"
                        class="secondary-button"
                        style="min-height:36px;padding:6px 14px;font-size:12px;display:none;align-items:center;gap:6px;cursor:pointer;"
                        onclick="openCropperModal_{{ $name }}()">
                    <span>✂</span>
                    <span>Adjust / Crop</span>
                </button>

                @if($allowRemove)
                    <button type="button"
                            id="{{ $name }}-remove-btn"
                            class="secondary-button"
                            style="min-height:36px;padding:6px 14px;font-size:12px;color:#ef4444;border-color:#fecaca;{{ $currentAvatarUrl ? 'display:inline-flex;' : 'display:none;' }}align-items:center;gap:6px;cursor:pointer;"
                            onclick="removeAvatar_{{ $name }}()">
                        <span>🗑</span>
                        <span>Remove</span>
                    </button>
                @endif
            </div>

            <div id="{{ $name }}-error-msg" style="display:none;color:#ef4444;font-size:12px;margin-top:6px;font-weight:600;"></div>
        </div>
    </div>

    <!-- Interactive Cropper & Resizer Modal -->
    <div id="{{ $name }}-cropper-modal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.7);z-index:9999;backdrop-filter:blur(3px);align-items:center;justify-content:center;padding:16px;">
        <div style="background:#ffffff;border-radius:16px;max-width:540px;width:100%;box-shadow:0 20px 40px rgba(0,0,0,0.25);overflow:hidden;border:1px solid #e2e8f0;">
            <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;">
                <h3 style="margin:0;font-size:16px;font-weight:750;color:#0f172a;">Adjust &amp; Crop Avatar</h3>
                <button type="button" onclick="closeCropperModal_{{ $name }}()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#64748b;line-height:1;">&times;</button>
            </div>

            <div style="padding:20px;">
                <p style="font-size:12px;color:#64748b;margin:0 0 14px;">Drag image to reposition, or use zoom and rotation sliders to frame your photo in the circle.</p>

                <!-- Cropper Canvas Container -->
                <div style="position:relative;width:100%;height:320px;background:#0f172a;border-radius:12px;overflow:hidden;display:flex;align-items:center;justify-content:center;cursor:grab;"
                     id="{{ $name }}-canvas-container">
                    <canvas id="{{ $name }}-cropper-canvas" width="320" height="320" style="display:block;max-width:100%;max-height:100%;"></canvas>
                    
                    <!-- Circular Mask Overlay -->
                    <div style="position:absolute;inset:0;pointer-events:none;border-radius:12px;box-shadow:0 0 0 9999px rgba(15,23,42,0.65);width:220px;height:220px;top:50%;left:50%;transform:translate(-50%, -50%);border:2px dashed rgba(255,255,255,0.85);border-radius:50%;"></div>
                </div>

                <!-- Sliders Controls -->
                <div style="margin-top:16px;display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div>
                        <label style="display:flex;justify-content:space-between;font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">
                            <span>Zoom</span>
                            <span id="{{ $name }}-zoom-val">100%</span>
                        </label>
                        <input type="range" id="{{ $name }}-zoom-slider" min="50" max="300" value="100" style="width:100%;">
                    </div>
                    <div>
                        <label style="display:flex;justify-content:space-between;font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">
                            <span>Rotation</span>
                            <span id="{{ $name }}-rot-val">0°</span>
                        </label>
                        <input type="range" id="{{ $name }}-rot-slider" min="-180" max="180" value="0" style="width:100%;">
                    </div>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;padding-top:12px;border-top:1px solid #f1f5f9;">
                    <button type="button" onclick="resetCropParams_{{ $name }}()" class="secondary-button" style="padding:6px 12px;font-size:11px;">
                        ↺ Reset adjustments
                    </button>
                    <div style="display:flex;gap:8px;">
                        <button type="button" onclick="closeCropperModal_{{ $name }}()" class="secondary-button" style="padding:7px 16px;font-size:12px;">
                            Cancel
                        </button>
                        <button type="button" onclick="applyCrop_{{ $name }}()" class="primary-button" style="padding:7px 18px;font-size:12px;">
                            Apply Crop
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var componentName = '{{ $name }}';
    var fileInput = document.getElementById(componentName + '-file-input');
    var croppedInput = document.getElementById(componentName + '-cropped-input');
    var removeInput = document.getElementById(componentName + '-remove-input');
    var previewImg = document.getElementById(componentName + '-preview-img');
    var previewInitials = document.getElementById(componentName + '-preview-initials');
    var cropBtn = document.getElementById(componentName + '-crop-btn');
    var removeBtn = document.getElementById(componentName + '-remove-btn');
    var errorMsg = document.getElementById(componentName + '-error-msg');
    var modal = document.getElementById(componentName + '-cropper-modal');
    var canvas = document.getElementById(componentName + '-cropper-canvas');
    var ctx = canvas ? canvas.getContext('2d') : null;
    var zoomSlider = document.getElementById(componentName + '-zoom-slider');
    var rotSlider = document.getElementById(componentName + '-rot-slider');
    var zoomVal = document.getElementById(componentName + '-zoom-val');
    var rotVal = document.getElementById(componentName + '-rot-val');
    var canvasContainer = document.getElementById(componentName + '-canvas-container');

    var rawImage = new Image();
    var currentImageSrc = '{{ $currentAvatarUrl ?? "" }}';
    var isImageLoaded = false;

    // Crop transform state
    var scale = 1.0;
    var rotation = 0;
    var offsetX = 0;
    var offsetY = 0;
    var isDragging = false;
    var dragStartX = 0;
    var dragStartY = 0;

    if (currentImageSrc) {
        rawImage.src = currentImageSrc;
        rawImage.crossOrigin = 'anonymous';
        rawImage.onload = function() {
            isImageLoaded = true;
            if (cropBtn) cropBtn.style.display = 'inline-flex';
        };
    }

    fileInput.addEventListener('change', function(e) {
        var file = e.target.files[0];
        if (!file) return;

        // Size limit: 5MB
        if (file.size > 5 * 1024 * 1024) {
            showError('File exceeds the maximum limit of 5MB.');
            fileInput.value = '';
            return;
        }

        var validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            showError('Please select a valid image (JPEG, PNG, or WebP).');
            fileInput.value = '';
            return;
        }

        hideError();
        if (removeInput) removeInput.value = '0';

        var reader = new FileReader();
        reader.onload = function(evt) {
            rawImage = new Image();
            rawImage.onload = function() {
                isImageLoaded = true;
                resetCropParams();
                // Update instant preview
                previewImg.src = rawImage.src;
                previewImg.style.display = 'block';
                if (previewInitials) previewInitials.style.display = 'none';
                if (cropBtn) cropBtn.style.display = 'inline-flex';
                if (removeBtn) removeBtn.style.display = 'inline-flex';
                // Open cropper immediately so user can easily crop/center avatar
                openCropperModal();
            };
            rawImage.src = evt.target.result;
        };
        reader.readAsDataURL(file);
    });

    function showError(msg) {
        if (errorMsg) {
            errorMsg.textContent = msg;
            errorMsg.style.display = 'block';
        }
    }

    function hideError() {
        if (errorMsg) {
            errorMsg.style.display = 'none';
        }
    }

    function resetCropParams() {
        scale = 1.0;
        rotation = 0;
        offsetX = 0;
        offsetY = 0;
        if (zoomSlider) zoomSlider.value = 100;
        if (rotSlider) rotSlider.value = 0;
        if (zoomVal) zoomVal.textContent = '100%';
        if (rotVal) rotVal.textContent = '0°';
        renderCanvas();
    }
    window['resetCropParams_' + componentName] = resetCropParams;

    function renderCanvas() {
        if (!ctx || !isImageLoaded) return;
        var cw = canvas.width;
        var ch = canvas.height;

        ctx.clearRect(0, 0, cw, ch);
        ctx.save();

        // Translate to center
        ctx.translate(cw / 2 + offsetX, ch / 2 + offsetY);
        ctx.rotate((rotation * Math.PI) / 180);

        // Calculate aspect fit scale
        var fitScale = Math.max(cw / rawImage.width, ch / rawImage.height);
        var finalScale = fitScale * scale;

        ctx.scale(finalScale, finalScale);
        ctx.drawImage(rawImage, -rawImage.width / 2, -rawImage.height / 2);

        ctx.restore();
    }

    function openCropperModal() {
        if (!isImageLoaded) return;
        if (modal) {
            modal.style.display = 'flex';
            renderCanvas();
        }
    }
    window['openCropperModal_' + componentName] = openCropperModal;

    function closeCropperModal() {
        if (modal) modal.style.display = 'none';
    }
    window['closeCropperModal_' + componentName] = closeCropperModal;

    if (zoomSlider) {
        zoomSlider.addEventListener('input', function() {
            scale = parseFloat(this.value) / 100;
            if (zoomVal) zoomVal.textContent = Math.round(scale * 100) + '%';
            renderCanvas();
        });
    }

    if (rotSlider) {
        rotSlider.addEventListener('input', function() {
            rotation = parseInt(this.value, 10);
            if (rotVal) rotVal.textContent = rotation + '°';
            renderCanvas();
        });
    }

    // Drag to reposition
    if (canvasContainer) {
        canvasContainer.addEventListener('mousedown', function(e) {
            isDragging = true;
            dragStartX = e.clientX - offsetX;
            dragStartY = e.clientY - offsetY;
            canvasContainer.style.cursor = 'grabbing';
        });

        window.addEventListener('mousemove', function(e) {
            if (!isDragging) return;
            offsetX = e.clientX - dragStartX;
            offsetY = e.clientY - dragStartY;
            renderCanvas();
        });

        window.addEventListener('mouseup', function() {
            if (isDragging) {
                isDragging = false;
                if (canvasContainer) canvasContainer.style.cursor = 'grab';
            }
        });

        // Touch support for mobile / tablets
        canvasContainer.addEventListener('touchstart', function(e) {
            if (e.touches.length === 1) {
                isDragging = true;
                dragStartX = e.touches[0].clientX - offsetX;
                dragStartY = e.touches[0].clientY - offsetY;
            }
        }, { passive: true });

        window.addEventListener('touchmove', function(e) {
            if (!isDragging || e.touches.length !== 1) return;
            offsetX = e.touches[0].clientX - dragStartX;
            offsetY = e.touches[0].clientY - dragStartY;
            renderCanvas();
        }, { passive: true });

        window.addEventListener('touchend', function() {
            isDragging = false;
        });
    }

    function applyCrop() {
        if (!ctx || !isImageLoaded) return;

        // Render circular / square high-resolution crop (256x256)
        var exportCanvas = document.createElement('canvas');
        exportCanvas.width = 256;
        exportCanvas.height = 256;
        var expCtx = exportCanvas.getContext('2d');

        var maskSize = 220; // Size of circular overlay relative to 320px canvas
        var scaleRatio = 256 / maskSize;

        expCtx.save();
        expCtx.translate(128 + (offsetX * scaleRatio), 128 + (offsetY * scaleRatio));
        expCtx.rotate((rotation * Math.PI) / 180);

        var fitScale = Math.max(canvas.width / rawImage.width, canvas.height / rawImage.height);
        var finalScale = fitScale * scale * scaleRatio;

        expCtx.scale(finalScale, finalScale);
        expCtx.drawImage(rawImage, -rawImage.width / 2, -rawImage.height / 2);
        expCtx.restore();

        var croppedDataUrl = exportCanvas.toDataURL('image/jpeg', 0.92);
        if (croppedInput) {
            croppedInput.value = croppedDataUrl;
        }

        // Update preview
        previewImg.src = croppedDataUrl;
        previewImg.style.display = 'block';
        if (previewInitials) previewInitials.style.display = 'none';
        if (removeBtn) removeBtn.style.display = 'inline-flex';

        closeCropperModal();
    }
    window['applyCrop_' + componentName] = applyCrop;

    function removeAvatar() {
        if (confirm('Remove profile picture and revert to initials?')) {
            if (fileInput) fileInput.value = '';
            if (croppedInput) croppedInput.value = '';
            if (removeInput) removeInput.value = '1';
            previewImg.src = '';
            previewImg.style.display = 'none';
            if (previewInitials) previewInitials.style.display = 'inline-flex';
            if (cropBtn) cropBtn.style.display = 'none';
            if (removeBtn) removeBtn.style.display = 'none';
            isImageLoaded = false;
        }
    }
    window['removeAvatar_' + componentName] = removeAvatar;
})();
</script>
