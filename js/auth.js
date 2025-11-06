// form submissions: handled by validation.js
// for authentication related functionality

// logout functionality
$(document).on('click', '#logoutBtn', function(e) {
    e.preventDefault();
    
    if (confirm('Are you sure you want to logout?')) {
        $.ajax({
            type: 'POST',
            url: '/website-popmart/db/logout_process.php',
            data: { csrf_token: window.CSRF_TOKEN },
            success: function(response) {
                // reload the page to update the header
                location.reload();
            },
            error: function() {
                alert('Error logging out. Please try again.');
            }
        });
    }
});

// if user is not logged in, clicking cart page links triggers login modal
$(document).on('click', 'a[href$="/cart.php"], a[href$="cart.php"]', function(e) {
    if (window.IS_LOGGED_IN) return; // allow when logged in
    e.preventDefault();
    // inline feedback if login modal is already open
    if ($('#loginModal').length) {
        var loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
        loginModal.show();
        // gentle note in the login modal
        const $box = $('#loginFeedback');
        if ($box.length) {
            $box.html('<div class="alert alert-warning py-2 px-3 mb-0" role="alert">Please log in to add items to your cart.</div>');
        }
    } else {
        // fallback: navigate to index where modal exists
        window.location.href = '/website-popmart/index.php#login';
    }
});

// Add-to-cart modal and AJAX
$(function(){
    function peso(n){ return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(n); }
    function clampQty(q, max){ q = parseInt(q||'1',10); if(isNaN(q)||q<1) q=1; if(typeof max==='number' && max>0 && q>max) q=max; return q; }
    function updateCartBadge(){
        $.get('/website-popmart/db/cart_count.php', function(r){
            if (typeof r === 'string') { try { r = JSON.parse(r); } catch(_e) { r = { count: 0 }; } }
            var count = (r && typeof r.count !== 'undefined') ? r.count : 0;
            var badge = document.getElementById('cartCount');
            if (!badge) return;
            if (count > 0) { badge.style.display = 'inline-block'; badge.textContent = count; }
            else { badge.style.display = 'none'; badge.textContent = '0'; }
        });
    }
    // initialize badge on load if logged in
    if (window.IS_LOGGED_IN) updateCartBadge();

    // Open modal with product data (or prompt login if not logged in)
    $(document).on('click', '.add-to-cart', function(e){
        if (!window.IS_LOGGED_IN) {
            e.preventDefault();
            try { new bootstrap.Modal(document.getElementById('loginModal')).show(); } catch(_e) {}
            return;
        }
        e.preventDefault();
        const $card = $(this).closest('.card');
        const productId = $(this).data('product-id');
        const title = $card.find('h5').text().trim();
        const img = $card.find('img').attr('src');
        const unitPrice = parseFloat($(this).data('price')) || parseFloat(($card.find('.card-text').text().replace(/[^0-9.]/g,'')));
        const stock = parseInt($(this).data('stock')); // accurate stock from DB; if NaN -> treat as 0
        const safeStock = isNaN(stock) ? 0 : stock;

        $('#cartModalProductId').val(productId);
        $('#cartModalUnitPrice').val(unitPrice);
        $('#cartModalTitle').text(title);
        $('#cartModalImage').attr('src', img);
        $('#cartModalPrice').text(peso(unitPrice));
        if (safeStock <= 0) {
            $('#cartModalStock').text('Out of stock');
            $('#confirmAddToCartBtn').prop('disabled', true);
            $('#qtyInput').val(0);
            $('#cartModalTotal').text(peso(0));
        } else {
            $('#cartModalStock').text('Stock Remaining: ' + safeStock);
            $('#confirmAddToCartBtn').prop('disabled', false);
            $('#qtyInput').val(1);
            $('#cartModalTotal').text(peso(unitPrice));
        }
        var atcModal = new bootstrap.Modal(document.getElementById('addToCartModal'));
        atcModal.show();
        $('#qtyInput').data('max', safeStock);
    });

    function recalc(){
        const max = parseInt($('#qtyInput').data('max')) || 0;
        const qty = clampQty($('#qtyInput').val(), max);
        const unit = parseFloat($('#cartModalUnitPrice').val());
        $('#qtyInput').val(qty);
        $('#cartModalTotal').text(peso(qty * unit));
        $('#confirmAddToCartBtn').prop('disabled', max <= 0 || qty < 1);
    }
    $(document).on('click', '#qtyMinus', function(){
        const max = parseInt($('#qtyInput').data('max')) || 0;
        $('#qtyInput').val(clampQty(($('#qtyInput').val()-1), max));
        recalc();
    });
    $(document).on('click', '#qtyPlus', function(){
        const max = parseInt($('#qtyInput').data('max')) || 0;
        $('#qtyInput').val(clampQty(($('#qtyInput').val()-0)+1, max));
        recalc();
    });
    $(document).on('input', '#qtyInput', recalc);

    // Confirm add to cart
    $(document).on('click', '#confirmAddToCartBtn', function(){
        const productId = $('#cartModalProductId').val();
        const max = parseInt($('#qtyInput').data('max')) || 0;
        const quantity = clampQty($('#qtyInput').val(), max);
        if (max <= 0 || quantity < 1) { return; }
        $.ajax({
            type: 'POST',
            url: '/website-popmart/db/cart_add.php',
            data: { product_id: productId, quantity: quantity, csrf_token: window.CSRF_TOKEN },
            dataType: 'json',
            success: function(r){
                if(r.success){
                    try { bootstrap.Modal.getInstance(document.getElementById('addToCartModal')).hide(); } catch(_e) {}
                    // show success toast and stay on the same page
                    try {
                        var toastEl = document.getElementById('globalToast');
                        var body = document.getElementById('globalToastMessage');
                        if (body) body.textContent = 'Added to your cart!';
                        var toast = new bootstrap.Toast(toastEl, { delay: 1500 });
                        toast.show();
                    } catch(_err) { /* no-op */ }
                    updateCartBadge();
                } else {
                    // show error toast
                    try {
                        var toastErrEl = document.getElementById('globalToastError');
                        var msg = document.getElementById('globalToastErrorMessage');
                        if (msg) msg.textContent = r.message || 'Failed to add to cart';
                        var toastErr = new bootstrap.Toast(toastErrEl, { delay: 2000 });
                        toastErr.show();
                    } catch(_e) { alert(r.message || 'Failed to add to cart'); }
                }
            },
            error: function(){ alert('Network error. Please try again.'); }
        });
    });
});
