<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../DAO/DAO.php';
require_once __DIR__ . '/../DAO/EventoDAO.php';
require_once __DIR__ . '/../Core/Session.php';
require_once __DIR__ . '/../Core/Auth.php';

use App\DAO\EventoDAO;

Session::iniciar();

// Permite cadastro somente pelo organizador autenticado
if (!Auth::temPerfil('organizador')) {
    http_response_code(403);
    exit('Acesso negado.');
}

// Aceita somente requisições POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método não permitido.');
}

try {
    // Identifica o organizador autenticado no MySQL
    $organizadorId = (int) Session::obter('usuario_id');

    if ($organizadorId <= 0) {
        throw new RuntimeException('Sessão inválida.');
    }

    // Recebe os campos do formulário
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $dataInicio = $_POST['data_inicio'] ?? '';
    $horaInicio = $_POST['hora_inicio'] ?? '';
    $dataFim = $_POST['data_fim'] ?? '';
    $horaFim = $_POST['hora_fim'] ?? '';
    $local = trim($_POST['local'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $ingresso = $_POST['ingresso'] ?? '';
    $valor = $_POST['valor'] ?? '';
    $imagem = trim($_POST['imagem'] ?? '');

    // Validação dos campos obrigatórios
    if (
        $nome === '' ||
        $descricao === '' ||
        $categoria === '' ||
        $dataInicio === '' ||
        $horaInicio === '' ||
        $dataFim === '' ||
        $horaFim === '' ||
        $local === '' ||
        $endereco === '' ||
        $imagem === ''
    ) {
        throw new InvalidArgumentException(
            'Preencha todos os campos obrigatórios.'
        );
    }

    if (!filter_var($imagem, FILTER_VALIDATE_URL)) {
        throw new InvalidArgumentException('URL da imagem inválida.');
    }

    if (!in_array($ingresso, ['gratuito', 'pago'], true)) {
        throw new InvalidArgumentException('Tipo de ingresso inválido.');
    }

    // Valida o período do evento
    $inicio = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i',
        "$dataInicio $horaInicio"
    );

    $fim = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i',
        "$dataFim $horaFim"
    );

    if (!$inicio || !$fim || $fim <= $inicio) {
        throw new InvalidArgumentException(
            'A data de término deve ser posterior ao início.'
        );
    }

    // Consulta a categoria cadastrada no MySQL
    $pdo = \App\Config\Database::conectar();

    $stmt = $pdo->prepare(
        'SELECT id_categoria FROM categorias WHERE nome = ?'
    );

    $stmt->execute([$categoria]);
    $categoriaId = $stmt->fetchColumn();

    if (!$categoriaId) {
        throw new InvalidArgumentException('Categoria inválida.');
    }

    // Valida o valor do ingresso
    $valorFinal = null;

    if ($ingresso === 'pago') {
        if (
            $valor === '' ||
            !is_numeric($valor) ||
            (float) $valor < 0
        ) {
            throw new InvalidArgumentException(
                'Informe um valor válido para o ingresso.'
            );
        }

        $valorFinal = (float) $valor;
    }

    // Dados enviados para o EventoDAO
    $dados = [
        'nome' => $nome,
        'descricao' => $descricao,
        'data_inicio' => $dataInicio,
        'hora_inicio' => $horaInicio,
        'data_fim' => $dataFim,
        'hora_fim' => $horaFim,
        'local' => $local,
        'endereco' => $endereco,
        'ingresso' => $ingresso,
        'valor' => $valorFinal,
        'imagem_url' => $imagem,
        'status' => 'Pendente',
        'motivo_reprovacao' => null,
        'organizador_id' => $organizadorId,
        'categoria_id' => (int) $categoriaId,
        'curador_id' => null
    ];

    // Grava o evento no MySQL
    $eventoDAO = new EventoDAO();
    $idEvento = $eventoDAO->cadastrar($dados);

    // Retorna ao formulário com confirmação
    header(
        'Location: ../View/organizador/form_evento.php?sucesso=1&id='
        . $idEvento
    );
    exit;

} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);
    echo 'Não foi possível cadastrar o evento.';
}