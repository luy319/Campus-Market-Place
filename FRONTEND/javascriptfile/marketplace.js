
// Temporary product listings for testing.
// Later, these products will come from the PHP/MySQL database.

const products = [
    {
        id: 1,
        name: "Ladies Fashion Wear",
        vendor: "Fashion Corner",
        category: "Fashion",
        price: 150,
        discountPrice: 120,
        available: true
    },
    {
        id: 2,
        name: "Wireless Headphones",
        vendor: "Campus Tech",
        category: "Electronics",
        price: 180,
        discountPrice: null,
        available: true
    },
    {
        id: 3,
        name: "Fresh Pizza",
        vendor: "Campus Kitchen",
        category: "Food",
        price: 45,
        discountPrice: 35,
        available: true
    },
    {
        id: 4,
        name: "Academic Books",
        vendor: "Student Books",
        category: "Books",
        price: 90,
        discountPrice: null,
        available: false,
        expectedDate: "15 December 2026"
    },
    {
        id: 5,
        name: "Phone Accessories",
        vendor: "Campus Tech",
        category: "Electronics",
        price: 80,
        discountPrice: null,
        available: true
    },
    {
        id: 6,
        name: "Student Essentials",
        vendor: "Campus Store",
        category: "Others",
        price: 60,
        discountPrice: 50,
        available: true
    }
];

// Get the HTML elements
const productsContainer = document.getElementById("productsContainer");
const offersContainer = document.getElementById("offersContainer");
const noProducts = document.getElementById("noProducts");
const searchInput = document.getElementById("searchInput");
const searchButton = document.getElementById("searchButton");
const categoryButtons = document.querySelectorAll(".category-btn");

// Store the currently selected category
let selectedCategory = "All";

// Display products on the page
function displayProducts(productList) {

    productsContainer.innerHTML = "";

    if (productList.length === 0) {
        noProducts.style.display = "block";
        noProducts.textContent = "No products found in this category.";
        return;
    }

    noProducts.style.display = "none";

    productList.forEach(product => {

        const productCard = document.createElement("div");
        productCard.className = "product-card";

        const currentPrice = product.discountPrice !== null
            ? product.discountPrice
            : product.price;

        productCard.innerHTML = `
            <div class="product-info">

                <h5>${product.name}</h5>

                <p class="vendor-name">
                    Sold by: ${product.vendor}
                </p>

                <p class="product-category">
                    ${product.category}
                </p>

                <div class="product-price">
                    ${
                        product.discountPrice !== null
                        ? `
                            <span class="old-price">
                                GHS ${product.price.toFixed(2)}
                            </span>
                            <strong>
                                GHS ${currentPrice.toFixed(2)}
                            </strong>
                          `
                        : `
                            <strong>
                                GHS ${product.price.toFixed(2)}
                            </strong>
                          `
                    }
                </div>

                <p class="availability">
                    ${
                        product.available
                        ? "Available"
                        : "Currently unavailable"
                    }
                </p>

                ${
                    !product.available && product.expectedDate
                    ? `<p>Expected: ${product.expectedDate}</p>`
                    : ""
                }

                <div class="product-buttons">

                    <button class="view-details-btn"
                        data-id="${product.id}">
                        View Details
                    </button>

                    <button class="add-cart-btn"
                        data-id="${product.id}"
                        ${!product.available ? "disabled" : ""}>
                        Add to Cart
                    </button>

                </div>

            </div>
        `;

        productsContainer.appendChild(productCard);
    });
}

// Display products that have discounts
function displayOffers() {

    offersContainer.innerHTML = "";

    const discountedProducts = products.filter(product =>
        product.discountPrice !== null
    );

    discountedProducts.forEach(product => {

        const offer = document.createElement("div");
        offer.className = "offer-item";

        offer.innerHTML = `
            <h6>${product.name}</h6>
            <p>GHS ${product.discountPrice.toFixed(2)}</p>
            <small>Sold by: ${product.vendor}</small>
        `;

        offersContainer.appendChild(offer);
    });
}

// Filter products by category and search
function filterProducts() {

    const searchText = searchInput.value.toLowerCase().trim();

    const filteredProducts = products.filter(product => {

        const matchesCategory =
            selectedCategory === "All" ||
            product.category === selectedCategory;

        const matchesSearch =
            product.name.toLowerCase().includes(searchText) ||
            product.vendor.toLowerCase().includes(searchText);

        return matchesCategory && matchesSearch;
    });

    displayProducts(filteredProducts);
}

// Make category buttons clickable
categoryButtons.forEach(button => {

    button.addEventListener("click", function () {

        selectedCategory = this.dataset.category;

        // Remove active style from all category buttons
        categoryButtons.forEach(categoryButton => {
            categoryButton.classList.remove("active");
        });

        // Highlight the selected category
        this.classList.add("active");

        filterProducts();
    });
});

// Search when the search button is clicked
searchButton.addEventListener("click", filterProducts);

// Search as the user types
searchInput.addEventListener("input", filterProducts);

// Add products to cart
function addToCart(productId) {

    const product = products.find(item => item.id === productId);

    if (!product || !product.available) {
        return;
    }

    let cart = JSON.parse(localStorage.getItem("campusCart")) || [];

    const existingItem = cart.find(item => item.id === productId);

    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({
            id: product.id,
            name: product.name,
            price: product.discountPrice !== null
                ? product.discountPrice
                : product.price,
            quantity: 1
        });
    }

    localStorage.setItem("campusCart", JSON.stringify(cart));

    updateCartCount();

    alert(product.name + " has been added to your cart!");
}

// Update the cart number in the navigation bar
function updateCartCount() {

    const cartCount = document.getElementById("cart-count");

    if (!cartCount) return;

    const cart = JSON.parse(localStorage.getItem("campusCart")) || [];

    const totalItems = cart.reduce(
        (total, item) => total + item.quantity,
        0
    );

    cartCount.textContent = totalItems;
}

// Handle product buttons
productsContainer.addEventListener("click", function(event) {

    const productId = Number(event.target.dataset.id);

    if (event.target.classList.contains("add-cart-btn")) {
        addToCart(productId);
    }

    if (event.target.classList.contains("view-details-btn")) {

        const product = products.find(item => item.id === productId);

        if (product) {
            alert(
                "Product: " + product.name +
                "\nVendor: " + product.vendor +
                "\nCategory: " + product.category
            );
        }
    }
});

// Load the marketplace
displayProducts(products);
displayOffers();
updateCartCount();

// Select All as the default category
const allButton = document.querySelector(
    '.category-btn[data-category="All"]'
);

if (allButton) {
    allButton.classList.add("active");
}
