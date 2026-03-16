// Mobile Navigation Toggle
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.hamburger');
    const navLinks = document.querySelector('.nav-links');

    if (hamburger) {
        hamburger.addEventListener('click', function() {
            navLinks.classList.toggle('active');
        });
    }

    // Close mobile menu when clicking a link
    document.querySelectorAll('.nav-links a').forEach(link => {
        link.addEventListener('click', () => {
            if (navLinks.classList.contains('active')) {
                navLinks.classList.remove('active');
            }
        });
    });
});

// Quantity Controls
function increaseQty(input) {
    let val = parseInt(input.value) || 1;
    input.value = val + 1;
}

function decreaseQty(input) {
    let val = parseInt(input.value) || 1;
    if (val > 1) input.value = val - 1;
}

// Add to Cart via AJAX
function addToCart(productId, qty) {
    qty = qty || 1;
    fetch('cart_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=add&product_id=' + productId + '&quantity=' + qty
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showAlert('Product added to cart!', 'success');
            // Update cart count if element exists
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) cartCount.textContent = data.cart_count;
        } else {
            showAlert(data.message || 'Error adding to cart', 'danger');
        }
    })
    .catch(() => showAlert('Error adding to cart', 'danger'));
}

// Show Alert Message
function showAlert(message, type) {
    const existing = document.querySelector('.floating-alert');
    if (existing) existing.remove();

    const alert = document.createElement('div');
    alert.className = 'floating-alert alert alert-' + type;
    alert.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;min-width:280px;animation:slideIn 0.3s ease;';
    alert.textContent = message;
    document.body.appendChild(alert);

    setTimeout(() => alert.remove(), 3000);
}

// Image Preview for Upload
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Confirm Delete
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this?');
}

// Star Rating Widget
function setRating(stars) {
    document.getElementById('rating-input').value = stars;
    for (let i = 1; i <= 5; i++) {
        const star = document.getElementById('star-' + i);
        if (star) {
            star.style.color = i <= stars ? '#f1c40f' : '#ddd';
        }
    }
}

// Search Filter
function filterProducts() {
    const search = document.getElementById('search-input').value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    cards.forEach(card => {
        const title = card.querySelector('.card-title').textContent.toLowerCase();
        const category = card.querySelector('.card-category').textContent.toLowerCase();
        card.style.display = (title.includes(search) || category.includes(search)) ? '' : 'none';
    });
}
