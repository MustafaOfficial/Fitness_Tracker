<div class="routine-rating" role="radiogroup" aria-label="Routine rating"
     style="display: flex; gap: 0.5rem; font-size: 1.5rem; margin-top: 0.5rem;">
    <?php for ($i = 1; $i <= 5; $i++): ?>
        <label style="cursor: pointer; position: relative;">
            <input type="radio" name="rating" value="<?= $i ?>" required
                   aria-label="<?= $i ?> <?= $i === 1 ? 'star' : 'stars' ?>"
                   <?= ($userFeedback['rating'] ?? 0) == $i ? 'checked' : '' ?>
                   style="position: absolute; opacity: 0; width: 1px; height: 1px;">
            <i class="fas fa-star" aria-hidden="true"
               style="color: <?= ($userFeedback['rating'] ?? 0) >= $i ? '#fbbf24' : '#d1d5db' ?>;"></i>
        </label>
    <?php endfor; ?>
</div>
<style>
    .routine-rating input:focus-visible + i { outline: 2px solid #2563eb; }
</style>
<script>
(() => {
    // Compare each star's own value so decorative icons never affect the count.
    const group = document.querySelector('.routine-rating');
    const choices = group.querySelectorAll('input[name="rating"]');
    function paint(value) {
        choices.forEach(choice => {
            choice.nextElementSibling.style.color = Number(choice.value) <= value ? '#fbbf24' : '#d1d5db';
        });
    }
    function showSelection() {
        paint(Number(group.querySelector(':checked')?.value ?? 0));
    }
    // Native labels handle clicks and taps. Hover only previews a rating.
    choices.forEach(choice => {
        choice.parentElement.addEventListener('mouseenter', () => paint(Number(choice.value)));
    });
    group.addEventListener('mouseleave', showSelection);
    group.addEventListener('change', showSelection);
})();
</script>
