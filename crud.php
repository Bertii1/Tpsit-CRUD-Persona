<?php

function executeQuery($conn, $query)
{
  $result = $conn->query($query);
  if ($result !== false) {
    return $result;
  }
  throw new RuntimeException("Errore nella query: {$conn->error}");
}

$conn = new mysqli("localhost", "Tpsit", "ciaodario", "TPSIT");

if ($conn->connect_error) {
  die("Connessione fallita: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  try {
    $res = executeQuery($conn, "SELECT * FROM users");
    while ($row = $res->fetch_assoc()) {
      echo json_encode($row) . "\n";
    }
  } catch (RuntimeException $e) {
    echo $e->getMessage();
  }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';

    $stmnt = $conn->prepare("INSERT INTO users (nome, email) VALUES ( ?, ? )");
    if (!$stmnt) {
      throw new RuntimeException("Errore nel prepare: {$conn->error}");
    }
    $stmnt->bind_param("ss", $nome, $email);
    $stmnt->execute();
    $stmnt->close();

    echo json_encode(["success" => true, "id" => $conn->insert_id]);
  } catch (RuntimeException $e) {
    echo $e->getMessage();
  }
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
  try {
    $body = json_decode(file_get_contents("php://input"), true);
    $id = $body['id'] ?? null;
    $nome = $body['nome'] ?? null;
    $email = $body['email'] ?? null;

    if (!$id) {
      throw new RuntimeException("id mancante");
    }

    $stmnt = $conn->prepare("UPDATE users SET nome = ?, email = ? WHERE id = ?");
    if (!$stmnt) {
      throw new RuntimeException("Errore nel prepare: {$conn->error}");
    }
    $stmnt->bind_param("ssi", $nome, $email, $id);
    $stmnt->execute();
    $righe = $stmnt->affected_rows;
    $stmnt->close();

    echo json_encode(["success" => true, "righe_modificate" => $righe]);
  } catch (RuntimeException $e) {
    echo $e->getMessage();
  }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
  try {
    $body = json_decode(file_get_contents("php://input"), true);
    $id = $body['id'] ?? null;

    if (!$id) {
      throw new RuntimeException("id mancante");
    }

    $stmnt = $conn->prepare("DELETE FROM users WHERE id = ?");
    if (!$stmnt) {
      throw new RuntimeException("Errore nel prepare: {$conn->error}");
    }
    $stmnt->bind_param("i", $id);
    $stmnt->execute();
    $righe = $stmnt->affected_rows;
    $stmnt->close();

    echo json_encode(["success" => true, "righe_eliminate" => $righe]);
  } catch (RuntimeException $e) {
    echo $e->getMessage();
  }
} else {
  echo json_encode(["error" => "metodo richiesta non valido"]);
}

