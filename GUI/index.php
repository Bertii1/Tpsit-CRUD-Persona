<?php
$mysqli = new mysqli("localhost", "Tpsit", "ciaodario", "TPSIT");
if ($mysqli->connect_error) {
  die("Connessione fallita: " . $mysqli->connect_error);
}

function executeQuery($conn, $query, $types = null, $params = [])
{
  if ($types !== null) {
    $stmt = $conn->prepare($query);
    if (!$stmt) {
      throw new RuntimeException("Errore prepare: " . $conn->error);
    }
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
      throw new RuntimeException("Errore execute: " . $stmt->error);
    }
    return $stmt;
  }

  $result = $conn->query($query);
  if ($result === false) {
    throw new RuntimeException("Errore query: " . $conn->error);
  }
  return $result;
}

$message = '';
$searchName = $_GET['nome'] ?? '';
$action = $_POST['action'] ?? '';

try {
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
      case 'create':
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($nome === '' || $email === '') {
          throw new RuntimeException('Nome e email sono obbligatori.');
        }
        executeQuery($mysqli, 'INSERT INTO users (nome, email) VALUES (?, ?)', 'ss', [$nome, $email]);
        $message = 'Utente aggiunto con successo.';
        break;

      case 'update':
        $id = intval($_POST['id'] ?? 0);
        $nome = trim($_POST['nuovo_nome'] ?? '');
        $email = trim($_POST['nuova_email'] ?? '');
        if ($id <= 0 || $nome === '' || $email === '') {
          throw new RuntimeException('Id, nome e email sono obbligatori per l\'aggiornamento.');
        }
        executeQuery($mysqli, 'UPDATE users SET nome = ?, email = ? WHERE id = ?', 'ssi', [$nome, $email, $id]);
        $message = 'Utente aggiornato con successo.';
        break;

      case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
          throw new RuntimeException('Id valido è obbligatorio per eliminare l\'utente.');
        }
        executeQuery($mysqli, 'DELETE FROM users WHERE id = ?', 'i', [$id]);
        $message = 'Utente eliminato con successo.';
        break;

      default:
        // Nessuna azione POST valida
        break;
    }
  }
} catch (RuntimeException $e) {
  $message = 'Errore: ' . $e->getMessage();
}

$users = [];
try {
  if ($searchName !== '') {
    $stmt = executeQuery($mysqli, 'SELECT id, nome, email FROM users WHERE nome LIKE ?', 's', ["%{$searchName}%"]);
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
      $users[] = $row;
    }
    $stmt->close();
  } else {
    $result = executeQuery($mysqli, 'SELECT id, nome, email FROM users ORDER BY id DESC');
    while ($row = $result->fetch_assoc()) {
      $users[] = $row;
    }
  }
} catch (RuntimeException $e) {
  $message = 'Errore: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="it">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Utenti</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 20px;
      background-color: #f9f9f9;
    }

    .main-title {
      text-align: center;
      color: #333;
      margin-bottom: 30px;
    }

    .form-container {
      margin-bottom: 20px;
      padding: 20px;
      border: 1px solid #ccc;
      border-radius: 8px;
      background-color: #fff;
    }

    .section-title {
      color: #555;
      margin-bottom: 10px;
    }

    .form-wrapper {
      margin-top: 10px;
    }

    .user-form {
      display: flex;
      gap: 10px;
      align-items: center;
      flex-wrap: wrap;
    }

    .input-field {
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
      flex: 1;
      min-width: 150px;
    }

    .submit-btn {
      padding: 8px 16px;
      background-color: #007bff;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }

    .submit-btn:hover {
      background-color: #0056b3;
    }

    .message {
      margin-bottom: 15px;
      padding: 10px;
      border-radius: 4px;
    }

    .message.success {
      background-color: #e6ffed;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .message.error {
      background-color: #ffe6e6;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    table {
      border-collapse: collapse;
      width: 100%;
      margin-top: 10px;
    }

    th,
    td {
      border: 1px solid #ddd;
      padding: 8px;
      text-align: left;
    }

    th {
      background-color: #f2f2f2;
    }
  </style>
</head>

<body>
  <h1 class="main-title">Dashboard Utenti</h1>

  <?php if ($message !== ''): ?>
    <div class="message <?= strpos($message, 'Errore') === 0 ? 'error' : 'success' ?>"><?= htmlspecialchars($message) ?>
    </div>
  <?php endif; ?>

  <div class="form-container">
    <h2 class="section-title">Aggiungi utente</h2>
    <form class="user-form" action="" method="post">
      <input type="hidden" name="action" value="create">
      <input type="text" name="nome" placeholder="Nome" class="input-field" required>
      <input type="email" name="email" placeholder="Email" class="input-field" required>
      <button type="submit" class="submit-btn">Inoltra</button>
    </form>
  </div>

  <div class="form-container">
    <h2 class="section-title">Cerca / Vedi tutti</h2>
    <form class="user-form" action="" method="get">
      <input type="text" name="nome" placeholder="Cerca per nome" class="input-field"
        value="<?= htmlspecialchars($searchName) ?>">
      <button type="submit" class="submit-btn">Cerca</button>
      <a href="" class="submit-btn" style="text-decoration:none; display:inline-block; text-align:center;">Vedi
        Tutti</a>
    </form>
  </div>

  <div class="form-container">
    <h2 class="section-title">Elenco Utenti</h2>
    <table>
      <thead>
        <tr>
          <th>Id</th>
          <th>Nome</th>
          <th>Email</th>
          <th>Azioni</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['id']) ?></td>
            <td><?= htmlspecialchars($row['nome']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td>
              <form style="display:inline;" action="" method="post">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= htmlspecialchars($row['id']) ?>">
                <button type="submit" class="submit-btn" style="background-color:#dc3545">Elimina</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?>
          <tr>
            <td colspan="4">Nessun utente trovato.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="form-container">
    <h2 class="section-title">Modifica utente</h2>
    <form class="user-form" action="" method="post">
      <input type="hidden" name="action" value="update">
      <input type="number" name="id" placeholder="ID utente" class="input-field" required>
      <input type="text" name="nuovo_nome" placeholder="Nuovo nome" class="input-field" required>
      <input type="email" name="nuova_email" placeholder="Nuova email" class="input-field" required>
      <button type="submit" class="submit-btn">Aggiorna</button>
    </form>
  </div>
</body>

</html>