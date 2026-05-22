// HERO CAROUSEL LOGIC
let carouselIndex = 0;
let carouselSlides = document.querySelectorAll('.carousel-slide');
let carouselIndicator = document.getElementById('carousel-indicator');
let carouselTimer = null;

function showCarouselSlide(idx) {
	carouselSlides.forEach((slide, i) => {
		slide.classList.toggle('active', i === idx);
	});
	if (carouselIndicator) {
		carouselIndicator.textContent = `${idx + 1} / ${carouselSlides.length}`;
	}
	carouselIndex = idx;
}

function carouselNext() {
	let next = (carouselIndex + 1) % carouselSlides.length;
	showCarouselSlide(next);
	resetCarouselTimer();
}

function carouselPrev() {
	let prev = (carouselIndex - 1 + carouselSlides.length) % carouselSlides.length;
	showCarouselSlide(prev);
	resetCarouselTimer();
}

function autoCarousel() {
	carouselNext();
	carouselTimer = setTimeout(autoCarousel, 4000);
}

function resetCarouselTimer() {
	if (carouselTimer) clearTimeout(carouselTimer);
	carouselTimer = setTimeout(autoCarousel, 4000);
}

function initCarousel() {
	carouselSlides = document.querySelectorAll('.carousel-slide');
	carouselIndicator = document.getElementById('carousel-indicator');
	if (carouselSlides.length > 0) {
		showCarouselSlide(0);
		if (carouselTimer) clearTimeout(carouselTimer);
		carouselTimer = setTimeout(autoCarousel, 4000);
	}
}

// Re-initialize on DOMContentLoaded
document.addEventListener('DOMContentLoaded', initCarousel);
// Also run immediately in case script is at end of body
initCarousel();

function showLogin() {
    document.getElementById('login-form').style.display = '';
    document.getElementById('register-form').style.display = 'none';
    document.getElementById('forgot-form').style.display = 'none';
    document.getElementById('auth-modal').style.display = 'flex';
}

function showRegister() {
    document.getElementById('login-form').style.display = 'none';
    document.getElementById('register-form').style.display = '';
    document.getElementById('forgot-form').style.display = 'none';
    document.getElementById('auth-modal').style.display = 'flex';
}

function showForgotPassword() {
    document.getElementById('login-form').style.display = 'none';
    document.getElementById('register-form').style.display = 'none';
    document.getElementById('forgot-form').style.display = '';
    document.getElementById('auth-modal').style.display = 'flex';
}

function openAuthModal() {
    showLogin();
}

// Optional: Make the CTA button go to shop tab
const carouselBtn = document.querySelector('.carousel-btn');
if (carouselBtn) {
	carouselBtn.addEventListener('click', function() {
		const shopTab = document.querySelector('[data-tab="shop"]');
		if (shopTab) shopTab.click();
	});
}
// script.js for MallowBites

function ready(callback) {
	if (document.readyState !== 'loading') {
		callback();
	} else {
		document.addEventListener('DOMContentLoaded', callback);
	}
}

// Tab switching logic
ready(function() {
	       document.querySelectorAll('.nav-tab').forEach(tab => {
		       tab.addEventListener('click', function() {
			       const tabName = this.getAttribute('data-tab');
			       document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
			       document.querySelectorAll('.nav-tab[data-tab="' + tabName + '"]').forEach(t => t.classList.add('active'));
			       // Fade out all tab contents
			       document.querySelectorAll('.tab-content').forEach(tc => {
				       tc.classList.add('fade-out');
				       setTimeout(() => { tc.style.display = 'none'; }, 500);
			       });
			       // Fade in the selected tab after fade out
			       setTimeout(() => {
				       const showTab = document.getElementById('tab-' + tabName);
				       showTab.style.display = '';
				       // Force reflow for transition
				       void showTab.offsetWidth;
				       showTab.classList.remove('fade-out');
			       }, 500);
		       });
	       });

	// Shopping Cart Functionality
	let cart = [];
	const cartBadge = document.querySelector('.cart-badge');
	const cartSidebar = document.querySelector('.cart-sidebar');
	const cartItemsContainer = cartSidebar.querySelector('.cart-items');
	const addCartBtns = document.querySelectorAll('.add-cart-btn');
	const closeCartBtn = document.querySelector('.close-cart-btn');
	const checkoutBtn = document.querySelector('.checkout-btn');
	let globalDiscountPercent = window.userDiscountPercent || 0;
	let userStamps = window.userStamps || 0;
	const userLoggedIn = window.userLoggedIn || false;
	const cartStorageKey = 'mallowbites_cart';

	function saveCartToLocalStorage() {
		localStorage.setItem(cartStorageKey, JSON.stringify(cart));
	}

	function loadCartFromLocalStorage() {
		const saved = localStorage.getItem(cartStorageKey);
		if (saved) {
			try {
				const parsed = JSON.parse(saved);
				if (Array.isArray(parsed)) {
					cart = parsed;
				}
			} catch (e) {
				cart = [];
			}
		}
	}

	function saveCartToServer() {
		if (!userLoggedIn) {
			saveCartToLocalStorage();
			return;
		}

		const postData = new URLSearchParams();
		postData.append('action', 'save_cart');
		postData.append('cart', JSON.stringify(cart));

		fetch('cart_handler.php?action=save_cart', {
			method: 'POST',
			body: postData
		})
		.then(response => response.json())
		.then(data => {
			if (!data.success) {
				console.warn('Could not save cart:', data.message);
			}
		})
		.catch(error => console.warn('Cart save failed:', error));
	}

	function loadSavedCart() {
		if (!userLoggedIn) {
			loadCartFromLocalStorage();
			return;
		}

		fetch('cart_handler.php?action=load_cart')
			.then(response => response.json())
			.then(data => {
				if (data.success && Array.isArray(data.cart)) {
					cart = data.cart;
				} else {
					loadCartFromLocalStorage();
				}
				updateCartDisplay();
			})
			.catch(() => {
				loadCartFromLocalStorage();
				updateCartDisplay();
			});
	}

	// Hide cart sidebar by default on page load
	cartSidebar.style.display = 'none';

	// Get product info from card
	function getProductInfo(btn) {
		const card = btn.closest('.product-card');
		return {
			title: card.querySelector('.product-title').textContent,
			price: card.querySelector('.product-price').textContent,
			img: card.querySelector('.product-img').getAttribute('src'),
		};
	}

	// Add to cart
	addCartBtns.forEach(btn => {
		btn.addEventListener('click', function() {
			const prod = getProductInfo(this);
			const existing = cart.find(item => item.title === prod.title);
			if (existing) {
				existing.qty += 1;
			} else {
				cart.push({ ...prod, qty: 1 });
			}
			updateCartDisplay();
			cartSidebar.style.display = 'block';
		});
	});

	// Update cart badge and sidebar
	   function updateCartDisplay() {
		   let totalQty = 0;
		   cartItemsContainer.innerHTML = '';
		   cart.forEach((item, idx) => {
			   totalQty += item.qty;
			   const div = document.createElement('div');
			   div.className = 'cart-item';
			   div.innerHTML = `
				   <img src="${item.img}" alt="${item.title}" class="cart-item-img">
				   <div class="cart-item-info">
					   <div class="cart-item-title">${item.title}</div>
					   <div class="cart-item-price">${item.price}</div>
				   </div>
				   <div class="cart-item-qty-controls">
					   <button class="cart-minus-btn" data-idx="${idx}">-</button>
					   <span class="cart-item-qty">${item.qty}</span>
					   <button class="cart-plus-btn" data-idx="${idx}">+</button>
				   </div>
			   `;
			   cartItemsContainer.appendChild(div);
		   });

		   // Add event listeners for minus buttons
		   cartItemsContainer.querySelectorAll('.cart-minus-btn').forEach(btn => {
			   btn.addEventListener('click', function() {
				   const idx = parseInt(this.getAttribute('data-idx'));
				   if (cart[idx].qty > 1) {
					   cart[idx].qty -= 1;
				   } else {
					   cart.splice(idx, 1);
				   }
				   updateCartDisplay();
			   });
		   });
		   // Add event listeners for plus buttons
		   cartItemsContainer.querySelectorAll('.cart-plus-btn').forEach(btn => {
			   btn.addEventListener('click', function() {
				   const idx = parseInt(this.getAttribute('data-idx'));
				   cart[idx].qty += 1;
				   updateCartDisplay();
			   });
		   });
		   cartBadge.textContent = totalQty;

		   // Enable/disable checkout button
		   if (cart.length === 0) {
			   checkoutBtn.disabled = true;
			   checkoutBtn.classList.add('disabled');
		   } else {
			   checkoutBtn.disabled = false;
			   checkoutBtn.classList.remove('disabled');
		   }
		saveCartToServer();
	}
	// Close cart button
	closeCartBtn.addEventListener('click', function() {
		cartSidebar.style.display = 'none';
	});

	// Load saved cart from server or local storage
	loadSavedCart();

	// Ensure the cart icon also opens the sidebar
	const cartIcon = document.querySelector('.cart-icon');
	if (cartIcon) {
		cartIcon.addEventListener('click', function(e) {
			e.preventDefault();
			cartSidebar.style.display = 'block';
			updateCartDisplay();
		});
	}

	// --- Product Search Functionality ---
	const searchInput = document.querySelector('.search-bar');
	const productsContainer = document.querySelector('.products-container');
	function filterProducts() {
		const query = searchInput.value.toLowerCase();
		document.querySelectorAll('.product-card').forEach(card => {
			const title = card.querySelector('.product-title').textContent.toLowerCase();
			card.style.display = title.includes(query) ? '' : 'none';
		});
	}
	searchInput.addEventListener('input', filterProducts);
	document.querySelector('.search-btn').addEventListener('click', filterProducts);

	// --- Dynamic Checkout Cart ---
	const checkoutCartList = document.getElementById('checkout-cart-list');
	const checkoutSummary = document.getElementById('checkout-summary');
	const checkoutPaymentInstructions = document.getElementById('checkout-payment-instructions');
	const paymentMethodField = document.querySelector('.checkout-form [name="payment_method"]');

	function getStampDiscount() {
		if (userStamps >= 8 && cart.length > 0) {
			return {
				amount: parseFloat(cart[0].price.replace(/[^\d.]/g, '')),
				label: 'One free item (8 stamps)'
			};
		}
		if (userStamps >= 4 && cart.length > 0) {
			return {
				amount: parseFloat(cart[0].price.replace(/[^\d.]/g, '')) * 0.5,
				label: '50% off first item (4 stamps)'
			};
		}
		return { amount: 0, label: '' };
	}

	function updatePaymentInstructions() {
		const paymentMethod = paymentMethodField ? paymentMethodField.value : '';
		const gcashSection = document.getElementById('gcash-payment-section');
		
		if (paymentMethod === 'gcash') {
			// Show GCash section
			if (gcashSection) {
				gcashSection.style.display = '';
				// Load GCash QR code
				loadGCashQR();
			}
			if (checkoutPaymentInstructions) {
				checkoutPaymentInstructions.style.display = 'none';
			}
		} else {
			// Hide GCash section
			if (gcashSection) {
				gcashSection.style.display = 'none';
			}
			if (checkoutPaymentInstructions) {
				checkoutPaymentInstructions.style.display = 'none';
			}
		}
	}

	function loadGCashQR() {
		// Fetch GCash QR code and settings
		fetch('gcash_payment.php?action=get_qr')
			.then(response => response.json())
			.then(data => {
				if (data.success) {
					const qrImage = document.getElementById('gcash-qr-image');
					const gcashNumber = document.getElementById('gcash-number');
					
					if (qrImage) {
						qrImage.src = data.qr_code_path;
					}
					if (gcashNumber) {
						gcashNumber.textContent = data.gcash_number;
					}
				}
			})
			.catch(error => console.error('Error loading GCash QR:', error));
	}

	function updateCheckoutCart() {
		checkoutCartList.innerHTML = '';
		let totalQty = 0;
		let subtotal = 0;
		cart.forEach(item => {
			totalQty += item.qty;
			const priceNum = parseFloat(item.price.replace(/[^\d.]/g, '')) * item.qty;
			subtotal += priceNum;
			const div = document.createElement('div');
			div.className = 'checkout-cart-item';
			div.innerHTML = `
				<img src="${item.img}" alt="${item.title}">
				<div>
					<div class="checkout-cart-title">${item.title}</div>
					<div class="checkout-cart-qty">${item.qty}x</div>
				</div>
				<div class="checkout-cart-price">₱${priceNum.toFixed(2)}</div>
			`;
			checkoutCartList.appendChild(div);
		});
		const stampDiscount = getStampDiscount();
		const discountPercent = globalDiscountPercent || 0;
		let discountAmount = stampDiscount.amount;
		let discountLabel = stampDiscount.label;
		if (discountAmount === 0 && discountPercent > 0) {
			discountAmount = subtotal * (discountPercent / 100);
			discountLabel = `${discountPercent}% off total`;
		}
		const totalAfterDiscount = subtotal - discountAmount;
		let summaryHtml = `<div>Subtotal: <span>₱${subtotal.toFixed(2)}</span></div>`;
		if (discountAmount > 0) {
			summaryHtml += `<div>${discountLabel}: <span>-₱${discountAmount.toFixed(2)}</span></div>`;
		}
		summaryHtml += `<div>Total: <span>₱${totalAfterDiscount.toFixed(2)}</span></div>`;
		checkoutSummary.innerHTML = summaryHtml;
		updatePaymentInstructions();
	}

	// Update instructions when payment method changes
	if (paymentMethodField) {
		paymentMethodField.addEventListener('change', updatePaymentInstructions);
	}

	// Show checkout modal updates cart
	document.querySelectorAll('.checkout-btn').forEach(btn => {
		btn.addEventListener('click', function() {
			updateCheckoutCart();
		});
	});

	const checkoutModal = document.getElementById('checkout-modal');
	if (checkoutModal) {
		checkoutModal.addEventListener('click', function(e) {
			if (e.target === this) {
				this.style.display = 'none';
			}
		});
	}

	function handleCheckoutSubmit(e) {
		e.preventDefault();
		const form = document.querySelector('.checkout-form');
		const inputs = form.querySelectorAll('input, select');
		let valid = true;
		inputs.forEach(input => {
			if (!input.value.trim()) {
				valid = false;
				input.style.border = '2px solid red';
			} else {
				input.style.border = 'none';
			}
		});
		if (!valid) {
			alert('Please fill in all fields.');
			return;
		}
		if (cart.length === 0) {
			alert('Your cart is empty. Add some items before checking out.');
			return;
		}
		// Prepare checkout data
		const formData = new FormData();
		formData.append('fullname', form.querySelector('[name="fullname"]').value);
		formData.append('contact_number', form.querySelector('[name="contact_number"]').value);
		formData.append('address', form.querySelector('[name="address"]').value);
		formData.append('payment_method', form.querySelector('[name="payment_method"]').value);
		formData.append('cart', JSON.stringify(cart));
		
		const stampDiscount = getStampDiscount();
		let discountAmount = stampDiscount.amount;
		let stampsUsed = 0;
		if (stampDiscount.amount > 0) {
			stampsUsed = userStamps >= 8 ? 8 : 4;
			userStamps = Math.max(0, userStamps - stampsUsed);
		} else if (globalDiscountPercent > 0) {
			let subtotalValue = 0;
			cart.forEach(item => {
				const priceNum = parseFloat(item.price.replace(/[^\d.]/g, '')) * item.qty;
				subtotalValue += priceNum;
			});
			discountAmount = subtotalValue * (globalDiscountPercent / 100);
		}
		formData.append('discount_amount', discountAmount.toFixed(2));
		
		let subtotalValue = 0;
		cart.forEach(item => {
			const priceNum = parseFloat(item.price.replace(/[^\d.]/g, '')) * item.qty;
			subtotalValue += priceNum;
		});
		formData.append('subtotal', subtotalValue.toFixed(2));
		formData.append('total', (subtotalValue - discountAmount).toFixed(2));
		
		const paymentMethod = form.querySelector('[name="payment_method"]').value;
		
		// Send to checkout handler
		fetch('checkout_handler.php', {
			method: 'POST',
			body: formData
		})
		.then(response => {
			if (!response.ok) {
				return response.text().then(text => {
					throw new Error(`Server error (${response.status}): ${text}`);
				});
			}
			return response.text().then(text => {
				try {
					return JSON.parse(text);
				} catch (e) {
					throw new Error('Invalid JSON response: ' + text);
				}
			});
		})
		.then(data => {
			if (data.success) {
				// For GCash, show receipt upload form before closing
				if (paymentMethod === 'gcash') {
					showGCashReceiptUpload(data.order_id);
				} else {
					alert(`Order placed successfully! A confirmation email has been sent to your registered email address.`);
					cart.length = 0;
					globalDiscountPercent = 0;
					window.userDiscountPercent = 0;
					updateCartDisplay();
					document.getElementById('checkout-modal').style.display = 'none';
					cartSidebar.style.display = 'none';
				}
			} else {
				alert('Checkout failed: ' + (data.message || 'Unknown error'));
			}
		})
		.catch(error => {
			console.error('Error:', error);
			alert('An error occurred during checkout. Please try again. ' + error.message);
		});
	}

	document.querySelectorAll('.checkout-final-btn').forEach(btn => {
		btn.addEventListener('click', handleCheckoutSubmit);
	});

	function showGCashReceiptUpload(orderId) {
		const receiptFile = document.getElementById('receipt-file');
		const receiptPreviewContainer = document.getElementById('receipt-preview-container');
		const receiptPreview = document.getElementById('receipt-preview');
		const checkoutModal = document.getElementById('checkout-modal');
		const checkoutFormSection = document.querySelector('.checkout-form-section');
		
		// Disable further interactions and focus on receipt upload
		if (checkoutFormSection) {
			checkoutFormSection.style.opacity = '0.5';
			checkoutFormSection.style.pointerEvents = 'none';
		}
		
		// Clear previous file selection and preview
		if (receiptFile) {
			receiptFile.value = '';
		}
		if (receiptPreviewContainer) {
			receiptPreviewContainer.style.display = 'none';
		}
		if (receiptPreview) {
			receiptPreview.src = '';
		}
		
		// Handle receipt file upload
		if (receiptFile) {
			receiptFile.onchange = function(e) {
				const file = e.target.files[0];
				if (!file) {
					if (receiptPreviewContainer) receiptPreviewContainer.style.display = 'none';
					return;
				}
				
				// Validate file
				const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
				const maxSize = 5 * 1024 * 1024; // 5MB
				
				if (!allowedTypes.includes(file.type)) {
					alert('Only image files are allowed (JPG, PNG, GIF, WEBP)');
					receiptFile.value = '';
					if (receiptPreviewContainer) receiptPreviewContainer.style.display = 'none';
					return;
				}
				
				if (file.size > maxSize) {
					alert('File size exceeds 5MB limit');
					receiptFile.value = '';
					if (receiptPreviewContainer) receiptPreviewContainer.style.display = 'none';
					return;
				}
				
				// Show receipt preview
				if (receiptPreview && receiptPreviewContainer) {
					receiptPreview.src = URL.createObjectURL(file);
					receiptPreviewContainer.style.display = 'block';
				}
				
				// Upload receipt
				const uploadFormData = new FormData();
				uploadFormData.append('order_id', orderId);
				uploadFormData.append('receipt_image', file);
				
				// Show uploading status
				alert('Uploading receipt... Please wait.');
				
				fetch('gcash_payment.php?action=upload_receipt', {
					method: 'POST',
					body: uploadFormData
				})
				.then(response => response.json())
				.then(data => {
					if (data.success) {
						alert('Receipt uploaded successfully! Your order is pending admin verification.');
						cart.length = 0;
						globalDiscountPercent = 0;
						window.userDiscountPercent = 0;
						updateCartDisplay();
						checkoutModal.style.display = 'none';
						cartSidebar.style.display = 'none';
						
						// Reset form
						if (checkoutFormSection) {
							checkoutFormSection.style.opacity = '1';
							checkoutFormSection.style.pointerEvents = 'auto';
						}
						receiptFile.value = '';
						if (receiptPreviewContainer) receiptPreviewContainer.style.display = 'none';
						if (receiptPreview) receiptPreview.src = '';
					} else {
						alert('Upload failed: ' + (data.message || 'Unknown error'));
					}
				})
				.catch(error => {
					console.error('Error:', error);
					alert('An error occurred while uploading the receipt. Please try again.');
				});
			};
		}
	}

	// Hero slideshow logic (opacity-based)
	(function() {
    const slides = document.querySelectorAll('.hero-slideshow .slideshow-img');
    let current = 0;
    if (slides.length > 0) {
        slides.forEach((img, i) => {
            img.style.opacity = (i === 0) ? '1' : '0';
            img.style.zIndex = (i === 0) ? '2' : '1';
        });
        setInterval(() => {
            slides[current].style.opacity = '0';
            slides[current].style.zIndex = '1';
            current = (current + 1) % slides.length;
            slides[current].style.opacity = '1';
            slides[current].style.zIndex = '2';
        }, 2500);
    }
})();
});