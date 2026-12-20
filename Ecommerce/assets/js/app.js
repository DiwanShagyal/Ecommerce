/**
 * BlueCart Interactive UI Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. User account dropdown toggle
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = userDropdown.classList.toggle('open');
            userMenuBtn.setAttribute('aria-expanded', String(isOpen));
        });
        document.addEventListener('click', (e) => {
            if (!userDropdown.contains(e.target) && !userMenuBtn.contains(e.target)) {
                userDropdown.classList.remove('open');
                userMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // 2. Mobile drawer toggle
    const mobileBtn = document.getElementById('mobileMenuBtn');
    const mobileDrawer = document.getElementById('mobileDrawer');
    if (mobileBtn && mobileDrawer) {
        mobileBtn.addEventListener('click', () => {
            mobileDrawer.classList.toggle('open');
        });
    }

    // 3. Dismissible flash alerts
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    // 4. Quantity +/- stepper controls
    document.querySelectorAll('.qty-control').forEach((wrap) => {
        const input = wrap.querySelector('input[type="number"]');
        if (!input) return;
        const max = parseInt(wrap.dataset.max || input.max || '999', 10);
        const min = parseInt(input.min || '1', 10);
        wrap.querySelectorAll('.qty-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const step = parseInt(btn.dataset.step || '0', 10);
                let val = parseInt(input.value || '1', 10) + step;
                if (val < min) val = min;
                if (val > max) val = max;
                input.value = String(val);
            });
        });
    });

    // 5. Login page quick demo credential filler
    document.querySelectorAll('.fill-demo-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const row = btn.closest('.demo-cred-row');
            const emailInput = document.getElementById('loginEmail');
            const passInput = document.getElementById('loginPassword');
            if (row && emailInput && passInput) {
                emailInput.value = row.dataset.email || '';
                passInput.value = row.dataset.pass || '';
                emailInput.focus();
            }
        });
    });

    // 6. Registration role toggle (show Store Name only for Sellers)
    const storeGroup = document.getElementById('storeNameGroup');
    const storeInput = document.getElementById('store_name');
    if (storeGroup) {
        const radios = document.querySelectorAll('input[name="role"]');
        const sync = () => {
            const selected = document.querySelector('input[name="role"]:checked');
            const isSeller = selected && selected.value === 'seller';
            storeGroup.style.display = isSeller ? '' : 'none';
            if (storeInput) storeInput.required = Boolean(isSeller);
        };
        radios.forEach((r) => r.addEventListener('change', sync));
        sync();
    }

    // 7. Seller Add/Edit Product live preview card
    const titleInput = document.getElementById('prodTitle');
    const priceInput = document.getElementById('prodPrice');
    const shortInput = document.getElementById('prodShort');
    const catSelect  = document.getElementById('prodCategory');
    const fileInput  = document.getElementById('imageFile');
    const urlInput   = document.getElementById('imageUrl');
    const presetSel  = document.getElementById('presetImage');

    const pTitle = document.getElementById('previewTitle');
    const pPrice = document.getElementById('previewPrice');
    const pShort = document.getElementById('previewShort');
    const pCat   = document.getElementById('previewCat');
    const pImg   = document.getElementById('previewImg');

    if (titleInput && pTitle) {
        titleInput.addEventListener('input', () => {
            pTitle.textContent = titleInput.value.trim() || 'Your Product Title';
        });
    }
    if (priceInput && pPrice) {
        priceInput.addEventListener('input', () => {
            const num = parseFloat(priceInput.value);
            pPrice.textContent = Number.isFinite(num) && num >= 0 ? '$' + num.toFixed(2) : '$0.00';
        });
    }
    if (shortInput && pShort) {
        shortInput.addEventListener('input', () => {
            pShort.textContent = shortInput.value.trim() || 'Short product summary will appear here.';
        });
    }
    if (catSelect && pCat) {
        const updateCat = () => {
            const opt = catSelect.options[catSelect.selectedIndex];
            pCat.textContent = opt ? opt.text : 'Category';
        };
        catSelect.addEventListener('change', updateCat);
        updateCat();
    }
    if (pImg) {
        if (fileInput) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        if (ev.target && typeof ev.target.result === 'string') {
                            pImg.src = ev.target.result;
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        if (urlInput) {
            urlInput.addEventListener('input', () => {
                const v = urlInput.value.trim();
                if (/^https?:\/\//i.test(v)) pImg.src = v;
            });
        }
        if (presetSel) {
            presetSel.addEventListener('change', () => {
                if (presetSel.value) pImg.src = presetSel.value;
            });
        }
    }
});
