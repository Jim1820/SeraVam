<?php
// $v est passé par le contrôleur via Flight::render()
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
   <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body>
    <div class="admin-wrapper" id="admin-wrapper">

    <?php include __DIR__ . '/../partials/header.php'; ?>

    <?php include __DIR__ . '/' . $v ; ?>

    <?php include __DIR__ . '/../partials/scripts.php'; ?>

    </div>
</body>
</html>