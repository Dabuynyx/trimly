@php
    $primaryColor = root_setting('appearance_primary_color', '#5b4bff');
    $secondaryColor = root_setting('appearance_secondary_color', '#4939e8');
    $primaryRgb = hex_to_rgb($primaryColor, '91, 75, 255');
    $secondaryRgb = hex_to_rgb($secondaryColor, '73, 56, 232');
@endphp
<style>
    :root {
        --primary: {{ $primaryColor }};
        --primary-dark: {{ $secondaryColor }};
        --primary-rgb: {{ $primaryRgb }};
        --primary-dark-rgb: {{ $secondaryRgb }};
        --primary-soft: rgba({{ $primaryRgb }}, .10);
    }
</style>
<script>
(function () {
    const theme = {
        primary: @json($primaryColor),
        primaryDark: @json($secondaryColor),
        primaryRgb: @json($primaryRgb),
        primaryDarkRgb: @json($secondaryRgb),
    };

    const applyTheme = () => {
        const style = document.documentElement.style;
        style.setProperty('--primary', theme.primary);
        style.setProperty('--primary-dark', theme.primaryDark);
        style.setProperty('--primary-rgb', theme.primaryRgb);
        style.setProperty('--primary-dark-rgb', theme.primaryDarkRgb);
        style.setProperty('--primary-soft', `rgba(${theme.primaryRgb}, .10)`);
    };

    const scheduleApply = () => {
        window.requestAnimationFrame(applyTheme);
    };

    scheduleApply();
    window.addEventListener('DOMContentLoaded', scheduleApply, { once: true });
    window.addEventListener('pageshow', scheduleApply);

    if (document.head && window.MutationObserver) {
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                if ([...mutation.addedNodes].some((node) => node?.tagName === 'STYLE' || node?.tagName === 'LINK')) {
                    applyTheme();
                    break;
                }
            }
        });

        observer.observe(document.head, { childList: true });
    }
})();
</script>
