</main>
<script>
document.querySelectorAll('form[data-validate]').forEach(function(form) {
    form.addEventListener('submit', function(event) {
        var online = form.querySelector('[name="en_ligne"]');
        var link = form.querySelector('[name="lien"]');
        if (online && online.checked && link && !link.value.trim()) {
            event.preventDefault();
            link.setCustomValidity('Le lien est obligatoire pour un événement en ligne.');
            link.reportValidity();
        } else if (link) {
            link.setCustomValidity('');
        }
        var start = form.querySelector('[name="date_debut"]');
        var end = form.querySelector('[name="date_fin"]');
        if (start && end && end.value && start.value && end.value <= start.value) {
            event.preventDefault();
            end.setCustomValidity('La date de fin doit être postérieure à la date de début.');
            end.reportValidity();
        } else if (end) {
            end.setCustomValidity('');
        }
    });
});
</script>
</body>
</html>