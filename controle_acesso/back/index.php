<?php
require_once "config.php";
header("Content-Type: application/json; charset=UTF-8");
$rota = $_GET['rota'] ?? '';
switch ($rota) {

    case 'pessoas':

        $sql = "SELECT * FROM pessoas ORDER BY nome";
        $resultado = $conexao->query($sql);

        $pessoas = [];

        while ($linha = $resultado->fetch_assoc()) {
            $pessoas[] = $linha;
        }

        echo json_encode($pessoas);
        break;

    case 'acessos':

        $sql = "SELECT
                    a.id_acesso,
                    p.nome,
                    p.cpf,
                    a.data_hora,
                    a.tipo_acesso
                FROM acessos a
                INNER JOIN pessoas p
                ON a.id_pessoa = p.id_pessoa
                ORDER BY a.data_hora DESC";

        $resultado = $conexao->query($sql);
        $acessos = [];

        while ($linha = $resultado->fetch_assoc()) {
            $acessos[] = $linha;
        }

        echo json_encode($acessos);
        break;

        case 'registrar-acesso':

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["erro" => "Use o método POST"]);
            break;}

        $id_pessoa = $_POST['id_pessoa'] ?? '';
        $tipo_acesso = $_POST['tipo_acesso'] ?? '';

        if (
            !filter_var($id_pessoa, FILTER_VALIDATE_INT) ||
            !in_array($tipo_acesso, ['Entrada', 'Saida'])
        ) {
            http_response_code(400);
            echo json_encode(["erro" => "Dados inválidos"]);
            break;}

        $sql = "INSERT INTO acessos (id_pessoa, tipo_acesso)
                VALUES (?, ?)";
        $stmt = $conexao->prepare($sql);
        $stmt->bind_param("is", $id_pessoa, $tipo_acesso);

        if ($stmt->execute()) {
            echo json_encode([
                "mensagem" => "Acesso registrado com sucesso!"
            ]);
        } else {
            http_response_code(500);
            echo json_encode(["erro" => "Erro ao registrar acesso"]);}

        $stmt->close();
        break;
       
case 'cadastrar-pessoa':

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["erro" => "Use o método POST"]);
        break;
    }

    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $cpf = $_POST['cpf'] ?? '';
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $tipo_acesso = $_POST['tipo_acesso'] ?? '';

    if (
        empty($nome) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        empty($telefone) ||
        strlen($cpf) != 11 ||
        empty($data_nascimento) ||
        !in_array($tipo_acesso, ['Entrada', 'Saida'])
    ) {
        http_response_code(400);
        echo json_encode(["erro" => "Preencha os campos corretamente"]);
        break;
    }

    try {
        $conexao->begin_transaction();

        // Cadastrar pessoa
        $sql = "INSERT INTO pessoas
                (nome, email, telefone, cpf, data_nascimento)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $conexao->prepare($sql);
        $stmt->bind_param(
            "sssss",
            $nome,
            $email,
            $telefone,
            $cpf,
            $data_nascimento
        );

        $stmt->execute();
        $id_pessoa = $conexao->insert_id;

        $stmt->close();
        $sql = "INSERT INTO acessos (id_pessoa, tipo_acesso)
                VALUES (?, ?)";

        $stmt = $conexao->prepare($sql);
        $stmt->bind_param("is", $id_pessoa, $tipo_acesso);
        $stmt->execute();
        $stmt->close();

        $conexao->commit();

        echo json_encode([
            "mensagem" => "Pessoa cadastrada e acesso registrado com sucesso!"
        ]);

    } catch (Throwable $erro) {
        $conexao->rollback();

        http_response_code(400);

        echo json_encode([
            "erro" => "Não foi possível cadastrar. Verifique se o CPF ou e-mail já existe."
        ]);
    }

    break;
    default:
        http_response_code(404);
        echo json_encode([
            "erro" => "Rota não encontrada"
        ]);
        break;}