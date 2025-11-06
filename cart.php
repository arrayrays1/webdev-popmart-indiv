<?php 
  $activePage = 'cart';
  include 'includes/header.php';
  include 'includes/modals.php';
  if (!isset($_SESSION['user_id'])) {
    echo '<div class="container my-5"><div class="alert alert-warning" style="margin-top: 100px;">Please log in to view your cart.</div></div>';
    include 'includes/script.php';
    exit;
  }
  $cartData = include __DIR__ . '/db/cart_get.php';
?>
<div class="container my-5">
    <h2 class="mb-4 custom-h2-cart">My Cart</h2>
    <?php if ($cartData['count'] === 0): ?>
      <p class="mb-4 text-center">Your cart is currently empty.</p>
    <?php else: ?>
    <div class="row">
      <div class="col-lg-8">
        <div class="d-flex align-items-center mb-3">
          <input type="checkbox" class="form-check-input me-2" id="selectAll">
          <label for="selectAll" class="form-check-label">Select all</label>
        </div>
        <?php foreach ($cartData['items'] as $item): ?>
        <div class="d-flex align-items-start border-bottom py-3 cart-item" 
             data-product-id="<?php echo (int)$item['product_id']; ?>"
             data-unit-price="<?php echo htmlspecialchars((float)$item['unit_price']); ?>"
             data-stock="<?php echo (int)$item['stock']; ?>">
          <input type="checkbox" class="form-check-input me-3 mt-2 item-check">
          <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="me-3" style="width: 150px; height: auto;">
          <div class="flex-grow-1">
            <h5 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h5>
            <p class="text-muted mb-1">Stock: <?php echo (int)$item['stock']; ?></p>
            <p class="fw-bold mb-2">Php <?php echo number_format((float)$item['total'], 2); ?></p>
            <div class="d-flex align-items-center" style="gap:8px;">
              <button class="btn btn-outline-secondary btn-sm qty-minus">-</button>
              <input type="text" class="form-control form-control-sm text-center qty-input" value="<?php echo (int)$item['quantity']; ?>" style="width: 60px;">
              <button class="btn btn-outline-secondary btn-sm qty-plus">+</button>
              <a href="#" class="ms-2 text-danger text-decoration-none remove-item">REMOVE</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="col-lg-4">
        <div class="border p-4" id="summaryBox">
          <div class="d-flex justify-content-between mb-2">
            <span>Subtotal</span>
            <span id="subtotal">Php <?php echo number_format((float)$cartData['subtotal'], 2); ?></span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>Shipping</span>
            <span class="text-muted">Calculated at next step</span>
          </div>
          <hr>
          <div class="d-flex justify-content-between fw-bold mb-3">
            <span>Total(<?php echo (int)$cartData['count']; ?>)</span>
            <span id="grandTotal">Php <?php echo number_format((float)$cartData['subtotal'], 2); ?></span>
          </div>
          <button class="btn btn-primary w-100" id="checkoutBtn">CHECK OUT</button>
        </div>
      </div>
    </div>
    <?php endif; ?>

<?php include 'includes/script.php'; ?>
<script>
  (function(){
    function peso(n){ return new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(n); }
    function clampToStock(q, stock){ q=parseInt(q||'1',10); if(isNaN(q)||q<1) q=1; if(typeof stock==='number' && stock>0 && q>stock) q=stock; return q; }
    function recalcRow($row){
      var unit = parseFloat($row.data('unit-price')) || 0;
      var stock = parseInt($row.data('stock')) || 0;
      var qty = clampToStock($row.find('.qty-input').val(), stock);
      $row.find('.qty-input').val(qty);
      var total = unit * qty;
      $row.find('.fw-bold').text('Php ' + total.toFixed(2));
      return total;
    }
    function recalcSummary(){
      var sum = 0;
      var selectedCount = 0;
      $('.cart-item').each(function(){
        var $row = $(this);
        if(!$row.find('.item-check').is(':checked')) return;
        var unit = parseFloat($row.data('unit-price')) || 0;
        var stock = parseInt($row.data('stock')) || 0;
        var qty = clampToStock($row.find('.qty-input').val(), stock);
        sum += unit * qty;
        selectedCount++;
      });
      $('#subtotal, #grandTotal').text('Php ' + sum.toFixed(2));
      var $totalLabel = $('#summaryBox .fw-bold span').first();
      if($totalLabel.length){ $totalLabel.text('Total(' + selectedCount + ')'); }
    }
    $(document).on('click','.qty-minus',function(){
      var $row = $(this).closest('.cart-item');
      var $input = $row.find('.qty-input');
      $input.val(clampToStock($input.val()-1, parseInt($row.data('stock')) || 0));
      recalcRow($row); recalcSummary();
      saveQty($row);
    });
    $(document).on('click','.qty-plus',function(){
      var $row = $(this).closest('.cart-item');
      var $input = $row.find('.qty-input');
      $input.val(clampToStock($input.val()+1, parseInt($row.data('stock')) || 0));
      recalcRow($row); recalcSummary();
      saveQty($row);
    });
    $(document).on('input','.qty-input',function(){
      var $row = $(this).closest('.cart-item');
      recalcRow($row); recalcSummary();
      saveQty($row);
    });
    $(document).on('change','.item-check',function(){
      var all = $('.item-check').length > 0 && $('.item-check:checked').length === $('.item-check').length;
      $('#selectAll').prop('checked', all);
      recalcSummary();
    });
    $(document).on('change','#selectAll',function(){
      var checked = $(this).is(':checked');
      $('.item-check').prop('checked', checked);
      recalcSummary();
    });
    $(document).on('click','.remove-item',function(e){ e.preventDefault(); var $row=$(this).closest('.cart-item');
      updateServer($row.data('product-id'),0,function(){ $row.remove(); recalcSummary(); });
    });
    function saveQty($row){
      var stock = parseInt($row.data('stock')) || 0;
      updateServer($row.data('product-id'), clampToStock($row.find('.qty-input').val(), stock));
    }
    function updateServer(productId, quantity, cb){
      $.post('/website-popmart/db/cart_update.php',{product_id:productId,quantity:quantity,csrf_token:window.CSRF_TOKEN})
        .done(function(r){ if(typeof r==='string'){ try{ r=JSON.parse(r);}catch(e){} }
          if(r && r.success){ if(cb) cb(); } else { console.warn('Failed to update cart'); }
        });
    }

    $(document).on('click','#checkoutBtn',function(){
      $(this).prop('disabled', true).text('Processing...');
      var ids = $('.item-check:checked').map(function(){ return $(this).closest('.cart-item').data('product-id'); }).get();
      if(ids.length === 0){ alert('Please select at least one item to checkout.'); $('#checkoutBtn').prop('disabled', false).text('CHECK OUT'); return; }
      $.post('/website-popmart/db/checkout.php', { csrf_token: window.CSRF_TOKEN, 'product_ids[]': ids }, function(r){
        if(typeof r === 'string'){ try{ r = JSON.parse(r); }catch(e){} }
        if(r && r.success){
          $('.item-check:checked').each(function(){ $(this).closest('.cart-item').remove(); });
          recalcSummary();
          alert('Checkout successful!');
          $('#checkoutBtn').prop('disabled', false).text('CHECK OUT');
        } else {
          alert('Checkout failed: ' + (r.message || 'Unknown error'));
          $('#checkoutBtn').prop('disabled', false).text('CHECK OUT');
        }
      }, 'json').fail(function(xhr, status, error){
        alert('Network error. Please try again.');
        $('#checkoutBtn').prop('disabled', false).text('CHECK OUT');
      });
    });
    // initialize summary on load (in case some items pre-selected)
    recalcSummary();
  })();
</script>