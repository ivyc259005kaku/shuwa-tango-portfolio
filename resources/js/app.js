// ダークモードの切り替え（<html> の dark クラスと localStorage の theme。最初の適用は layouts の <head> で行う）
function syncThemeButtons() {
    const isDark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    });
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) return;
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    syncThemeButtons();
});

document.addEventListener('DOMContentLoaded', syncThemeButtons);
