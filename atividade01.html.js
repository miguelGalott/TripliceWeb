const elementoForm = document.getElementById("divisao");

elementoForm.addEventListener("submit", (e) => {
    e.preventDefault();
});

const seletorCor = document.getElementById('corFavorita');

seletorCor.addEventListener('input', () => {
    elementoForm.style.backgroundColor = seletorCor.value;
});