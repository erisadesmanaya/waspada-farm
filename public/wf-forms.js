for (const form of document.querySelectorAll('[data-order-form]')) {
    const method = form.elements.method;
    const category = form.elements.category_id;
    const tags = [...form.querySelectorAll('[data-tag-options] [data-category]')];

    function refreshDeliveryFields() {
        const needsDelivery = method.value === 'dikirim';
        for (const field of form.querySelectorAll('[data-delivery-field]')) {
            field.hidden = !needsDelivery;
            field.querySelector('input, textarea').disabled = !needsDelivery;
        }
        form.elements.address.required = needsDelivery;
    }

    function refreshTags() {
        let hasAvailableTags = false;
        for (const tag of tags) {
            const available = tag.dataset.category === category.value;
            tag.hidden = !available;
            const checkbox = tag.querySelector('input');
            checkbox.disabled = !available;
            if (!available) {
                checkbox.checked = false;
            }
            hasAvailableTags ||= available;
        }

        const empty = form.querySelector('[data-empty-tags]');
        if (empty && tags.length) {
            empty.hidden = hasAvailableTags || category.value === '';
        }
    }

    method.addEventListener('change', refreshDeliveryFields);
    category.addEventListener('change', refreshTags);
    refreshDeliveryFields();
    refreshTags();
}
