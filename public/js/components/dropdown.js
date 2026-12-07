/**
 * Dropdown & Searchable Select Component
 * Handles standard menu dropdowns and modern searchable combobox selects.
 */
(function () {
    'use strict';

    const CHEVRON_SVG = '<svg class="searchable-select__chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
    const SEARCH_SVG = '<svg class="searchable-select__search-icon" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
    const CHECK_SVG = '<svg class="searchable-select__check" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';

    // 1. Standard Menu Dropdowns with optional search
    function initDropdownMenus() {
        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-dropdown-toggle]');
            const activeDropdowns = document.querySelectorAll('.dropdown--open');

            if (trigger) {
                event.preventDefault();
                const parent = trigger.closest('.dropdown');
                activeDropdowns.forEach((d) => {
                    if (d !== parent) {
                        d.classList.remove('dropdown--open');
                    }
                });
                if (parent) {
                    parent.classList.toggle('dropdown--open');
                    const searchInput = parent.querySelector('[data-dropdown-search]');
                    if (searchInput && parent.classList.contains('dropdown--open')) {
                        setTimeout(() => searchInput.focus(), 50);
                    }
                }
                return;
            }

            if (!event.target.closest('.dropdown__menu')) {
                activeDropdowns.forEach((d) => d.classList.remove('dropdown--open'));
            }
        });

        // Search inside menu dropdown
        document.addEventListener('input', (event) => {
            const searchInput = event.target.closest('[data-dropdown-search]');
            if (!searchInput) return;

            const dropdown = searchInput.closest('.dropdown');
            if (!dropdown) return;

            const query = searchInput.value.trim().toLowerCase();
            const items = dropdown.querySelectorAll('.dropdown__item');

            items.forEach((item) => {
                const text = item.textContent.trim().toLowerCase();
                if (!query || text.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    // 2. Searchable Select / Combobox Component
    function initSearchableSelects(rootElement) {
        const scope = rootElement || document;
        const selects = scope.querySelectorAll('select[data-searchable="true"], select[data-searchable], select.form-select');

        selects.forEach((select) => {
            if (select.dataset.searchableInitialized === 'true') {
                return;
            }

            // Honor explicit opt-out
            if (select.dataset.searchable === 'false' || select.getAttribute('data-searchable') === 'false') {
                return;
            }

            select.dataset.searchableInitialized = 'true';
            select.classList.add('searchable-select--hidden-native');

            // Prevent HTML5 invalid tooltip on hidden element
            select.addEventListener('invalid', (e) => {
                e.preventDefault();
                trigger.classList.add('searchable-select__trigger--error');
                trigger.focus();
            });

            // Wrapper
            const wrapper = document.createElement('div');
            wrapper.className = 'searchable-select';
            if (select.disabled) {
                wrapper.classList.add('searchable-select--disabled');
            }

            // Trigger button
            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'searchable-select__trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            if (select.disabled) {
                trigger.disabled = true;
            }

            const labelSpan = document.createElement('span');
            labelSpan.className = 'searchable-select__label';

            trigger.appendChild(labelSpan);
            trigger.insertAdjacentHTML('beforeend', CHEVRON_SVG);

            // Dropdown container
            const dropdown = document.createElement('div');
            dropdown.className = 'searchable-select__dropdown';

            // Search input box
            const searchWrap = document.createElement('div');
            searchWrap.className = 'searchable-select__search-wrap';
            searchWrap.insertAdjacentHTML('beforeend', SEARCH_SVG);

            const searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.className = 'searchable-select__search-input';
            searchInput.placeholder = select.getAttribute('data-search-placeholder') || 'Ketik untuk mencari...';
            searchInput.autocomplete = 'off';

            searchWrap.appendChild(searchInput);
            dropdown.appendChild(searchWrap);

            // Options list
            const optionsList = document.createElement('div');
            optionsList.className = 'searchable-select__options';
            optionsList.setAttribute('role', 'listbox');

            // Empty state message
            const emptyMsg = document.createElement('div');
            emptyMsg.className = 'searchable-select__empty';
            emptyMsg.style.display = 'none';
            emptyMsg.textContent = 'Tidak ditemukan opsi yang cocok';

            dropdown.appendChild(optionsList);
            dropdown.appendChild(emptyMsg);

            wrapper.appendChild(trigger);
            wrapper.appendChild(dropdown);

            // Insert wrapper right after the native select
            select.parentNode.insertBefore(wrapper, select.nextSibling);

            // Rebuild items from native options
            function renderOptions() {
                optionsList.innerHTML = '';
                const options = Array.from(select.options);

                options.forEach((opt, index) => {
                    const optBtn = document.createElement('button');
                    optBtn.type = 'button';
                    optBtn.className = 'searchable-select__option';
                    optBtn.setAttribute('role', 'option');
                    optBtn.dataset.value = opt.value;
                    optBtn.dataset.index = String(index);

                    if (opt.value === select.value) {
                        optBtn.classList.add('searchable-select__option--selected');
                    }

                    const textSpan = document.createElement('span');
                    textSpan.className = 'truncate';
                    textSpan.textContent = opt.textContent;

                    optBtn.appendChild(textSpan);
                    optBtn.insertAdjacentHTML('beforeend', CHECK_SVG);

                    optBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        select.value = opt.value;
                        trigger.classList.remove('searchable-select__trigger--error');
                        updateTriggerLabel();
                        closeDropdown();
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        select.dispatchEvent(new Event('input', { bubbles: true }));

                        if (select.hasAttribute('data-auto-submit') && select.form) {
                            select.form.submit();
                        }
                    });

                    optionsList.appendChild(optBtn);
                });

                updateTriggerLabel();
            }

            function updateTriggerLabel() {
                const selectedOpt = select.options[select.selectedIndex];
                if (selectedOpt && selectedOpt.value !== '') {
                    labelSpan.textContent = selectedOpt.textContent;
                    labelSpan.classList.remove('searchable-select__placeholder');
                } else if (selectedOpt && selectedOpt.value === '' && selectedOpt.textContent) {
                    labelSpan.textContent = selectedOpt.textContent;
                    labelSpan.classList.add('searchable-select__placeholder');
                } else {
                    labelSpan.textContent = select.getAttribute('placeholder') || '-- Pilih --';
                    labelSpan.classList.add('searchable-select__placeholder');
                }

                // Update selected class in items
                optionsList.querySelectorAll('.searchable-select__option').forEach((item) => {
                    if (item.dataset.value === select.value) {
                        item.classList.add('searchable-select__option--selected');
                    } else {
                        item.classList.remove('searchable-select__option--selected');
                    }
                });
            }

            function openDropdown() {
                if (select.disabled) return;

                // Close any other open dropdowns
                document.querySelectorAll('.searchable-select--open').forEach((other) => {
                    if (other !== wrapper) other.classList.remove('searchable-select--open');
                });

                // Check viewport collision for smart dropup
                const rect = trigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                if (spaceBelow < 260 && rect.top > 260) {
                    wrapper.classList.add('searchable-select--dropup');
                } else {
                    wrapper.classList.remove('searchable-select--dropup');
                }

                wrapper.classList.add('searchable-select--open');
                trigger.setAttribute('aria-expanded', 'true');
                searchInput.value = '';
                filterItems('');
                setTimeout(() => searchInput.focus(), 50);
            }

            function closeDropdown() {
                wrapper.classList.remove('searchable-select--open');
                wrapper.classList.remove('searchable-select--dropup');
                trigger.setAttribute('aria-expanded', 'false');
            }

            function filterItems(query) {
                const q = query.trim().toLowerCase();
                let matchCount = 0;

                optionsList.querySelectorAll('.searchable-select__option').forEach((item) => {
                    const text = item.textContent.trim().toLowerCase();
                    if (!q || text.includes(q)) {
                        item.style.display = 'flex';
                        matchCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if (matchCount === 0) {
                    emptyMsg.style.display = 'block';
                } else {
                    emptyMsg.style.display = 'none';
                }
            }

            // Events
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (wrapper.classList.contains('searchable-select--open')) {
                    closeDropdown();
                } else {
                    openDropdown();
                }
            });

            searchInput.addEventListener('input', (e) => {
                filterItems(e.target.value);
            });

            searchInput.addEventListener('keydown', (e) => {
                const visibleOptions = Array.from(
                    optionsList.querySelectorAll('.searchable-select__option')
                ).filter((el) => el.style.display !== 'none');

                if (e.key === 'Escape') {
                    closeDropdown();
                    trigger.focus();
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (visibleOptions.length > 0) {
                        visibleOptions[0].focus();
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (visibleOptions.length > 0) {
                        visibleOptions[0].click();
                    }
                }
            });

            optionsList.addEventListener('keydown', (e) => {
                const target = e.target.closest('.searchable-select__option');
                if (!target) return;

                const visibleOptions = Array.from(
                    optionsList.querySelectorAll('.searchable-select__option')
                ).filter((el) => el.style.display !== 'none');
                const currentIndex = visibleOptions.indexOf(target);

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (currentIndex < visibleOptions.length - 1) {
                        visibleOptions[currentIndex + 1].focus();
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (currentIndex > 0) {
                        visibleOptions[currentIndex - 1].focus();
                    } else {
                        searchInput.focus();
                    }
                } else if (e.key === 'Escape') {
                    closeDropdown();
                    trigger.focus();
                }
            });

            // Sync if native select changes programmatically
            select.addEventListener('change', () => {
                updateTriggerLabel();
            });

            // Sync if parent form resets
            if (select.form) {
                select.form.addEventListener('reset', () => {
                    setTimeout(() => updateTriggerLabel(), 10);
                });
            }

            // Initial render
            renderOptions();
        });
    }

    // Global click listener to close open searchable select when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.searchable-select')) {
            document.querySelectorAll('.searchable-select--open').forEach((s) => {
                s.classList.remove('searchable-select--open');
                s.classList.remove('searchable-select--dropup');
                const trig = s.querySelector('.searchable-select__trigger');
                if (trig) trig.setAttribute('aria-expanded', 'false');
            });
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.searchable-select--open').forEach((s) => {
                s.classList.remove('searchable-select--open');
                s.classList.remove('searchable-select--dropup');
                const trig = s.querySelector('.searchable-select__trigger');
                if (trig) trig.setAttribute('aria-expanded', 'false');
            });
        }
    });

    // Expose global initializer
    window.initSearchableSelects = initSearchableSelects;

    // Observe DOM mutations to auto-initialize newly inserted selects
    if (typeof MutationObserver !== 'undefined') {
        const observer = new MutationObserver((mutations) => {
            let hasNewSelect = false;
            mutations.forEach((m) => {
                if (m.addedNodes.length > 0) {
                    m.addedNodes.forEach((node) => {
                        if (node.nodeType === 1) {
                            if (node.matches && (node.matches('select.form-select') || node.matches('select[data-searchable]'))) {
                                hasNewSelect = true;
                            } else if (node.querySelectorAll && (node.querySelectorAll('select.form-select').length > 0 || node.querySelectorAll('select[data-searchable]').length > 0)) {
                                hasNewSelect = true;
                            }
                        }
                    });
                }
            });
            if (hasNewSelect) {
                initSearchableSelects();
            }
        });

        observer.observe(document.documentElement, {
            childList: true,
            subtree: true,
        });
    }

    // Document ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initDropdownMenus();
            initSearchableSelects();
        });
    } else {
        initDropdownMenus();
        initSearchableSelects();
    }
})();
