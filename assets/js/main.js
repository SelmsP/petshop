
function addToCart(productId) {
    console.log("Adding product ID: " + productId + " to cart.");
    
    
    alert("Success! Product added to your cart.");

}


document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
            behavior: 'smooth'
        });
    });
});
