<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coutinho Móveis — Login</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f4f6f9;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .card-login {
            width: 100%;
            max-width: 400px;
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,.10);
        }
        .card-login .card-header {
            background: #2c3e50;
            color: #fff;
            border-radius: 12px 12px 0 0;
            text-align: center;
            padding: 28px 20px 20px;
        }
        .card-login .card-header h4 {
            margin: 0;
            font-weight: 700;
            letter-spacing: .5px;
        }
        .card-login .card-header small {
            opacity: .75;
        }
        .btn-entrar {
            background: #2c3e50;
            border-color: #2c3e50;
            color: #fff;
        }
        .btn-entrar:hover {
            background: #1a252f;
            border-color: #1a252f;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="card card-login">
    <div class="card-header">
        <h4><i class="fas fa-couch mr-2"></i>Coutinho Móveis</h4>
        <small>Sistema de Gestão</small>
    </div>
    <div class="card-body p-4">
        <div id="alertLogin"></div>
        <form id="formLogin">
            <div class="form-group">
                <label for="email">E-mail</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    </div>
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="seu@email.com" required autofocus>
                </div>
            </div>
            <div class="form-group">
                <label for="senha">Senha</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    </div>
                    <input type="password" class="form-control" id="senha" name="senha"
                           placeholder="••••••••" required>
                </div>
            </div>
            <button type="submit" class="btn btn-entrar btn-block mt-3" id="btnEntrar">
                <i class="fas fa-sign-in-alt mr-1"></i> Entrar
            </button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$('#formLogin').on('submit', function(e) {
    e.preventDefault();

    var btn = $('#btnEntrar');
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Entrando...');

    $.ajax({
        url: 'controller.php',
        type: 'POST',
        dataType: 'json',
        data: {
            acao: 'entrar',
            email: $('#email').val(),
            senha: $('#senha').val()
        }
    }).done(function(res) {
        if (res.redirect) {
            window.location.href = res.redirect;
        }
    }).fail(function(xhr) {
        var msg = 'Erro ao realizar login';
        try {
            msg = JSON.parse(xhr.responseText).error || msg;
        } catch(e) {}

        $('#alertLogin').html(
            '<div class="alert alert-danger alert-dismissible fade show" role="alert">' +
            '<i class="fas fa-exclamation-circle mr-1"></i>' + msg +
            '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>' +
            '</div>'
        );

        btn.prop('disabled', false).html('<i class="fas fa-sign-in-alt mr-1"></i> Entrar');
    });
});
</script>
</body>
</html>
