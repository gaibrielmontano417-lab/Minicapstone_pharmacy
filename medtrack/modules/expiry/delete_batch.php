
<?php

require_once "../../config/auth.php";
require_once "../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$batch_id = (int) ($_POST["batch_id"] ?? 0);

if ($batch_id <= 0) {
    header("Location: index.php?error=invalid");
    exit;
}

try {

    $stmt = $pdo->prepare(
        "DELETE FROM stock_batches WHERE batch_id = ?"
    );

    $stmt->execute([$batch_id]);

    if ($stmt->rowCount() === 0) {
        header("Location: index.php?error=not_found");
        exit;
    }

    header("Location: index.php?success=deleted");
    exit;

} catch (PDOException $e) {

    if ($e->getCode() === "23000") {
        header("Location: index.php?error=batch_in_use");
        exit;
    }

    throw $e;
}

?>
