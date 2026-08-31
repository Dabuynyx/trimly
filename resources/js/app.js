const setupTimezoneComboboxes = () => {
    document.querySelectorAll('[data-timezone-combobox]').forEach((combobox) => {
        if (combobox.dataset.enhanced === 'true') {
            return;
        }

        const searchInput = combobox.querySelector('[data-timezone-input]');
        const nativeSelect = combobox.querySelector('[data-timezone-value]');
        const listbox = combobox.querySelector('[data-timezone-options]');
        const emptyState = combobox.querySelector('[data-timezone-empty]');
        const options = Array.from(combobox.querySelectorAll('[data-timezone-option]'));
        const form = combobox.closest('form');

        if (!searchInput || !nativeSelect || !listbox || !emptyState || !options.length) {
            return;
        }

        let activeIndex = -1;

        const visibleOptions = () => options.filter((option) => !option.hidden);

        const selectedOption = () => nativeSelect.options[nativeSelect.selectedIndex];

        const setActiveOption = (index) => {
            const availableOptions = visibleOptions();

            options.forEach((option) => option.classList.remove('is-active'));
            activeIndex = Math.max(-1, Math.min(index, availableOptions.length - 1));

            if (activeIndex < 0) {
                searchInput.removeAttribute('aria-activedescendant');
                return;
            }

            const option = availableOptions[activeIndex];
            option.classList.add('is-active');
            searchInput.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        };

        const closeListbox = () => {
            combobox.dataset.open = 'false';
            searchInput.setAttribute('aria-expanded', 'false');
            setActiveOption(-1);
        };

        const openListbox = () => {
            combobox.dataset.open = 'true';
            searchInput.setAttribute('aria-expanded', 'true');
        };

        const filterOptions = () => {
            const query = searchInput.value.trim().toLocaleLowerCase();
            let matchingOptions = 0;

            options.forEach((option) => {
                const matches = !query || option.dataset.label.toLocaleLowerCase().includes(query);
                option.hidden = !matches;
                option.setAttribute('aria-selected', option.dataset.value === nativeSelect.value ? 'true' : 'false');

                if (matches) {
                    matchingOptions += 1;
                }
            });

            emptyState.hidden = matchingOptions !== 0;
            setActiveOption(-1);
        };

        const selectTimezone = (option) => {
            nativeSelect.value = option.dataset.value;
            searchInput.value = option.dataset.label;
            searchInput.setCustomValidity('');
            nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
            closeListbox();
        };

        const findExactOption = () => {
            const query = searchInput.value.trim().toLocaleLowerCase();

            return options.find((option) => option.dataset.label.toLocaleLowerCase() === query);
        };

        const commitSearchValue = () => {
            const exactOption = findExactOption();

            if (!exactOption) {
                return false;
            }

            selectTimezone(exactOption);
            return true;
        };

        const syncSearchInput = () => {
            const currentOption = selectedOption();

            if (currentOption) {
                searchInput.value = currentOption.textContent.trim();
            }

            searchInput.setCustomValidity('');
            filterOptions();
        };

        searchInput.addEventListener('focus', () => {
            searchInput.select();
            openListbox();
            filterOptions();
        });

        searchInput.addEventListener('click', () => {
            openListbox();
            filterOptions();
        });

        searchInput.addEventListener('input', () => {
            searchInput.setCustomValidity('');
            openListbox();
            filterOptions();
        });

        searchInput.addEventListener('keydown', (event) => {
            const availableOptions = visibleOptions();

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                openListbox();
                setActiveOption(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                openListbox();
                setActiveOption(activeIndex <= 0 ? availableOptions.length - 1 : activeIndex - 1);
            } else if (event.key === 'Enter') {
                event.preventDefault();

                if (activeIndex >= 0) {
                    selectTimezone(availableOptions[activeIndex]);
                } else if (!commitSearchValue()) {
                    searchInput.setCustomValidity('Choose a timezone from the list.');
                }
            } else if (event.key === 'Escape') {
                event.preventDefault();
                syncSearchInput();
                closeListbox();
            } else if (event.key === 'Tab') {
                closeListbox();
            }
        });

        searchInput.addEventListener('blur', () => {
            window.setTimeout(() => {
                if (!combobox.contains(document.activeElement)) {
                    closeListbox();
                }
            }, 0);
        });

        listbox.addEventListener('mousedown', (event) => {
            const option = event.target.closest('[data-timezone-option]');

            if (option) {
                event.preventDefault();
            }
        });

        listbox.addEventListener('click', (event) => {
            const option = event.target.closest('[data-timezone-option]');

            if (option) {
                selectTimezone(option);
                searchInput.focus();
            }
        });

        if (form) {
            form.addEventListener('submit', (event) => {
                const currentOption = selectedOption();
                const currentLabel = currentOption?.textContent.trim() ?? '';

                if (searchInput.value.trim() !== currentLabel && !commitSearchValue()) {
                    event.preventDefault();
                    searchInput.setCustomValidity('Choose a timezone from the list.');
                    openListbox();
                    filterOptions();
                    searchInput.focus();
                }
            });
        }

        nativeSelect.addEventListener('change', syncSearchInput);
        document.addEventListener('click', (event) => {
            if (!combobox.contains(event.target)) {
                closeListbox();
            }
        });

        combobox.dataset.enhanced = 'true';
        combobox.dataset.open = 'false';
        nativeSelect.setAttribute('aria-hidden', 'true');
        nativeSelect.tabIndex = -1;
        searchInput.setAttribute('aria-expanded', 'false');
        syncSearchInput();
    });
};

const setupFeatureBulkControls = () => {
    document.querySelectorAll('[data-feature-controls]').forEach((controls) => {
        if (controls.dataset.enhanced === 'true') {
            return;
        }

        const form = controls.closest('form');
        const checkboxes = form ? Array.from(form.querySelectorAll('input[name="features[]"]')) : [];
        const selectAllButton = controls.querySelector('[data-features-select-all]');
        const clearButton = controls.querySelector('[data-features-clear]');
        const count = controls.querySelector('[data-feature-selection-count]');

        if (!checkboxes.length || !selectAllButton || !clearButton || !count) {
            return;
        }

        const syncControls = () => {
            const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;

            count.textContent = `${selectedCount} of ${checkboxes.length} enabled`;
            selectAllButton.disabled = selectedCount === checkboxes.length;
            clearButton.disabled = selectedCount === 0;
        };

        const setAllFeatures = (enabled) => {
            checkboxes.forEach((checkbox) => {
                if (checkbox.checked !== enabled) {
                    checkbox.checked = enabled;
                    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });

            syncControls();
        };

        selectAllButton.addEventListener('click', () => setAllFeatures(true));
        clearButton.addEventListener('click', () => setAllFeatures(false));
        checkboxes.forEach((checkbox) => checkbox.addEventListener('change', syncControls));

        controls.dataset.enhanced = 'true';
        syncControls();
    });
};

const setupInteractiveControls = () => {
    setupTimezoneComboboxes();
    setupFeatureBulkControls();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupInteractiveControls);
} else {
    setupInteractiveControls();
}
