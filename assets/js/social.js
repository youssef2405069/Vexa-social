document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.scroll-interests').forEach(function (button) {
        button.addEventListener('click', function () {
            const row = button.closest('.interest-group').querySelector('.interest-row');
            const atEnd = row.scrollLeft + row.clientWidth >= row.scrollWidth - 5;
            row.scrollTo({ left: atEnd ? 0 : row.scrollLeft + row.clientWidth * .8, behavior: 'smooth' });
        });
    });
    const interestCount = document.getElementById('interest-count');
    document.querySelectorAll('.interest-option input').forEach(function (input) {
        input.addEventListener('change', function () {
            interestCount.textContent = document.querySelectorAll('.interest-option input:checked').length;
        });
    });
    const aiButton = document.querySelector('.ai-launch');
    const drawer = document.getElementById('ai-drawer');
    if (aiButton && drawer) {
        const frame = drawer.querySelector('iframe');
        function closeAssistant() {
            drawer.hidden = true;
            aiButton.setAttribute('aria-expanded', 'false');
            aiButton.focus();
        }
        aiButton.addEventListener('click', function () {
            drawer.hidden = !drawer.hidden;
            aiButton.setAttribute('aria-expanded', String(!drawer.hidden));
            if (!frame.getAttribute('src')) frame.src = frame.dataset.src;
            try { frame.contentDocument.documentElement.setAttribute('data-theme', document.documentElement.getAttribute('data-theme')); } catch (error) {}
            if (!drawer.hidden) drawer.querySelector('.ai-close').focus();
        });
        new MutationObserver(function () {
            try { frame.contentDocument.documentElement.setAttribute('data-theme', document.documentElement.getAttribute('data-theme')); } catch (error) {}
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        drawer.querySelector('.ai-close').addEventListener('click', closeAssistant);
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !drawer.hidden) closeAssistant();
        });
    }
    document.querySelectorAll('.shorts-feed video').forEach(function (video) {
        video.addEventListener('play', function () {
            document.querySelectorAll('.shorts-feed video').forEach(function (other) {
                if (other !== video) other.pause();
            });
        });
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function (entries) {
                if (!entries[0].isIntersecting) video.pause();
            }, { threshold: .15 });
            observer.observe(video);
        }
    });
});
