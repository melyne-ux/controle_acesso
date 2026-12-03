document.getElementById("form-cadastro").addEventListener("submit", async function(event) {
    event.preventDefault();

    const formulario = new FormData(this);
    const resposta = await fetch(API + "?rota=cadastrar-pessoa", {
        method: "POST",
        body: new URLSearchParams(formulario)
    });

    const resultado = await resposta.json();
    const mensagem = document.getElementById("mensagem-cadastro");

    if (resposta.ok) {
        mensagem.textContent = resultado.mensagem;
        mensagem.className = "sucesso";

        this.reset();

        carregarPessoas();
    } else {
        mensagem.textContent = resultado.erro;
        mensagem.className = "erro";
    }
});