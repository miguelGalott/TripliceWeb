const elementoForm = document.getElementById("divisao");
const seletorCor = document.getElementById('corFavorita');

document.addEventListener("DOMContentLoaded", () => {
    const corSalva = localStorage.getItem('corNova');

    if (corSalva) {
        elementoForm.style.backgroundColor = corSalva;
        seletorCor.value = corSalva;
    }


    const rootStyles = window.getComputedStyle(document.documentElement);
    const primaryColor = rootStyles.getPropertyValue("--primary-color").trim();
});


elementoForm.addEventListener("submit", (e) => {
    e.preventDefault();
});


seletorCor.addEventListener('input', (e) => {
    let corNova = e.target.value;

    elementoForm.style.backgroundColor = corNova;
    localStorage.setItem('corNova', corNova);
});