function togglePasswordVisibility(inputId, toggleEl) {
    let input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        toggleEl.textContent = '\u{1F441}';
    } else {
        input.type = 'password';
        toggleEl.textContent = '\u{1F441}';
    }
}
