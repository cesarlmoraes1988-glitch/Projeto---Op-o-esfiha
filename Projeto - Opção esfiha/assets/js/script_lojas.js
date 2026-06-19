document.querySelectorAll('.btn-pedido').forEach(botao => {

    botao.addEventListener('click', function(e){
        e.preventDefault();

        alert('Redirecionando para o cardápio...');
        
        // Exemplo:
        // window.location.href = "pedido.html";
    });

});