// Fill the "Report a price" modal with the listing that was clicked.
document.addEventListener('show.bs.modal', function (event) {
    if (event.target.id !== 'reportModal' || !event.relatedTarget) return;
    const button = event.relatedTarget;
    const modal = event.target;
    modal.querySelector('#reportForm').action = button.dataset.action;
    modal.querySelector('[data-field="store"]').textContent = button.dataset.store;
    modal.querySelector('[data-field="price"]').textContent = button.dataset.price;
});

// Auto-submit the quantity form when the number changes (the ✓ button still works without JS).
document.querySelectorAll('.qty-form input[name="quantity"]').forEach(function (input) {
    input.addEventListener('change', function () {
        if (input.value >= 1) input.form.submit();
    });
});
