
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-receipt me-2"></i>Order Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="orderDetailsContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading order details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>

document.querySelectorAll('.view-details').forEach(btn => {
    btn.addEventListener('click', function() {
        const orderId = this.dataset.id;
        const modalBody = document.getElementById('orderDetailsContent');
        
        modalBody.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-muted">Loading order details...</p>
            </div>
        `;
        
        fetch(`order_details.php?id=${orderId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Order details not found');
                }
                return response.text();
            })
            .then(data => {
                modalBody.innerHTML = data;
            })
            .catch(error => {
                modalBody.innerHTML = `
                    <div class="alert alert-danger p-4">
                        <i class="fas fa-exclamation-triangle fa-2x mb-3 d-block"></i>
                        <h5>Error loading order details</h5>
                        <p>${error.message}</p>
                        <button class="btn btn-outline-danger" onclick="location.reload()">Refresh</button>
                    </div>
                `;
            });
    });
});
</script>

</div>

 <footer class="bg-dark text-light mt-5 py-4">
    <div class="container text-center">
        <div class="row justify-content-center">
            
            <div class="col-md-4">
                <h5><i class="fas fa-paw me-2"></i>PawMart Supply</h5>
                <p>Your trusted partner for premium pet products. Quality you can trust, pets you can love.</p>
            </div>
         
            <div class="col-md-4">
                <h6>Contact Info</h6>
                <p><i class="fas fa-phone me-2"></i>+1 (555) 123-4567</p>
                <p><i class="fas fa-envelope me-2"></i>info@pawmart.com</p>
            </div>

        </div>

        <hr>

        <div class="text-center">
            <p>&copy; 2026 PawMart Supply. All rights reserved.</p>
        </div>
    </div>
</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>