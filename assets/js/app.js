document.addEventListener('DOMContentLoaded', () => {
    const renderIcons = () => {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    };

    renderIcons();

    let scheduled = false;
    const observer = new MutationObserver(() => {
        if (!scheduled) {
            scheduled = true;
            requestAnimationFrame(() => {
                renderIcons();
                scheduled = false;
            });
        }
    });

    observer.observe(document.body, { childList: true, subtree: true });
});