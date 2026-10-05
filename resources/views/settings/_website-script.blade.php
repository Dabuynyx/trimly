<script>
    // Tab switching and persistence
    function switchBuilderTab(tabKey, btn) {
        document.querySelectorAll('.builder-tab-btn').forEach(function(b) {
            b.classList.remove('active');
        });
        document.querySelectorAll('.builder-tab-pane').forEach(function(p) {
            p.classList.remove('active');
        });

        if (!btn) {
            btn = document.querySelector('.builder-tab-btn[data-tab="' + tabKey + '"]');
        }

        if (btn) {
            btn.classList.add('active');
        }

        var targetPane = document.getElementById('tab-' + tabKey);
        if (targetPane) {
            targetPane.classList.add('active');
        }

        try {
            localStorage.setItem('trimly_website_active_tab', tabKey);
        } catch (e) {}

        var tabInput = document.getElementById('active-builder-tab-input');
        if (tabInput) {
            tabInput.value = tabKey;
        }
    }

    // Device preview mode switcher
    function setDevicePreviewMode(mode, btn) {
        document.querySelectorAll('.device-preview-btn').forEach(function(b) {
            b.classList.remove('active');
            b.style.background = 'transparent';
            b.style.color = '#64748b';
            b.style.boxShadow = 'none';
        });
        if (btn) {
            btn.classList.add('active');
            btn.style.background = '#ffffff';
            btn.style.color = '#0f172a';
            btn.style.boxShadow = '0 1px 2px rgba(0,0,0,0.06)';
        }

        var formPane = document.getElementById('website-settings-form');
        if (formPane) {
            if (mode === 'mobile') {
                formPane.style.maxWidth = '390px';
                formPane.style.margin = '0 auto';
                formPane.style.transition = 'max-width 0.25s ease';
                showBuilderToast('Mobile view simulated (390px)', 'info');
            } else if (mode === 'tablet') {
                formPane.style.maxWidth = '768px';
                formPane.style.margin = '0 auto';
                formPane.style.transition = 'max-width 0.25s ease';
                showBuilderToast('Tablet view simulated (768px)', 'info');
            } else {
                formPane.style.maxWidth = '100%';
                formPane.style.margin = '0';
                formPane.style.transition = 'max-width 0.25s ease';
                showBuilderToast('Desktop full view restored', 'info');
            }
        }
    }

    // Initialize tab from localStorage or default
    document.addEventListener('DOMContentLoaded', function() {
        var savedTab = null;
        try {
            savedTab = localStorage.getItem('trimly_website_active_tab');
        } catch (e) {}

        if (savedTab && document.getElementById('tab-' + savedTab)) {
            var tabBtn = document.querySelector('.builder-tab-btn[data-tab="' + savedTab + '"]');
            if (tabBtn) {
                switchBuilderTab(savedTab, tabBtn);
            }
        }
    });

    function selectTemplate(templateName, cardElement) {
        document.querySelectorAll('.template-card').forEach(function(c) {
            c.classList.remove('selected');
        });
        cardElement.classList.add('selected');
        var radio = cardElement.querySelector('input[type="radio"]');
        if (radio) {
            radio.checked = true;
        }

        // Apply harmonious preset colors and typography for selected template
        var presets = {
            'classic': {
                primary: '#5b4bff',
                secondary: '#4939e8',
                accent: '#efedff',
                bg: '#ffffff',
                font: 'inter',
                button: 'rounded'
            },
            'luxury': {
                primary: '#d97706',
                secondary: '#b45309',
                accent: '#26221c',
                bg: '#090a0f',
                font: 'playfair',
                button: 'square'
            },
            'vintage': {
                primary: '#92400e',
                secondary: '#78350f',
                accent: '#f5eee1',
                bg: '#fcf9f2',
                font: 'serif',
                button: 'rounded'
            }
        };

        var preset = presets[templateName];
        if (preset) {
            var primaryInput = document.getElementById('primary_color');
            if (primaryInput) {
                primaryInput.value = preset.primary;
                if (primaryInput.previousElementSibling) primaryInput.previousElementSibling.value = preset.primary;
            }
            var secondaryInput = document.getElementById('secondary_color');
            if (secondaryInput) {
                secondaryInput.value = preset.secondary;
                if (secondaryInput.previousElementSibling) secondaryInput.previousElementSibling.value = preset.secondary;
            }
            var accentInput = document.getElementById('accent_color');
            if (accentInput) {
                accentInput.value = preset.accent;
                if (accentInput.previousElementSibling) accentInput.previousElementSibling.value = preset.accent;
            }
            var bgInput = document.getElementById('background_color');
            if (bgInput) {
                bgInput.value = preset.bg;
                if (bgInput.previousElementSibling) bgInput.previousElementSibling.value = preset.bg;
            }
            var fontSelect = document.getElementById('font_family');
            if (fontSelect && preset.font) {
                fontSelect.value = preset.font;
            }
            var btnSelect = document.getElementById('button_style');
            if (btnSelect && preset.button) {
                btnSelect.value = preset.button;
            }
            showBuilderToast('Template styling and color palette applied! Click Save to apply.', 'info');
        }
    }

    // Interactive Section Ordering Logic (Tab 5)
    function moveSectionCard(sectionKey, delta) {
        var container = document.getElementById('section-reorder-container');
        if (!container) return;

        var cards = Array.from(container.querySelectorAll('.section-reorder-card'));
        var currentIndex = cards.findIndex(function(c) { return c.getAttribute('data-key') === sectionKey; });
        if (currentIndex === -1) return;

        var targetIndex = currentIndex + delta;
        if (targetIndex < 0 || targetIndex >= cards.length) return;

        var targetCard = cards[targetIndex];
        var currentCard = cards[currentIndex];

        if (delta < 0) {
            container.insertBefore(currentCard, targetCard);
        } else {
            container.insertBefore(currentCard, targetCard.nextSibling);
        }

        updateSectionOrderUI();
        showBuilderToast('Section sequence updated! Click Save to publish.', 'info');
    }

    function updateSectionOrderUI() {
        var container = document.getElementById('section-reorder-container');
        if (!container) return;

        var cards = Array.from(container.querySelectorAll('.section-reorder-card'));
        var newOrder = [];

        cards.forEach(function(card, idx) {
            var key = card.getAttribute('data-key');
            newOrder.push(key);

            var rankSpan = card.querySelector('.section-order-rank');
            if (rankSpan) {
                rankSpan.textContent = idx + 1;
            }

            var upBtn = card.querySelector('.btn-order-up');
            if (upBtn) upBtn.disabled = (idx === 0);

            var downBtn = card.querySelector('.btn-order-down');
            if (downBtn) downBtn.disabled = (idx === cards.length - 1);
        });

        var hiddenInput = document.getElementById('sections_order_input');
        if (hiddenInput) {
            hiddenInput.value = newOrder.join(',');
        }
    }

    function resetSectionOrder() {
        var defaultOrder = ['reviews', 'services', 'gallery', 'team', 'about', 'contact'];
        var container = document.getElementById('section-reorder-container');
        if (!container) return;

        defaultOrder.forEach(function(key) {
            var card = container.querySelector('.section-reorder-card[data-key="' + key + '"]');
            if (card) {
                container.appendChild(card);
            }
        });

        updateSectionOrderUI();
        showBuilderToast('Section sequence reset to default order. Click Save to persist.', 'info');
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateSectionOrderUI();
    });

    function triggerDirectUpload(collection) {
        var collectionInput = document.getElementById('media-collection-input');
        if (collectionInput) {
            collectionInput.value = collection;
        }
        var fileInput = document.getElementById('media-file-input');
        if (fileInput) {
            fileInput.value = ''; // Reset file input so re-uploading same file triggers change
            fileInput.click();
        }
    }

    // Toast notification helper
    function showBuilderToast(message, type) {
        type = type || 'success';
        var toast = document.getElementById('builder-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'builder-toast';
            toast.style.position = 'fixed';
            toast.style.bottom = '24px';
            toast.style.right = '24px';
            toast.style.zIndex = '9999';
            toast.style.padding = '12px 20px';
            toast.style.borderRadius = '10px';
            toast.style.fontSize = '13.5px';
            toast.style.fontWeight = '600';
            toast.style.display = 'flex';
            toast.style.alignItems = 'center';
            toast.style.gap = '8px';
            toast.style.boxShadow = '0 10px 25px rgba(0,0,0,0.15)';
            toast.style.transition = 'all 0.25s ease';
            document.body.appendChild(toast);
        }

        if (type === 'success') {
            toast.style.background = '#0f172a';
            toast.style.color = '#ffffff';
            toast.style.border = '1px solid #334155';
            toast.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>' + message;
        } else if (type === 'error') {
            toast.style.background = '#7f1d1d';
            toast.style.color = '#ffffff';
            toast.style.border = '1px solid #991b1b';
            toast.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fca5a5" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>' + message;
        } else {
            toast.style.background = '#1e293b';
            toast.style.color = '#ffffff';
            toast.style.border = '1px solid #475569';
            toast.innerHTML = message;
        }

        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';

        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
        }, 3500);
    }

    // Asynchronous image upload preventing page reload and scroll jumps
    function submitMediaUpload() {
        var uploadForm = document.getElementById('media-upload-form');
        var fileInput = document.getElementById('media-file-input');
        var collectionInput = document.getElementById('media-collection-input');
        if (!uploadForm || !fileInput || !fileInput.files || fileInput.files.length === 0) {
            return;
        }

        var collection = collectionInput ? collectionInput.value : 'gallery';
        var formData = new FormData(uploadForm);
        var uploadUrl = uploadForm.action;

        showBuilderToast('Uploading image...', 'info');

        fetch(uploadUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function(res) {
            if (!res.ok) {
                return res.json().then(function(err) { throw err; });
            }
            return res.json();
        })
        .then(function(data) {
            showBuilderToast('Image uploaded successfully!', 'success');

            // Handle dedicated fields
            if (collection === 'logo') {
                var logoInput = document.getElementById('logo_url');
                if (logoInput) logoInput.value = data.url;
                renderImagePreview('logo', data.url, 'Active Logo', 'Displayed in header navigation and footer');
            } else if (collection === 'favicon') {
                var favInput = document.getElementById('favicon_url');
                if (favInput) favInput.value = data.url;
                renderImagePreview('favicon', data.url, 'Browser Tab Icon', 'Displayed in browser tabs and bookmarks');
            } else if (collection === 'hero') {
                var heroInput = document.getElementById('hero_image_url');
                if (heroInput) heroInput.value = data.url;
                renderImagePreview('hero', data.url, 'Active Hero Photo', 'Featured in hero section or split display');
            } else if (collection === 'banner') {
                var bannerInput = document.getElementById('banner_image_url');
                if (bannerInput) bannerInput.value = data.url;
                renderImagePreview('banner', data.url, 'Active Banner Background', 'Applied as background when Banner layout is selected');
            } else if (collection === 'about') {
                var aboutInput = document.getElementById('about_image_url');
                if (aboutInput) aboutInput.value = data.url;
                renderImagePreview('about', data.url, 'Active Story Photo', 'Featured in the About Story section');
            } else if (collection === 'gallery') {
                // Prepend to gallery grid
                var galleryGrid = document.querySelector('.gallery-admin-grid');
                var emptyNotice = document.getElementById('gallery-empty-notice');
                if (emptyNotice) {
                    emptyNotice.remove();
                }

                if (!galleryGrid) {
                    var container = document.getElementById('gallery-items-container');
                    if (container) {
                        galleryGrid = document.createElement('div');
                        galleryGrid.className = 'gallery-admin-grid';
                        container.appendChild(galleryGrid);
                    }
                }

                var itemsToInsert = data.media_list || (data.media ? [data.media] : []);
                if (galleryGrid && itemsToInsert.length > 0) {
                    itemsToInsert.forEach(function(item) {
                        var newItem = document.createElement('div');
                        newItem.className = 'gallery-admin-item';
                        newItem.id = 'gallery-item-' + item.id;
                        newItem.dataset.id = item.id;
                        newItem.dataset.caption = item.caption || '';
                        newItem.dataset.alt = item.alt_text || '';
                        newItem.dataset.sort = item.sort_order || 0;
                        newItem.innerHTML = '<img src="' + item.url + '" alt="' + (item.caption || 'Gallery Image') + '">' +
                            '<div class="gallery-admin-item-actions">' +
                                '<button type="button" class="btn-gallery-use" onclick="openMediaEditModal(' + item.id + ', \'' + (item.caption ? item.caption.replace(/'/g, "\\'") : '') + '\', \'' + (item.alt_text ? item.alt_text.replace(/'/g, "\\'") : '') + '\', ' + (item.sort_order || 0) + ')" title="Edit Caption / SEO Alt Text">Edit</button>' +
                                '<button type="button" class="btn-gallery-use" onclick="useGalleryImage(\'' + item.url + '\')" title="Use in Hero/Banner/Logo/About">Use In...</button>' +
                                '<button type="button" class="gallery-admin-item-delete" onclick="deleteMediaItem(' + item.id + ')">Delete</button>' +
                            '</div>';
                        galleryGrid.insertBefore(newItem, galleryGrid.firstChild);
                    });

                    var countSpan = document.getElementById('gallery-count-badge');
                    if (countSpan) {
                        var current = parseInt(countSpan.textContent.replace(/[^0-9]/g, '')) || 0;
                        countSpan.textContent = '(' + (current + itemsToInsert.length) + ')';
                    }
                }
            }

            // If modal is open, refresh modal media list
            var modal = document.getElementById('media-picker-modal');
            if (modal && modal.classList.contains('active')) {
                loadMediaLibrary();
            }
        })
        .catch(function(err) {
            var msg = (err && err.message) ? err.message : 'Failed to upload image. Please ensure size is under 5MB.';
            showBuilderToast(msg, 'error');
        });
    }

    // Media Edit Metadata functions
    function openMediaEditModal(mediaId, caption, altText, sortOrder) {
        var modal = document.getElementById('media-edit-modal');
        var idInput = document.getElementById('media-edit-id');
        var captionInput = document.getElementById('media-edit-caption');
        var altInput = document.getElementById('media-edit-alt');
        var sortInput = document.getElementById('media-edit-sort');

        if (idInput) idInput.value = mediaId;
        if (captionInput) captionInput.value = caption || '';
        if (altInput) altInput.value = altText || '';
        if (sortInput) sortInput.value = sortOrder || 0;

        if (modal) {
            modal.classList.add('active');
            modal.style.display = 'flex';
        }
    }

    function closeMediaEditModal() {
        var modal = document.getElementById('media-edit-modal');
        if (modal) {
            modal.classList.remove('active');
            modal.style.display = 'none';
        }
    }

    function submitMediaEdit(event) {
        event.preventDefault();
        var mediaId = document.getElementById('media-edit-id').value;
        var caption = document.getElementById('media-edit-caption').value;
        var altText = document.getElementById('media-edit-alt').value;
        var sortOrder = document.getElementById('media-edit-sort').value;
        var btn = document.getElementById('btn-save-media-edit');

        if (!mediaId) return;

        if (btn) btn.disabled = true;

        var isWorkspace = window.location.pathname.startsWith('/workspace');
        var updateUrl = isWorkspace 
            ? '/workspace/settings/website/media/' + mediaId 
            : '/settings/website/media/' + mediaId;

        var formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'PUT');
        formData.append('caption', caption);
        formData.append('alt_text', altText);
        formData.append('sort_order', sortOrder);

        fetch(updateUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function(res) {
            if (!res.ok) return res.json().then(function(err) { throw err; });
            return res.json();
        })
        .then(function(data) {
            showBuilderToast('Image details updated successfully!', 'success');
            var itemElem = document.getElementById('gallery-item-' + mediaId);
            if (itemElem) {
                itemElem.dataset.caption = caption;
                itemElem.dataset.alt = altText;
                itemElem.dataset.sort = sortOrder;
                var img = itemElem.querySelector('img');
                if (img) img.alt = caption || 'Gallery Image';
            }
            closeMediaEditModal();
        })
        .catch(function(err) {
            showBuilderToast('Failed to update image details.', 'error');
        })
        .finally(function() {
            if (btn) btn.disabled = false;
        });
    }

    // Helper to render or update single preview boxes
    function renderImagePreview(type, url, title, desc) {
        var wrapper = document.getElementById('preview-' + type + '-box');
        var container = document.getElementById('preview-' + type + '-container');

        if (!wrapper && container) {
            wrapper = document.createElement('div');
            wrapper.id = 'preview-' + type + '-box';
            wrapper.className = 'image-preview-wrapper';
            container.appendChild(wrapper);
        }

        if (wrapper) {
            wrapper.style.display = 'flex';
            wrapper.innerHTML = '<img src="' + url + '" class="image-preview-thumb" alt="' + title + '">' +
                '<div style="flex:1">' +
                    '<strong style="font-size:12.5px;color:#0f172a;display:block">' + title + '</strong>' +
                    '<div style="font-size:11px;color:#64748b">' + desc + '</div>' +
                '</div>' +
                '<button type="button" onclick="removeImageField(\'' + type + '\')" class="btn btn-secondary" style="height:32px;padding:0 10px;font-size:12px;border-radius:6px;color:#dc2626">' +
                    'Remove' +
                '</button>';
        }
    }

    // Robust Image Removal
    function removeImageField(type) {
        var inputIdMap = {
            'logo': 'logo_url',
            'favicon': 'favicon_url',
            'hero': 'hero_image_url',
            'banner': 'banner_image_url',
            'about': 'about_image_url'
        };

        var inputId = inputIdMap[type] || (type + '_url');
        var input = document.getElementById(inputId);
        if (input) {
            input.value = '';
        }

        var preview = document.getElementById('preview-' + type + '-box');
        if (preview) {
            preview.style.display = 'none';
            preview.innerHTML = '';
        }

        showBuilderToast('Image removed. Click Save to persist changes.', 'info');
    }

    function clearField(fieldId) {
        var input = document.getElementById(fieldId);
        if (input) {
            input.value = '';
        }
        // If there's an associated preview, hide it
        var type = fieldId.replace('_url', '').replace('_image', '');
        var preview = document.getElementById('preview-' + type + '-box');
        if (preview) {
            preview.style.display = 'none';
            preview.innerHTML = '';
        }
    }

    // Allow user to use a gallery image in Hero, Banner, or Logo
    function useGalleryImage(url) {
        var target = prompt('Where would you like to use this image?\nType: hero, banner, logo, or favicon:');
        if (!target) return;
        target = target.toLowerCase().trim();

        if (target === 'hero') {
            document.getElementById('hero_image_url').value = url;
            renderImagePreview('hero', url, 'Active Hero Photo', 'Featured in hero section or split display');
            switchBuilderTab('hero');
            showBuilderToast('Image set as Hero showcase! Click Save to apply.', 'success');
        } else if (target === 'banner') {
            document.getElementById('banner_image_url').value = url;
            renderImagePreview('banner', url, 'Active Banner Background', 'Applied as background when Banner layout is selected');
            switchBuilderTab('hero');
            showBuilderToast('Image set as Banner background! Click Save to apply.', 'success');
        } else if (target === 'logo') {
            document.getElementById('logo_url').value = url;
            renderImagePreview('logo', url, 'Active Logo', 'Displayed in header navigation and footer');
            switchBuilderTab('branding');
            showBuilderToast('Image set as Shop Logo! Click Save to apply.', 'success');
        } else if (target === 'favicon') {
            document.getElementById('favicon_url').value = url;
            renderImagePreview('favicon', url, 'Browser Tab Icon', 'Displayed in browser tabs and bookmarks');
            switchBuilderTab('branding');
            showBuilderToast('Image set as Favicon! Click Save to apply.', 'success');
        } else {
            alert('Invalid choice. Please enter hero, banner, logo, or favicon.');
        }
    }

    // Asynchronous Save for all convenient save buttons
    function saveWebsiteSettings(triggerBtn) {
        var form = document.getElementById('website-settings-form');
        if (!form) return;

        // Button loading state
        var allSaveBtns = document.querySelectorAll('.builder-save-btn, .primary-button[type="submit"]');
        allSaveBtns.forEach(function(b) {
            b.disabled = true;
        });

        if (triggerBtn) {
            triggerBtn.dataset.originalText = triggerBtn.innerHTML;
            triggerBtn.innerHTML = '<span class="builder-spinner"></span> Saving...';
        }

        var formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function(res) {
            if (!res.ok) {
                return res.json().then(function(err) { throw err; });
            }
            return res.json();
        })
        .then(function(data) {
            showBuilderToast(data.message || 'Website settings saved successfully!', 'success');
        })
        .catch(function(err) {
            var msg = 'Failed to save settings. Please review form inputs.';
            if (err && err.errors) {
                var firstError = Object.values(err.errors)[0];
                if (firstError && firstError.length) {
                    msg = firstError[0];
                }
            } else if (err && err.message) {
                msg = err.message;
            }
            showBuilderToast(msg, 'error');
        })
        .finally(function() {
            allSaveBtns.forEach(function(b) {
                b.disabled = false;
            });
            if (triggerBtn && triggerBtn.dataset.originalText) {
                triggerBtn.innerHTML = triggerBtn.dataset.originalText;
            }
        });
    }

    // Delete media item asynchronously
    function deleteMediaItem(mediaId) {
        if (!confirm('Are you sure you want to delete this image?')) {
            return;
        }

        var isWorkspace = window.location.pathname.startsWith('/workspace');
        var deleteUrl = isWorkspace 
            ? '/workspace/settings/website/media/' + mediaId 
            : '/settings/website/media/' + mediaId;

        var formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'DELETE');

        fetch(deleteUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function(res) {
            if (!res.ok) {
                return res.json().then(function(err) { throw err; });
            }
            return res.json();
        })
        .then(function(data) {
            showBuilderToast('Image deleted successfully.', 'success');
            var itemElem = document.getElementById('gallery-item-' + mediaId);
            if (itemElem) {
                itemElem.remove();
            }

            var countSpan = document.getElementById('gallery-count-badge');
            if (countSpan) {
                var current = parseInt(countSpan.textContent.replace(/[^0-9]/g, '')) || 0;
                var updated = Math.max(0, current - 1);
                countSpan.textContent = '(' + updated + ')';
            }
        })
        .catch(function(err) {
            showBuilderToast('Failed to delete image.', 'error');
        });
    }

    // --- Unified Media Library Picker Modal Logic ---
    var activePickerTargetField = null;
    var activePickerType = null;
    var selectedMediaUrl = null;
    var selectedMediaId = null;
    var cachedMediaLibraryItems = [];

    function openMediaPickerModal(type, targetFieldId) {
        activePickerType = type;
        activePickerTargetField = targetFieldId;
        selectedMediaUrl = null;
        selectedMediaId = null;

        var modal = document.getElementById('media-picker-modal');
        var applyBtn = document.getElementById('media-picker-apply-btn');
        var infoText = document.getElementById('media-picker-selection-info');
        var searchInput = document.getElementById('media-picker-search');
        var filterSelect = document.getElementById('media-picker-filter');

        if (applyBtn) applyBtn.disabled = true;
        if (infoText) infoText.textContent = 'No image selected';
        if (searchInput) searchInput.value = '';
        if (filterSelect) {
            // Pre-select matching filter if available, or 'all'
            var match = Array.from(filterSelect.options).some(function(o) { return o.value === type; });
            filterSelect.value = match ? type : 'all';
        }

        if (modal) {
            modal.classList.add('active');
        }

        loadMediaLibrary();
    }

    function closeMediaPickerModal() {
        var modal = document.getElementById('media-picker-modal');
        if (modal) {
            modal.classList.remove('active');
        }
        activePickerTargetField = null;
        activePickerType = null;
        selectedMediaUrl = null;
        selectedMediaId = null;
    }

    function handleMediaModalBackdropClick(event) {
        if (event.target && event.target.id === 'media-picker-modal') {
            closeMediaPickerModal();
        }
    }

    function loadMediaLibrary() {
        var grid = document.getElementById('media-picker-grid');
        if (!grid) return;

        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:#64748b;font-size:13px"><span class="builder-spinner" style="margin-right:6px"></span> Loading media library...</div>';

        var isWorkspace = window.location.pathname.startsWith('/workspace');
        var mediaUrl = isWorkspace 
            ? '/workspace/settings/website/media' 
            : '/settings/website/media';

        fetch(mediaUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function(res) {
            if (!res.ok) throw new Error('Failed to load media list');
            return res.json();
        })
        .then(function(data) {
            cachedMediaLibraryItems = data.media || [];
            filterMediaLibrary();
        })
        .catch(function(err) {
            grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:30px 20px;color:#dc2626;font-size:13px">Could not load media library. Please refresh or try again.</div>';
        });
    }

    function filterMediaLibrary() {
        var searchInput = document.getElementById('media-picker-search');
        var filterSelect = document.getElementById('media-picker-filter');
        var query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        var collection = filterSelect ? filterSelect.value : 'all';

        var filtered = cachedMediaLibraryItems.filter(function(item) {
            var matchCategory = (collection === 'all') || (item.category === collection);
            var matchQuery = !query || 
                (item.filename && item.filename.toLowerCase().indexOf(query) !== -1) ||
                (item.alt_text && item.alt_text.toLowerCase().indexOf(query) !== -1);
            return matchCategory && matchQuery;
        });

        renderMediaGrid(filtered);
    }

    function renderMediaGrid(items) {
        var grid = document.getElementById('media-picker-grid');
        if (!grid) return;

        if (!items || items.length === 0) {
            grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:#64748b;font-size:13px">' +
                '<p style="margin:0 0 10px;font-weight:600;color:#334155">No images found</p>' +
                '<p style="margin:0 0 16px;color:#94a3b8;font-size:12px">Upload an image to your library to get started.</p>' +
                '<button type="button" onclick="triggerModalUpload()" class="btn btn-secondary" style="height:36px;padding:0 14px;border-radius:8px;font-size:12.5px">' +
                    'Upload Image Now' +
                '</button>' +
            '</div>';
            return;
        }

        var html = '';
        items.forEach(function(item) {
            var isSelected = (selectedMediaId === item.id);
            var placements = item.active_placements || [];
            var placementsHtml = '';
            if (placements.length > 0) {
                placementsHtml = '<div class="media-picker-card-badges">' +
                    placements.map(function(p) { return '<span class="media-badge">' + p + '</span>'; }).join('') +
                '</div>';
            }

            var cardClass = 'media-picker-card' + (isSelected ? ' selected' : '');
            var safeUrl = item.url ? item.url.replace(/"/g, '&quot;') : '';
            var safeName = item.filename ? item.filename.replace(/"/g, '&quot;') : 'Image';
            var safeSize = item.human_size || '';

            html += '<div class="' + cardClass + '" onclick="selectMediaCard(this, \'' + item.id + '\', \'' + safeUrl + '\', \'' + safeName + '\')">' +
                '<img src="' + safeUrl + '" alt="' + safeName + '" loading="lazy">' +
                placementsHtml +
                '<div class="media-picker-card-info">' +
                    '<div class="media-picker-card-title">' + safeName + '</div>' +
                    '<div class="media-picker-card-meta">' + safeSize + ' &bull; ' + (item.category || 'general') + '</div>' +
                '</div>' +
            '</div>';
        });

        grid.innerHTML = html;
    }

    function selectMediaCard(cardElement, mediaId, mediaUrl, filename) {
        document.querySelectorAll('.media-picker-card').forEach(function(c) {
            c.classList.remove('selected');
        });
        cardElement.classList.add('selected');

        selectedMediaId = mediaId;
        selectedMediaUrl = mediaUrl;

        var applyBtn = document.getElementById('media-picker-apply-btn');
        if (applyBtn) {
            applyBtn.disabled = false;
        }

        var infoText = document.getElementById('media-picker-selection-info');
        if (infoText) {
            infoText.innerHTML = '<span style="color:#0f172a;font-weight:600">Selected:</span> ' + filename;
        }
    }

    function applySelectedMedia() {
        if (!selectedMediaUrl || !activePickerTargetField) {
            return;
        }

        var input = document.getElementById(activePickerTargetField);
        if (input) {
            input.value = selectedMediaUrl;
        }

        // Update preview based on target
        var type = activePickerType;
        if (type === 'logo') {
            renderImagePreview('logo', selectedMediaUrl, 'Active Logo', 'Displayed in header navigation and footer');
        } else if (type === 'favicon') {
            renderImagePreview('favicon', selectedMediaUrl, 'Browser Tab Icon', 'Displayed in browser tabs and bookmarks');
        } else if (type === 'hero') {
            renderImagePreview('hero', selectedMediaUrl, 'Active Hero Photo', 'Featured in hero section or split display');
        } else if (type === 'banner') {
            renderImagePreview('banner', selectedMediaUrl, 'Active Banner Background', 'Applied as background when Banner layout is selected');
        } else if (type === 'about') {
            renderImagePreview('about', selectedMediaUrl, 'Active Story Photo', 'Featured in the About Story section');
        }

        closeMediaPickerModal();
        showBuilderToast('Image applied! Click Save to persist changes.', 'success');
    }

    function triggerModalUpload() {
        var collection = activePickerType || 'gallery';
        triggerDirectUpload(collection);
    }
</script>
