<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../DAO/DAO.php';
require_once __DIR__ . '/../DAO/UsuarioDAO.php';
require_once __DIR__ . '/../Core/Session.php';

use App\DAO\UsuarioDAO;

Session::iniciar();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../View/auth/login.php');
    exit;
}

$login = trim($_POST['login'] ?? '');
$senha = $_POST['senha'] ?? '';

try {
    $usuarioDAO = new UsuarioDAO();
    $usuario = $usuarioDAO->buscarPorLogin($login);

    if (
        !$usuario ||
        $usuario['status'] !== 'Ativo' ||
        !password_verify($senha, $usuario['senha'])
    ) {
        throw new RuntimeException('Credenciais inválidas.');
    }

    $perfis = [
        1 => [
            'nome' => 'admin',
            'pagina' => '../View/admin/dashboard.php'
        ],
        2 => [
            'nome' => 'curador',
            'pagina' => '../View/curador/pendentes.php'
        ],
        3 => [
            'nome' => 'organizador',
            'pagina' => '../View/organizador/dashboard.php'
        ]
    ];

    $perfilId = (int) $usuario['perfil_id'];

    if (!isset($perfis[$perfilId])) {
        throw new RuntimeException('Perfil inválido.');
    }

    // Renova o identificador da sessão após o login.
    session_regenerate_id(true);

    // Armazena os dados necessários para a autenticação.
    Session::definir('usuario_id', (int) $usuario['id_usuario']);
    Session::definir('usuario_logado', $usuario['email']);
    Session::definir('perfil', $perfis[$perfilId]['nome']);

    // Redireciona conforme o perfil do usuário.
    header('Location: ' . $perfis[$perfilId]['pagina']);
    exit;

} catch (RuntimeException $e) {
    $erro = 'E-mail, CPF ou senha inválidos.';
    require __DIR__ . '/../View/auth/login.php';

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $erro = 'Não foi possível realizar o login. Tente novamente.';
    require __DIR__ . '/../View/auth/login.php';
}