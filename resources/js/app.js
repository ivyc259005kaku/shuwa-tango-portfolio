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

// パスワード欄の表示・非表示（components/password-input.blade.php）
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-password-toggle]');
    if (!button) return;
    const input = document.getElementById(button.dataset.passwordToggle);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', show ? 'true' : 'false');
    button.setAttribute('aria-label', show ? 'パスワードを隠す' : 'パスワードを表示する');
    button.querySelector('[data-eye-open]').classList.toggle('hidden', show);
    button.querySelector('[data-eye-closed]').classList.toggle('hidden', !show);
});
