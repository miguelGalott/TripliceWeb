const elementoForm = document.getElementById("divisao");

elementoForm.addEventListener("submit", (e) => {
    e.preventDefault();
});

const seletorCor = document.getElementById('corFavorita');

seletorCor.addEventListener('input', () => {
    elementoForm.style.backgroundColor = seletorCor.value;
});

document.addEventListener("DOMContentLoaded", (e) => {
const rootStyles =
    window.getComputedStyle(document.documentElement)
const primaryColor=
rootStyles.getPropertyValue("--primary-color").trim();})