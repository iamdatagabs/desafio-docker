<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

header('Content-Type: text/html; charset=utf-8');

function envValue(string $key, string $default): string
{
    $value = getenv($key);
    return $value !== false && $value !== '' ? $value : $default;
}

$host = gethostname() ?: 'container-desconhecido';
$dbHost = envValue('DB_HOST', 'db');
$dbPort = (int) envValue('DB_PORT', '3306');
$dbName = envValue('DB_NAME', 'meubanco');
$dbUser = envValue('DB_USER', 'app');
$dbPassword = envValue('DB_PASSWORD', 'app_dev_password');

try {
    $connection = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);
    $connection->set_charset('utf8mb4');

    $studentId = random_int(1, 999);
    $randomValue = strtoupper(bin2hex(random_bytes(4)));

    $statement = $connection->prepare(
        'INSERT INTO dados (AlunoID, Nome, Sobrenome, Endereco, Cidade, Host)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->bind_param(
        'isssss',
        $studentId,
        $randomValue,
        $randomValue,
        $randomValue,
        $randomValue,
        $host
    );
    $statement->execute();
    $insertedId = $connection->insert_id;
    $statement->close();

    $result = $connection->query(
        'SELECT id, AlunoID, Nome, Host, criado_em FROM dados ORDER BY id DESC LIMIT 10'
    );
} catch (Throwable $exception) {
    error_log('Falha ao processar requisição: ' . $exception->getMessage());
    http_response_code(503);
    ?>
    <!doctype html>
    <html lang="pt-BR">
    <head><meta charset="utf-8"><title>Serviço indisponível</title></head>
    <body>
      <h1>Serviço temporariamente indisponível</h1>
      <p>Não foi possível concluir a operação no banco de dados. Tente novamente.</p>
    </body>
    </html>
    <?php
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Desafio Docker — PHP + MySQL</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 900px; margin: 3rem auto; padding: 0 1rem; color: #202124; }
        .status { padding: 1rem; background: #e8f5e9; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { text-align: left; padding: .65rem; border-bottom: 1px solid #ddd; }
        code { background: #f1f3f4; padding: .15rem .35rem; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Desafio Docker</h1>
    <p class="status">Registro <strong>#<?= (int) $insertedId ?></strong> salvo com sucesso.</p>
    <p>Instância que respondeu: <code><?= htmlspecialchars($host, ENT_QUOTES, 'UTF-8') ?></code></p>
    <p>PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?> · MySQL conectado</p>

    <h2>Últimos registros</h2>
    <table>
        <thead><tr><th>ID</th><th>AlunoID</th><th>Nome</th><th>Container</th><th>Data</th></tr></thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= (int) $row['id'] ?></td>
                <td><?= (int) $row['AlunoID'] ?></td>
                <td><?= htmlspecialchars($row['Nome'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['Host'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['criado_em'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
<?php
$connection->close();
