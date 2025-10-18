document.addEventListener("DOMContentLoaded", function () {
    const boxContainer = document.querySelector(".wc-mix-and-match-container");
    if (!boxContainer) return;

    const boxSize = parseInt(boxContainer.dataset.boxSize);
    const totalDisplay = document.getElementById("wc-total-price");
    const countDisplay = document.getElementById("wc-added-count");
    const addToCartBtn = document.getElementById("wc-submit-box");

    let selectedProducts = {}; // {id: {qty, price}}

    function getTotalQty() {
        return Object.values(selectedProducts).reduce((sum, p) => sum + p.qty, 0);
    }

    function updateTotals() {
        let totalQty = 0;
        let totalPrice = 0;

        Object.values(selectedProducts).forEach(p => {
            totalQty += p.qty;
            totalPrice += p.qty * p.price;
        });

        countDisplay.textContent = totalQty;
        totalDisplay.textContent = "₹" + totalPrice.toFixed(2);
        if (totalQty === 0) {
            addToCartBtn.textContent = "Add Box to Cart";
            addToCartBtn.disabled = true;
        } else if (totalQty < boxSize) {
            addToCartBtn.textContent = `Add ${totalQty}-Item Box`;
            addToCartBtn.disabled = false;
        } else {
            addToCartBtn.textContent = "Box Full — Add to Cart";
            addToCartBtn.disabled = false;
        }


        // If box is full, mark all add buttons as full
        document.querySelectorAll(".add-to-box").forEach(btn => {
            if (totalQty >= boxSize && !btn.classList.contains("added")) {
                btn.textContent = "Full";
                btn.disabled = true;
                btn.classList.add("full");
            } else {
                btn.textContent = "Add";
                btn.disabled = false;
                btn.classList.remove("full");
            }
        });
    }

    document.querySelectorAll(".wc-mix-product").forEach(product => {
        const id = product.dataset.id;
        const priceText = product.querySelector(".price").textContent.replace(/[^\d.]/g, "");
        const price = parseFloat(priceText) || 0;
        const addBtn = product.querySelector(".add-to-box");
        const qtyControl = product.querySelector(".quantity-control");
        const qtyDisplay = qtyControl.querySelector(".qty-display");
        const qtyInput = qtyControl.querySelector(".qty-input");
        const plusBtn = qtyControl.querySelector(".qty-plus");
        const minusBtn = qtyControl.querySelector(".qty-minus");

        addBtn.addEventListener("click", function () {
            if (getTotalQty() >= boxSize && !selectedProducts[id]) return;

            addBtn.style.display = "none";
            qtyControl.style.display = "flex";
            selectedProducts[id] = {
                qty: 1,
                price
            };
            addBtn.classList.add("added");
            updateTotals();
        });

        plusBtn.addEventListener("click", function () {
            if (getTotalQty() >= boxSize) {
                updateTotals(); // triggers “Full” UI
                return;
            }

            selectedProducts[id].qty++;
            qtyDisplay.textContent = selectedProducts[id].qty;
            qtyInput.value = selectedProducts[id].qty;
            updateTotals();
        });

        minusBtn.addEventListener("click", function () {
            if (selectedProducts[id].qty > 1) {
                selectedProducts[id].qty--;
                qtyDisplay.textContent = selectedProducts[id].qty;
                qtyInput.value = selectedProducts[id].qty;
            } else {
                delete selectedProducts[id];
                qtyControl.style.display = "none";
                addBtn.style.display = "block";
                addBtn.classList.remove("added");
            }
            updateTotals();
        });
    });

    // Submit to cart
    addToCartBtn.addEventListener("click", function () {
        if (getTotalQty() === 0) return;

        fetch(wc_add_to_cart.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    action: 'wc_mix_and_match_add_to_cart',
                    products: JSON.stringify(selectedProducts),
                    main_product_id: wc_add_to_cart.product_id, // localize this in PHP
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = wc_add_to_cart.cart_url;
                } else {
                    console.error("Failed to add box to cart:", data);
                }
            })
            .catch(err => console.error("Error adding box:", err));
    });

    $('#wc-submit-box').on('click', function () {
        const btn = $(this);
        btn.addClass('loading');

        // simulate async
        setTimeout(() => {
            btn.removeClass('loading').addClass('success');
            $('.wc-submit-message').text('Box added to cart! 🎉').addClass('success');
            setTimeout(() => {
                btn.removeClass('success');
                $('.wc-submit-message').text('').removeClass('success');
            }, 3000);
        }, 1500);
    });
});